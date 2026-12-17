<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Services\VoucherService;
use App\Services\VnPayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    /**
     * Hiển thị trang thanh toán từ giỏ hàng thật.
     */
    public function index()
    {
        $cart = Cart::where('user_id', Auth::id())->first();

        if (!$cart) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Giỏ hàng của bạn đang trống.');
        }

        $cartItems = DB::table('cart_items as ci')
            ->join('products as p', 'ci.product_id', '=', 'p.product_id')
            ->leftJoin('product_variants as pv', function ($join) {
                $join->on('ci.variant_id', '=', 'pv.variant_id')
                    ->on('p.product_id', '=', 'pv.product_id');
            })
            ->leftJoin('product_images as pi', function ($join) {
                $join->on('p.product_id', '=', 'pi.product_id')
                    ->where('pi.is_primary', 1);
            })
            ->where('ci.cart_id', $cart->cart_id)
            ->select(
                'ci.cart_item_id',
                'ci.product_id',
                'ci.variant_id',
                'ci.quantity',
                'p.name as product_name',
                'p.status as product_status',
                'p.base_price',
                'p.sale_price',
                'pv.variant_id as matched_variant_id',
                'pv.variant_name',
                'pv.price as variant_price',
                'pv.sale_price as variant_sale_price',
                'pv.status as variant_status',
                DB::raw("
                    COALESCE(
                        NULLIF(pv.image, ''),
                        pi.image
                    ) as product_image
                ")
            )
            ->orderByDesc('ci.cart_item_id')
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Giỏ hàng của bạn đang trống.');
        }

        $subtotal = 0;

        foreach ($cartItems as $item) {
            if ($item->product_status !== 'active') {
                return redirect()
                    ->route('cart.index')
                    ->with('error', 'Giỏ hàng có sản phẩm không còn kinh doanh.');
            }

            if ($item->variant_id !== null) {
                if (
                    $item->matched_variant_id === null
                    || $item->variant_status !== 'active'
                ) {
                    return redirect()
                        ->route('cart.index')
                        ->with('error', 'Một phiên bản sản phẩm không còn khả dụng.');
                }

                $salePrice = (float) ($item->variant_sale_price ?? 0);

                $unitPrice = $salePrice > 0
                    ? $salePrice
                    : (float) $item->variant_price;
            } else {
                $salePrice = (float) ($item->sale_price ?? 0);

                $unitPrice = $salePrice > 0
                    ? $salePrice
                    : (float) $item->base_price;
            }

            if ($unitPrice <= 0 || (int) $item->quantity <= 0) {
                return redirect()
                    ->route('cart.index')
                    ->with('error', 'Thông tin giá hoặc số lượng sản phẩm không hợp lệ.');
            }

            $item->unit_price = (int) round($unitPrice);

            $subtotal += $item->unit_price * (int) $item->quantity;
        }

        $cartCount = $cartItems->sum('quantity');
        $discount = 0;
        $shipping = 0;
        $total = $subtotal - $discount + $shipping;

        $user = Auth::user();

        return view('checkout', compact(
            'cart',
            'cartItems',
            'cartCount',
            'subtotal',
            'discount',
            'shipping',
            'total',
            'user'
        ));
    }

    /**
     * Xem trước áp dụng voucher.
     *
     * Chỉ kiểm tra điều kiện và tính tiền.
     * Chưa giữ lượt sử dụng voucher.
     */
    public function previewVoucher(
        Request $request,
        VoucherService $voucherService
    ) {
        $validated = $request->validate([
            'voucher_code' => ['required', 'string', 'max:50'],
        ], [
            'voucher_code.required' => 'Vui lòng nhập mã voucher.',
            'voucher_code.max' => 'Mã voucher không được vượt quá 50 ký tự.',
        ]);

        $cart = Cart::where('user_id', Auth::id())->first();

        if (!$cart) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Không tìm thấy giỏ hàng.',
            ]);
        }

        $cartItems = DB::table('cart_items as ci')
            ->join('products as p', 'ci.product_id', '=', 'p.product_id')
            ->leftJoin('product_variants as pv', function ($join) {
                $join->on('ci.variant_id', '=', 'pv.variant_id')
                    ->on('p.product_id', '=', 'pv.product_id');
            })
            ->where('ci.cart_id', $cart->cart_id)
            ->select(
                'ci.variant_id',
                'ci.quantity',
                'p.status as product_status',
                'p.base_price',
                'p.sale_price',
                'pv.variant_id as matched_variant_id',
                'pv.status as variant_status',
                'pv.price as variant_price',
                'pv.sale_price as variant_sale_price'
            )
            ->get();

        if ($cartItems->isEmpty()) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Giỏ hàng của bạn đang trống.',
            ]);
        }

        $subtotal = 0;

        foreach ($cartItems as $item) {
            if ($item->product_status !== 'active') {
                throw ValidationException::withMessages([
                    'voucher_code' => 'Giỏ hàng có sản phẩm không còn kinh doanh.',
                ]);
            }

            if (
                $item->variant_id !== null
                && (
                    $item->matched_variant_id === null
                    || $item->variant_status !== 'active'
                )
            ) {
                throw ValidationException::withMessages([
                    'voucher_code' => 'Một phiên bản sản phẩm không còn khả dụng.',
                ]);
            }

            if ($item->variant_id !== null) {
                $salePrice = (float) ($item->variant_sale_price ?? 0);

                $unitPrice = $salePrice > 0
                    ? $salePrice
                    : (float) $item->variant_price;
            } else {
                $salePrice = (float) ($item->sale_price ?? 0);

                $unitPrice = $salePrice > 0
                    ? $salePrice
                    : (float) $item->base_price;
            }

            if ($unitPrice <= 0 || (int) $item->quantity <= 0) {
                throw ValidationException::withMessages([
                    'voucher_code' => 'Thông tin giá hoặc số lượng sản phẩm không hợp lệ.',
                ]);
            }

            $unitPrice = (int) round($unitPrice);

            $subtotal += $unitPrice * (int) $item->quantity;
        }

        $result = $voucherService->validateVoucher(
            $validated['voucher_code'],
            (int) Auth::id(),
            $subtotal
        );

        return response()->json([
            'success' => true,
            'code' => $result['code'],
            'name' => $result['voucher']->name,
            'subtotal' => $result['subtotal'],
            'discount' => $result['discount'],
            'total' => $result['total'],
            'message' => 'Áp dụng voucher thành công.',
        ]);
    }

    /**
     * Xử lý đặt hàng COD và VNPay.
     */
    
/**
 * Xử lý đặt hàng COD và VNPay.
 */
public function store(
    Request $request,
    VnPayService $vnPayService,
    VoucherService $voucherService
) {
    $validated = $request->validate([
        'receiver_name' => ['required', 'string', 'max:120'],
        'receiver_phone' => [
            'required',
            'string',
            'max:20',
            'regex:/^[0-9+\s().-]+$/',
        ],
        'city' => ['required', 'string', 'max:120'],
        'ward' => ['required', 'string', 'max:120'],
        'address' => ['required', 'string', 'max:250'],
        'payment_method' => ['required', 'in:cod,vnpay'],
        'voucher_code' => ['nullable', 'string', 'max:50'],
    ], [
        'receiver_name.required' => 'Vui lòng nhập tên người nhận.',
        'receiver_phone.required' => 'Vui lòng nhập số điện thoại.',
        'receiver_phone.regex' => 'Số điện thoại không hợp lệ.',
        'city.required' => 'Vui lòng chọn tỉnh/thành phố.',
        'ward.required' => 'Vui lòng chọn phường/xã.',
        'address.required' => 'Vui lòng nhập địa chỉ cụ thể.',
        'payment_method.in' => 'Phương thức thanh toán không hợp lệ.',
        'voucher_code.max' => 'Mã voucher không được vượt quá 50 ký tự.',
    ]);

    $paymentMethod = $validated['payment_method'];
    $voucherCode = trim((string) ($validated['voucher_code'] ?? ''));

    // Không tạo đơn VNPay nếu chưa có thông tin xác thực.
    if (
        $paymentMethod === 'vnpay'
        && !$vnPayService->isConfigured()
    ) {
        return back()
            ->withInput()
            ->with(
                'error',
                'VNPay chưa được cấu hình. Vui lòng chọn COD hoặc thử lại sau.'
            );
    }

    try {
        $result = DB::transaction(function () use (
            $validated,
            $paymentMethod,
            $voucherCode,
            $request,
            $vnPayService,
            $voucherService
        ) {
            $cart = Cart::where('user_id', Auth::id())
                ->lockForUpdate()
                ->first();

            if (!$cart) {
                throw ValidationException::withMessages([
                    'cart' => 'Không tìm thấy giỏ hàng.',
                ]);
            }

            $cartItems = DB::table('cart_items')
                ->where('cart_id', $cart->cart_id)
                ->lockForUpdate()
                ->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Giỏ hàng của bạn đang trống.',
                ]);
            }

            $orderItems = [];
            $subtotal = 0;

            foreach ($cartItems as $cartItem) {
                $product = DB::table('products')
                    ->where('product_id', $cartItem->product_id)
                    ->lockForUpdate()
                    ->first();

                if (!$product || $product->status !== 'active') {
                    throw ValidationException::withMessages([
                        'cart' => 'Một sản phẩm trong giỏ hàng không còn kinh doanh.',
                    ]);
                }

                $variant = null;

                if ($cartItem->variant_id) {
                    $variant = DB::table('product_variants')
                        ->where('variant_id', $cartItem->variant_id)
                        ->where('product_id', $product->product_id)
                        ->where('status', 'active')
                        ->lockForUpdate()
                        ->first();

                    if (!$variant) {
                        throw ValidationException::withMessages([
                            'cart' => 'Một phiên bản sản phẩm không còn khả dụng.',
                        ]);
                    }
                }

                $stock = (int) (
                    $variant
                        ? $variant->stock
                        : $product->stock
                );

                $quantity = (int) $cartItem->quantity;

                if ($quantity <= 0 || $quantity > $stock) {
                    throw ValidationException::withMessages([
                        'cart' => "Sản phẩm {$product->name} không đủ tồn kho. Hiện còn {$stock} sản phẩm.",
                    ]);
                }

                // Lấy giá bán hiện tại từ database.
                if ($variant) {
                    $salePrice = (float) ($variant->sale_price ?? 0);

                    $price = $salePrice > 0
                        ? $salePrice
                        : (float) $variant->price;
                } else {
                    $salePrice = (float) ($product->sale_price ?? 0);

                    $price = $salePrice > 0
                        ? $salePrice
                        : (float) $product->base_price;
                }

                if ($price <= 0) {
                    throw ValidationException::withMessages([
                        'cart' => "Giá sản phẩm {$product->name} không hợp lệ.",
                    ]);
                }

                $price = (int) round($price);

                $subtotal += $price * $quantity;

                $orderItems[] = [
                    'product_id' => $product->product_id,
                    'variant_id' => $variant?->variant_id,
                    'quantity' => $quantity,
                    'unit_price' => $price,
                ];

                /*
                 * COD: trừ tồn kho khi tạo đơn.
                 * VNPay: chưa trừ tồn kho tại bước này.
                 */
                if ($paymentMethod === 'cod') {
                    if ($variant) {
                        DB::table('product_variants')
                            ->where('variant_id', $variant->variant_id)
                            ->decrement('stock', $quantity);
                    } else {
                        DB::table('products')
                            ->where('product_id', $product->product_id)
                            ->decrement('stock', $quantity);
                    }
                }
            }

            $fullAddress = implode(', ', [
                $validated['address'],
                $validated['ward'],
                $validated['city'],
            ]);

            // Sinh mã đơn hàng.
            do {
                $orderCode = 'ET' . now()->format('YmdHis')
                    . strtoupper(Str::random(5));
            } while (
                Order::where('order_code', $orderCode)->exists()
            );

            // Tạo đơn hàng với subtotal trước khi giảm voucher.
            $order = new Order();

            $order->user_id = Auth::id();
            $order->order_code = $orderCode;
            $order->name = $validated['receiver_name'];
            $order->phone = $validated['receiver_phone'];
            $order->address = $fullAddress;
            $order->subtotal = $subtotal;
            $order->voucher_id = null;
            $order->voucher_code = null;
            $order->voucher_discount = 0;
            $order->total_amount = $subtotal;
            $order->payment_method = $paymentMethod === 'cod'
                ? 'COD'
                : 'VNPAY';
            $order->status = 'pending';
            $order->created_at = now();

            $order->save();

            // Lưu chi tiết đơn hàng.
            foreach ($orderItems as $item) {
                OrderItem::create([
                    'order_id' => $order->order_id,
                    'product_id' => $item['product_id'],
                    'variant_id' => $item['variant_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                ]);
            }

            /*
             * Ghi nhận voucher trong cùng transaction.
             *
             * Service tự khóa voucher, kiểm tra lại hạn mức
             * và tính lại số tiền giảm từ subtotal server.
             */
            if ($voucherCode !== '') {
                $usage = $voucherService->attachCodeToOrder(
                    $voucherCode,
                    (int) $order->order_id,
                    (int) Auth::id(),
                    $subtotal,
                    $paymentMethod
                );

                $discount = (int) round(
                    (float) $usage->discount_amount
                );

                $voucher = $usage->voucher;

                $order->voucher_id = $voucher->voucher_id;
                $order->voucher_code = $voucher->code;
                $order->voucher_discount = $discount;
                $order->total_amount = max(
                    0,
                    $subtotal - $discount
                );

                $order->save();
            }

            // Tổng tiền cuối cùng đã bao gồm voucher nếu có.
            $totalAmount = (int) $order->total_amount;

            $payment = null;
            $paymentUrl = null;

            if ($paymentMethod === 'vnpay') {
                do {
                    $paymentCode = 'ETPAY'
                        . now()->format('YmdHis')
                        . strtoupper(Str::random(8));
                } while (
                    Payment::where('payment_code', $paymentCode)->exists()
                );

                // Payment phải bằng tổng tiền sau khi giảm voucher.
                $payment = Payment::create([
                    'order_id' => $order->order_id,
                    'payment_code' => $paymentCode,
                    'payment_method' => 'vnpay',
                    'amount' => $totalAmount,
                    'status' => 'pending',
                ]);

                $paymentUrl = $vnPayService->createPaymentUrl(
                    $payment,
                    $request,
                    'Thanh toan don hang ' . $orderCode
                );
            }

            // Chỉ xóa giỏ hàng khi toàn bộ quy trình thành công.
            DB::table('cart_items')
                ->where('cart_id', $cart->cart_id)
                ->delete();

            return [
                'order' => $order,
                'payment' => $payment,
                'payment_url' => $paymentUrl,
            ];
        }, 3);

        // COD: chuyển tới trang xác nhận đơn hàng.
        if ($paymentMethod === 'cod') {
            return redirect()
                ->route('checkout.success', [
                    'order_code' => $result['order']->order_code,
                ])
                ->with('success', 'Đặt hàng COD thành công!');
        }

        // VNPay: chuyển khách tới cổng thanh toán.
        return redirect()->away($result['payment_url']);
    } catch (ValidationException $e) {
        throw $e;
    } catch (\Throwable $e) {
        report($e);

        return back()
            ->withInput()
            ->with(
                'error',
                'Không thể đặt hàng lúc này. Vui lòng kiểm tra cấu hình và thử lại.'
            );
    }
}


    /**
     * Trang xác nhận đơn hàng.
     */
    public function success($orderCode)
    {
        $order = Order::where('order_code', $orderCode)
            ->where('user_id', Auth::id())
            ->with('items.product', 'items.variant')
            ->firstOrFail();

        return view('checkout.success', compact('order'));
    }
}
