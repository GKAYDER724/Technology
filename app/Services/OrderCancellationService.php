<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderCancellation;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class OrderCancellationService
{
    /**
     * Admin duyệt yêu cầu hủy đơn hàng.
     */
    public function approve(int $cancellationId): void
    {
        $admin = Auth::user();

        abort_unless(
            $admin && (int) $admin->role_id === 1,
            403
        );

        DB::transaction(function () use ($cancellationId, $admin) {
            // Khóa yêu cầu hủy và lấy ID đơn hàng.
            $cancellationSnapshot = OrderCancellation::query()
                ->findOrFail($cancellationId);

            // Khóa đơn hàng trước để đồng bộ thứ tự khóa.
            $order = Order::query()
                ->where('order_id', $cancellationSnapshot->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Khóa lại yêu cầu hủy và kiểm tra trạng thái.
            $cancellation = OrderCancellation::query()
                ->where('cancellation_id', $cancellationId)
                ->where('order_id', $order->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($cancellation->status !== 'requested') {
                throw ValidationException::withMessages([
                    'cancellation' => 'Yêu cầu hủy này đã được xử lý.',
                ]);
            }

            $oldStatus = strtolower(trim((string) $order->status));

            $allowedStatuses = [
                'pending',
                'processing',
                'confirmed',
                'shipping',
            ];

            if (!in_array($oldStatus, $allowedStatuses, true)) {
                throw ValidationException::withMessages([
                    'cancellation' => 'Đơn hàng không còn đủ điều kiện để hủy.',
                ]);
            }

            // Xác định có cần hoàn tồn kho hay không.
            $paymentMethod = strtoupper(
                trim((string) $order->payment_method)
            );

            $shouldRestoreStock = false;
            $isLegacyVnPay = false;

            if ($paymentMethod === 'COD') {
                // COD đã trừ kho ngay lúc tạo đơn.
                $shouldRestoreStock = true;
            } elseif ($paymentMethod === 'VNPAY') {
                $payment = Payment::query()
                    ->where('order_id', $order->order_id)
                    ->orderByDesc('payment_id')
                    ->lockForUpdate()
                    ->first();

                // Chỉ hoàn kho nếu VNPay đã thanh toán
                // và IPN đã trừ kho thành công.
                $shouldRestoreStock = $payment
                    && $payment->status === 'paid';

                /*
                 * IPN hiện tại đang trừ cả products.stock
                 * và product_variants.stock đối với đơn có biến thể.
                 * Vì vậy, đơn VNPay đã thanh toán theo logic
                 * hiện tại cần hoàn lại cả hai phần tồn kho.
                 */
                $isLegacyVnPay = $shouldRestoreStock;
            } else {
                throw ValidationException::withMessages([
                    'cancellation' => 'Phương thức thanh toán không hợp lệ.',
                ]);
            }

            if ($shouldRestoreStock) {
                $items = OrderItem::query()
                    ->where('order_id', $order->order_id)
                    ->lockForUpdate()
                    ->get();

                foreach ($items as $item) {
                    $quantity = (int) $item->quantity;

                    if ($quantity <= 0) {
                        throw new RuntimeException(
                            'Số lượng sản phẩm trong đơn hàng không hợp lệ.'
                        );
                    }

                    if ($item->variant_id !== null) {
                        // Hoàn kho biến thể.
                        $variantAffected = DB::table('product_variants')
                            ->where('variant_id', $item->variant_id)
                            ->where('product_id', $item->product_id)
                            ->increment('stock', $quantity);

                        if ($variantAffected !== 1) {
                            throw new RuntimeException(
                                "Không thể hoàn kho biến thể ID {$item->variant_id}."
                            );
                        }

                        /*
                         * VNPay IPN hiện tại đã trừ thêm kho sản phẩm cha.
                         * COD không trừ kho sản phẩm cha khi có biến thể.
                         */
                        if ($isLegacyVnPay) {
                            $productAffected = DB::table('products')
                                ->where('product_id', $item->product_id)
                                ->increment('stock', $quantity);

                            if ($productAffected !== 1) {
                                throw new RuntimeException(
                                    "Không thể hoàn kho sản phẩm ID {$item->product_id}."
                                );
                            }
                        }
                    } else {
                        // Sản phẩm không có biến thể.
                        $productAffected = DB::table('products')
                            ->where('product_id', $item->product_id)
                            ->increment('stock', $quantity);

                        if ($productAffected !== 1) {
                            throw new RuntimeException(
                                "Không thể hoàn kho sản phẩm ID {$item->product_id}."
                            );
                        }
                    }
                }
            }

            // Cập nhật yêu cầu hủy.
            $cancellation->status = 'approved';
            $cancellation->approved_at = now();
            $cancellation->approved_by = $admin->getKey();
            $cancellation->save();

            // Cập nhật trạng thái đơn hàng.
            $order->status = 'cancelled';
            $order->save();

            // Ghi lịch sử trạng thái.
            OrderStatusHistory::create([
                'order_id' => $order->order_id,
                'old_status' => $oldStatus,
                'new_status' => 'cancelled',
                'changed_by' => $admin->getKey(),
                'note' => 'Admin duyệt yêu cầu hủy đơn hàng.',
                'created_at' => now(),
            ]);
        }, 3);
    }

    /**
     * Admin từ chối yêu cầu hủy đơn hàng.
     */
    public function reject(int $cancellationId): void
    {
        $admin = Auth::user();

        abort_unless(
            $admin && (int) $admin->role_id === 1,
            403
        );

        DB::transaction(function () use ($cancellationId) {
            $snapshot = OrderCancellation::query()
                ->findOrFail($cancellationId);

            $order = Order::query()
                ->where('order_id', $snapshot->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            $cancellation = OrderCancellation::query()
                ->where('cancellation_id', $cancellationId)
                ->where('order_id', $order->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($cancellation->status !== 'requested') {
                throw ValidationException::withMessages([
                    'cancellation' => 'Yêu cầu hủy này đã được xử lý.',
                ]);
            }

            $cancellation->status = 'rejected';
            $cancellation->save();
        }, 3);
    }
}
