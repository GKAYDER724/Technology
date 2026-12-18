<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Services\VnPayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class VnPayController extends Controller
{
    public function __construct(
        protected VnPayService $vnPayService
    ) {
    }

    /**
     * VNPay IPN: xác nhận thanh toán và trừ tồn kho.
     */
    public function handleIpn(Request $request)
    {
        $result = $this->processPayment($this->rawVnpParams($request));

        return $this->ipnResponse($result['code'], $result['message']);
    }

    /**
     * VNPay Return URL: xử lý thanh toán (dùng chung với IPN, an toàn khi
     * chạy lặp) rồi hiển thị trạng thái cho người dùng.
     */
    public function handleReturn(Request $request)
    {
        $params = $this->rawVnpParams($request);

        // Demo/sandbox: IPN có thể không tới được, nên xử lý luôn tại đây.
        // processPayment tự kiểm tra chữ ký, số tiền và chống xử lý trùng.
        $this->processPayment($params);

        $isValidSignature = $this->vnPayService->verifySignature($params);

        $tmnCode = (string) config('services.vnpay.tmn_code');
        $receivedTmnCode = (string) ($params['vnp_TmnCode'] ?? '');

        $isValidTmnCode = $tmnCode !== ''
            && hash_equals($tmnCode, $receivedTmnCode);

        $payment = null;

        if ($isValidSignature && $isValidTmnCode) {
            $payment = Payment::with('order')
                ->where(
                    'payment_code',
                    (string) ($params['vnp_TxnRef'] ?? '')
                )
                ->first();

            if (
                $payment &&
                $this->toVnPayAmount($payment->amount) !==
                    (string) ($params['vnp_Amount'] ?? '')
            ) {
                $payment = null;
            }
        }

        if (!$payment) {
            $status = 'invalid';
            $message = 'Không thể xác minh thông tin giao dịch. Vui lòng kiểm tra lại đơn hàng.';
        } elseif ($payment->status === 'paid') {
            $status = 'paid';
            $message = 'Thanh toán VNPay thành công.';
        } elseif ($payment->status === 'paid_stock_issue') {
            $status = 'stock_issue';
            $message = 'Thanh toán đã được ghi nhận nhưng đơn hàng cần được kiểm tra tồn kho.';
        } elseif ($payment->status === 'failed') {
            $status = 'failed';
            $message = 'Giao dịch thanh toán không thành công.';
        } else {
            $status = 'pending';
            $message = 'Giao dịch đang được xác minh. Vui lòng tải lại trang đơn hàng sau ít phút.';
        }

        return response()->view('payment.vnpay-return', [
            'status' => $status,
            'message' => $message,
            'order' => $payment?->order,
        ]);
    }

    /**
     * Xử lý kết quả thanh toán VNPay (dùng chung cho IPN và Return).
     * Trả về ['code' => ..., 'message' => ...] theo định dạng IPN.
     */
    protected function processPayment(array $params): array
    {
        // 1. Kiểm tra chữ ký.
        if (!$this->vnPayService->verifySignature($params)) {
            return ['code' => '97', 'message' => 'Invalid signature'];
        }

        // 2. Kiểm tra Terminal Code.
        $tmnCode = (string) config('services.vnpay.tmn_code');
        $receivedTmnCode = (string) ($params['vnp_TmnCode'] ?? '');

        if ($tmnCode === '' || !hash_equals($tmnCode, $receivedTmnCode)) {
            return ['code' => '97', 'message' => 'Invalid Terminal Code'];
        }

        // 3. Tìm giao dịch.
        $paymentCode = trim((string) ($params['vnp_TxnRef'] ?? ''));

        if ($paymentCode === '') {
            return ['code' => '01', 'message' => 'Order not found'];
        }

        $paymentSnapshot = Payment::where('payment_code', $paymentCode)->first();

        if (!$paymentSnapshot) {
            return ['code' => '01', 'message' => 'Order not found'];
        }

        // 4. Kiểm tra số tiền VNPay gửi về.
        $receivedAmount = (string) ($params['vnp_Amount'] ?? '');
        $expectedAmount = $this->toVnPayAmount($paymentSnapshot->amount);

        if (
            !ctype_digit($receivedAmount) ||
            $receivedAmount !== $expectedAmount
        ) {
            return ['code' => '04', 'message' => 'Invalid amount'];
        }

        try {
            return DB::transaction(function () use (
                $paymentSnapshot,
                $params,
                $receivedAmount
            ) {
                // Luôn khóa Order trước, sau đó mới khóa Payment.
                $order = Order::where('order_id', $paymentSnapshot->order_id)
                    ->lockForUpdate()
                    ->first();

                if (!$order) {
                    return ['code' => '01', 'message' => 'Order not found'];
                }

                $payment = Payment::where(
                    'payment_id',
                    $paymentSnapshot->payment_id
                )
                    ->lockForUpdate()
                    ->first();

                if (!$payment) {
                    return ['code' => '01', 'message' => 'Payment not found'];
                }

                // 5. Kiểm tra giao dịch thuộc đúng đơn VNPay.
                if (
                    strtoupper((string) $order->payment_method) !== 'VNPAY' ||
                    strtolower((string) $payment->payment_method) !== 'vnpay'
                ) {
                    return ['code' => '04', 'message' => 'Invalid payment method'];
                }

                if (
                    $this->toVnPayAmount($payment->amount) !== $receivedAmount ||
                    $this->toVnPayAmount($order->total_amount) !== $receivedAmount
                ) {
                    return ['code' => '04', 'message' => 'Invalid amount'];
                }

                // 6. Gọi lặp (IPN + Return): đã xử lý rồi thì không làm lại.
                if ($payment->status !== 'pending') {
                    return ['code' => '00', 'message' => 'Confirm Success'];
                }

                $transactionData = array_merge(
                    (array) $payment->transaction_data,
                    ['vnpay_ipn' => $params]
                );

                $responseCode = (string) ($params['vnp_ResponseCode'] ?? '');
                $transactionStatus = (string) (
                    $params['vnp_TransactionStatus'] ?? ''
                );

                // 7. Chỉ xác nhận thành công khi cả hai mã đều bằng 00.
                if ($responseCode !== '00' || $transactionStatus !== '00') {
                    $payment->update([
                        'status' => 'failed',
                        'transaction_no' => $params['vnp_TransactionNo'] ?? null,
                        'transaction_data' => $transactionData,
                    ]);

                    return ['code' => '00', 'message' => 'Confirm Success'];
                }

                // 8. Lấy chi tiết sản phẩm trong đơn hàng.
                $items = OrderItem::where('order_id', $order->order_id)
                    ->orderBy('product_id')
                    ->orderBy('variant_id')
                    ->get();

                if ($items->isEmpty()) {
                    $payment->update([
                        'status' => 'paid_stock_issue',
                        'transaction_no' => $params['vnp_TransactionNo'] ?? null,
                        'transaction_data' => array_merge(
                            $transactionData,
                            ['stock_issue' => 'Đơn hàng không có sản phẩm.']
                        ),
                        'paid_at' => now(),
                    ]);

                    return ['code' => '00', 'message' => 'Confirm Success'];
                }

                // 9. Gộp số lượng theo sản phẩm và biến thể.
                $productIds = [];
                $productQuantities = [];
                $variantQuantities = [];
                $variantProductIds = [];
                $stockIssue = null;

                foreach ($items as $item) {
                    $productId = (int) $item->product_id;
                    $quantity = (int) $item->quantity;

                    if ($productId <= 0 || $quantity <= 0) {
                        $stockIssue = 'Chi tiết đơn hàng có sản phẩm hoặc số lượng không hợp lệ.';
                        break;
                    }

                    $productIds[$productId] = true;

                    if ($item->variant_id !== null) {
                        $variantId = (int) $item->variant_id;

                        if ($variantId <= 0) {
                            $stockIssue = 'Đơn hàng có biến thể không hợp lệ.';
                            break;
                        }

                        $variantQuantities[$variantId] =
                            ($variantQuantities[$variantId] ?? 0) + $quantity;

                        if (
                            isset($variantProductIds[$variantId]) &&
                            $variantProductIds[$variantId] !== $productId
                        ) {
                            $stockIssue = "Biến thể ID {$variantId} được liên kết với nhiều sản phẩm.";
                            break;
                        }

                        $variantProductIds[$variantId] = $productId;
                    } else {
                        $productQuantities[$productId] =
                            ($productQuantities[$productId] ?? 0) + $quantity;
                    }
                }

                // 10. Khóa sản phẩm cha và biến thể theo thứ tự ID.
                $products = collect();

                if (!empty($productIds)) {
                    $products = DB::table('products')
                        ->whereIn('product_id', array_keys($productIds))
                        ->orderBy('product_id')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('product_id');
                }

                $variants = collect();

                if (!empty($variantQuantities)) {
                    $variants = DB::table('product_variants')
                        ->whereIn('variant_id', array_keys($variantQuantities))
                        ->orderBy('variant_id')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('variant_id');
                }

                // 11. Kiểm tra toàn bộ tồn kho trước khi trừ.
                if ($stockIssue === null) {
                    foreach (array_keys($productIds) as $productId) {
                        $product = $products->get($productId);

                        if (!$product) {
                            $stockIssue = "Không tìm thấy sản phẩm ID {$productId}.";
                            break;
                        }

                        if ($product->status !== 'active') {
                            $stockIssue = "Sản phẩm ID {$productId} không còn hoạt động.";
                            break;
                        }
                    }
                }

                if ($stockIssue === null) {
                    foreach ($productQuantities as $productId => $quantity) {
                        $product = $products->get($productId);

                        if ((int) $product->stock < $quantity) {
                            $stockIssue = "Sản phẩm ID {$productId} không đủ tồn kho.";
                            break;
                        }
                    }
                }

                if ($stockIssue === null) {
                    foreach ($variantQuantities as $variantId => $quantity) {
                        $variant = $variants->get($variantId);
                        $parentProductId = $variantProductIds[$variantId];

                        if (!$variant) {
                            $stockIssue = "Không tìm thấy biến thể ID {$variantId}.";
                            break;
                        }

                        if ((int) $variant->product_id !== $parentProductId) {
                            $stockIssue = "Biến thể ID {$variantId} không thuộc sản phẩm ID {$parentProductId}.";
                            break;
                        }

                        if ($variant->status !== 'active') {
                            $stockIssue = "Biến thể ID {$variantId} không còn hoạt động.";
                            break;
                        }

                        if ((int) $variant->stock < $quantity) {
                            $stockIssue = "Biến thể ID {$variantId} không đủ tồn kho.";
                            break;
                        }
                    }
                }

                // 12. Đã thu tiền nhưng kho có vấn đề: ghi nhận để admin xử lý.
                if ($stockIssue !== null) {
                    $payment->update([
                        'status' => 'paid_stock_issue',
                        'transaction_no' => $params['vnp_TransactionNo'] ?? null,
                        'transaction_data' => array_merge(
                            $transactionData,
                            ['stock_issue' => $stockIssue]
                        ),
                        'paid_at' => now(),
                    ]);

                    return ['code' => '00', 'message' => 'Confirm Success'];
                }

                // 13. Trừ tồn kho sản phẩm KHÔNG có biến thể.
                foreach ($productQuantities as $productId => $quantity) {
                    $affected = DB::table('products')
                        ->where('product_id', $productId)
                        ->where('stock', '>=', $quantity)
                        ->decrement('stock', $quantity);

                    if ($affected !== 1) {
                        throw new \RuntimeException(
                            "Không thể cập nhật tồn kho sản phẩm ID {$productId}."
                        );
                    }
                }

                // 14. Trừ tồn kho biến thể.
                foreach ($variantQuantities as $variantId => $quantity) {
                    $affected = DB::table('product_variants')
                        ->where('variant_id', $variantId)
                        ->where('stock', '>=', $quantity)
                        ->decrement('stock', $quantity);

                    if ($affected !== 1) {
                        throw new \RuntimeException(
                            "Không thể cập nhật tồn kho biến thể ID {$variantId}."
                        );
                    }
                }

                // 15. Đánh dấu đã thanh toán sau khi trừ kho thành công.
                $payment->update([
                    'status' => 'paid',
                    'transaction_no' => $params['vnp_TransactionNo'] ?? null,
                    'transaction_data' => $transactionData,
                    'paid_at' => now(),
                ]);

                // Chỉ tự xác nhận đơn đang chờ.
                if ($order->status === 'pending') {
                    $order->update(['status' => 'confirmed']);
                }

                return ['code' => '00', 'message' => 'Confirm Success'];
            });
        } catch (Throwable $e) {
            Log::error('VNPay payment processing error', [
                'payment_code' => $paymentCode,
                'message' => $e->getMessage(),
            ]);

            // Lỗi hệ thống: IPN trả 99 để VNPay thử gửi lại.
            return ['code' => '99', 'message' => 'Unknown error'];
        }
    }

    /**
     * Lấy tham số vnp_* từ query string gốc.
     *
     * Dùng QUERY_STRING thô để tránh middleware ConvertEmptyStringsToNull
     * biến tham số rỗng thành null, làm sai chữ ký.
     */
    private function rawVnpParams(Request $request): array
    {
        $raw = [];
        parse_str((string) $request->server->get('QUERY_STRING', ''), $raw);

        $params = [];

        foreach ($raw as $key => $value) {
            if (str_starts_with((string) $key, 'vnp_') && !is_array($value)) {
                $params[$key] = (string) $value;
            }
        }

        return $params;
    }

    /**
     * Quy đổi số tiền sang định dạng VNPay: VND x 100.
     */
    private function toVnPayAmount($amount): string
    {
        return (string) ((int) round((float) $amount * 100));
    }

    /**
     * Phản hồi theo định dạng VNPay IPN.
     */
    private function ipnResponse(string $code, string $message)
    {
        return response()->json([
            'RspCode' => $code,
            'Message' => $message,
        ]);
    }
}
