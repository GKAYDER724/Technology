<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderAssignmentHistory;
use App\Models\OrderStatusHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderStatusService
{
    /**
     * Nhân viên tự tiếp nhận đơn hàng.
     */
    public function accept(Order $record): void
    {
        $user = auth()->user();

        // Chỉ nhân viên mới được tự tiếp nhận đơn.
        abort_unless(
            $user !== null && (int) $user->role_id === 2,
            403
        );

        DB::transaction(function () use ($record, $user): void {
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($record->getKey());

            // Chỉ nhận đơn đang chờ và chưa có người phụ trách.
            if (
                $order->status !== 'pending'
                || $order->assigned_to !== null
            ) {
                throw ValidationException::withMessages([
                    'order' =>
                        'Đơn hàng đã được tiếp nhận hoặc không còn ở trạng thái chờ xử lý.',
                ]);
            }

            // Ghi lịch sử tiếp nhận.
            OrderAssignmentHistory::create([
                'order_id' => $order->order_id,
                'old_assigned_to' => null,
                'new_assigned_to' => $user->user_id,
                'assigned_by' => $user->user_id,
                'note' => 'Nhân viên tự tiếp nhận đơn hàng.',
            ]);

            // Ghi lịch sử chuyển trạng thái.
            OrderStatusHistory::create([
                'order_id' => $order->order_id,
                'old_status' => 'pending',
                'new_status' => 'processing',
                'changed_by' => $user->user_id,
                'note' => 'Nhân viên tiếp nhận và bắt đầu xử lý đơn hàng.',
            ]);

            // Cập nhật người phụ trách và trạng thái.
            $order->assigned_to = $user->user_id;
            $order->status = 'processing';
            $order->save();
        }, 3);
    }

    /**
     * Cập nhật trạng thái đơn hàng.
     */
    public function update(
        Order $record,
        string $newStatus,
        ?string $note = null
    ): void {
        $user = auth()->user();

        abort_unless(
            $user !== null
            && in_array((int) $user->role_id, [1, 2], true),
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

            // Staff chỉ được xử lý đơn được giao cho mình.
            if (
                (int) $user->role_id === 2
                && (int) $order->assigned_to !== (int) $user->user_id
            ) {
                abort(403);
            }

            $allowedTransitions = [
                'pending' => ['processing'],
                'processing' => ['shipping'],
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
