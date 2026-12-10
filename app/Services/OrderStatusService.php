<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderStatusService
{
    public function update(
        Order $record,
        string $newStatus,
        ?string $note = null
    ): void {
        $user = auth()->user();

        abort_unless(
            in_array((int) $user?->role_id, [1, 2], true),
            403
        );

        DB::transaction(function () use (
            $record,
            $newStatus,
            $note,
            $user
        ): void {
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($record->getKey());

            // Staff chỉ được xử lý đơn hàng được phân công.
            if (
                (int) $user->role_id === 2
                && (int) $order->assigned_to !== (int) $user->user_id
            ) {
                abort(403);
            }

            $allowedTransitions = [
                'pending' => ['processing'],
                'processing' => ['delivered'],
            ];

            $oldStatus = $order->status;

            if (
                !in_array(
                    $newStatus,
                    $allowedTransitions[$oldStatus] ?? [],
                    true
                )
            ) {
                throw ValidationException::withMessages([
                    'new_status' =>
                        'Trạng thái không hợp lệ hoặc đơn hàng đã được cập nhật trước đó.',
                ]);
            }

            /*
             * Bảo vệ đơn VNPay:
             * Chỉ cho phép xử lý/giao hàng khi thanh toán
             * đã được IPN xác nhận thành công.
             *
             * Đơn COD vẫn giữ nguyên quy trình hiện tại.
             */
            if (
                strtoupper((string) $order->payment_method) === 'VNPAY'
                && in_array($newStatus, ['processing', 'delivered'], true)
            ) {
                $payment = $order->payments()
                    ->where('payment_method', 'vnpay')
                    ->orderByDesc('payment_id')
                    ->lockForUpdate()
                    ->first();

                if (!$payment || $payment->status !== 'paid') {
                    throw ValidationException::withMessages([
                        'new_status' =>
                            'Đơn hàng VNPay chưa được xác nhận thanh toán thành công. Không thể chuyển trạng thái.',
                    ]);
                }
            }

            OrderStatusHistory::create([
                'order_id' => $order->order_id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'changed_by' => $user->user_id,
                'note' => filled($note) ? trim($note) : null,
            ]);

            $order->status = $newStatus;
            $order->save();
        }, 3);
    }
}
