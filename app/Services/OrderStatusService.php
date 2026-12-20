<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderAssignmentHistory;
use App\Models\OrderCancellation;
use App\Models\OrderStatusHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderStatusService
{
    /**
     * Nhân viên tự tiếp nhận đơn hàng.
     * Nhận được đơn "pending" (COD / VNPay chưa xử lý) và "confirmed" (VNPay đã trả tiền).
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

            $oldStatus = OrderStatus::fromValue($order->status);

            if (
                !in_array($oldStatus, [OrderStatus::Pending, OrderStatus::Confirmed], true)
                || $order->assigned_to !== null
            ) {
                throw ValidationException::withMessages([
                    'order' =>
                        'Đơn hàng đã được tiếp nhận hoặc không còn ở trạng thái chờ xử lý.',
                ]);
            }

            $this->assertNoOpenCancellationRequest($order);
            $this->assertVnPayPaid($order);

            // Ghi lịch sử tiếp nhận.
            OrderAssignmentHistory::create([
                'order_id' => $order->order_id,
                'old_assigned_to' => null,
                'new_assigned_to' => $user->user_id,
                'assigned_by' => $user->user_id,
                'note' => 'Nhân viên tự tiếp nhận đơn hàng.',
            ]);

            $order->assigned_to = $user->user_id;

            $this->transition(
                $order,
                $oldStatus,
                OrderStatus::Processing,
                (int) $user->user_id,
                'Nhân viên tiếp nhận và bắt đầu xử lý đơn hàng.'
            );
        }, 3);
    }

    /**
     * Nhân viên/Admin cập nhật trạng thái đơn (pending|confirmed -> processing -> shipping).
     *
     * Khi chuyển sang "shipping" cần thông tin vận chuyển:
     *   $shipping = [
     *       'shipping_carrier'        => 'Giao Hàng Nhanh (GHN)',
     *       'tracking_code'           => 'GHN123456',
     *       'estimated_delivery_date' => '2026-12-25',   // không bắt buộc
     *   ]
     */
    public function update(
        Order $record,
        string $newStatus,
        ?string $note = null,
        array $shipping = []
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
            $shipping,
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

            $oldStatus = OrderStatus::fromValue($order->status);
            $target = OrderStatus::tryFrom($newStatus);

            if (
                $oldStatus === null
                || $target === null
                || !in_array($target, $oldStatus->nextForStaff(), true)
            ) {
                throw ValidationException::withMessages([
                    'new_status' =>
                        'Trạng thái không hợp lệ hoặc đơn hàng đã được cập nhật trước đó.',
                ]);
            }

            // Đơn có yêu cầu hủy chờ duyệt thì phải xử lý yêu cầu đó trước.
            $this->assertNoOpenCancellationRequest($order);

            /*
             * Bảo vệ đơn VNPay: chỉ xử lý/giao khi IPN đã xác nhận thanh toán.
             * Đơn COD giữ nguyên quy trình.
             */
            if (in_array($target, [OrderStatus::Processing, OrderStatus::Shipping], true)) {
                $this->assertVnPayPaid($order);
            }

            $extra = [];
            $historyNote = filled($note) ? trim($note) : null;

            if ($target === OrderStatus::Shipping) {
                $extra = $this->prepareShippingData($shipping);

                $summary = 'Bàn giao cho ' . $extra['shipping_carrier']
                    . ($extra['tracking_code'] ? '. Mã vận đơn: ' . $extra['tracking_code'] : '')
                    . '.';

                $historyNote = $historyNote
                    ? $summary . ' ' . $historyNote
                    : $summary;
            }

            $this->transition(
                $order,
                $oldStatus,
                $target,
                (int) $user->user_id,
                $historyNote,
                $extra
            );
        }, 3);
    }

    /**
     * KHÁCH HÀNG xác nhận đã nhận hàng: shipping -> completed (giao thành công).
     */
    public function confirmReceived(int $orderId, User $customer): void
    {
        DB::transaction(function () use ($orderId, $customer): void {
            $order = Order::query()
                ->where('order_id', $orderId)
                ->where('user_id', $customer->getKey())
                ->lockForUpdate()
                ->first();

            abort_if($order === null, 404);

            if (OrderStatus::fromValue($order->status) !== OrderStatus::Shipping) {
                throw ValidationException::withMessages([
                    'order' =>
                        'Bạn chỉ có thể xác nhận đã nhận hàng khi đơn hàng đang giao.',
                ]);
            }

            if ($this->hasOpenCancellationRequest($order)) {
                throw ValidationException::withMessages([
                    'order' =>
                        'Đơn hàng đang có yêu cầu hủy chờ xử lý nên chưa thể xác nhận nhận hàng.',
                ]);
            }

            $this->transition(
                $order,
                OrderStatus::Shipping,
                OrderStatus::Completed,
                (int) $customer->getKey(),
                'Khách hàng xác nhận đã nhận được hàng.'
            );
        }, 3);
    }

    /**
     * Tự hoàn tất các đơn đã giao quá $days ngày mà khách chưa phản hồi.
     * Trả về số đơn đã hoàn tất.
     */
    public function autoCompleteStale(int $days): int
    {
        if ($days <= 0) {
            return 0;
        }

        $cutoff = now()->subDays($days);

        $orderIds = Order::query()
            ->where('status', OrderStatus::Shipping->value)
            ->whereNotNull('shipped_at')
            ->where('shipped_at', '<=', $cutoff)
            ->pluck('order_id');

        $completed = 0;

        foreach ($orderIds as $orderId) {
            try {
                $done = DB::transaction(function () use ($orderId, $cutoff, $days): bool {
                    $order = Order::query()
                        ->lockForUpdate()
                        ->find($orderId);

                    // Kiểm tra lại sau khi khóa: có thể khách vừa xác nhận.
                    if (
                        $order === null
                        || OrderStatus::fromValue($order->status) !== OrderStatus::Shipping
                        || $order->shipped_at === null
                        || $order->shipped_at->gt($cutoff)
                        || $this->hasOpenCancellationRequest($order)
                    ) {
                        return false;
                    }

                    $this->transition(
                        $order,
                        OrderStatus::Shipping,
                        OrderStatus::Completed,
                        null, // hệ thống thực hiện
                        "Hệ thống tự động hoàn tất đơn sau {$days} ngày giao hàng, khách chưa phản hồi."
                    );

                    return true;
                }, 3);

                if ($done) {
                    $completed++;
                }
            } catch (Throwable $e) {
                // Một đơn lỗi không được làm hỏng cả lô.
                report($e);
            }
        }

        return $completed;
    }

    // ------------------------------------------------------------------
    // Nội bộ
    // ------------------------------------------------------------------

    /**
     * Ghi lịch sử + đổi trạng thái + cập nhật mốc thời gian, tất cả trong
     * transaction của hàm gọi.
     */
    private function transition(
        Order $order,
        OrderStatus $from,
        OrderStatus $to,
        ?int $changedBy,
        ?string $note,
        array $extra = []
    ): void {
        OrderStatusHistory::create([
            'order_id' => $order->order_id,
            'old_status' => $from->value,
            'new_status' => $to->value,
            'changed_by' => $changedBy,
            'note' => $note,
            'created_at' => now(),
        ]);

        $order->status = $to->value;

        if ($to === OrderStatus::Shipping) {
            $order->shipped_at = now();
        }

        if ($to === OrderStatus::Completed) {
            $order->completed_at = now();
        }

        foreach ($extra as $column => $value) {
            $order->{$column} = $value;
        }

        $order->save();
    }

    /**
     * Chuẩn hóa + kiểm tra thông tin vận chuyển.
     */
    private function prepareShippingData(array $shipping): array
    {
        $carrier = trim((string) ($shipping['shipping_carrier'] ?? ''));
        $trackingCode = trim((string) ($shipping['tracking_code'] ?? ''));
        $estimated = $shipping['estimated_delivery_date'] ?? null;

        if ($carrier === '') {
            throw ValidationException::withMessages([
                'shipping_carrier' => 'Vui lòng chọn đơn vị vận chuyển.',
            ]);
        }

        $selfDelivery = (string) config('orders.self_delivery_carrier');

        if ($trackingCode === '' && $carrier !== $selfDelivery) {
            throw ValidationException::withMessages([
                'tracking_code' => 'Vui lòng nhập mã vận đơn của đơn vị vận chuyển.',
            ]);
        }

        if (mb_strlen($carrier) > 100 || mb_strlen($trackingCode) > 100) {
            throw ValidationException::withMessages([
                'tracking_code' => 'Thông tin vận chuyển quá dài (tối đa 100 ký tự).',
            ]);
        }

        $estimatedDate = null;

        if (filled($estimated)) {
            try {
                $estimatedDate = Carbon::parse($estimated)->startOfDay();
            } catch (Throwable) {
                throw ValidationException::withMessages([
                    'estimated_delivery_date' => 'Ngày dự kiến giao không hợp lệ.',
                ]);
            }

            if ($estimatedDate->lt(today())) {
                throw ValidationException::withMessages([
                    'estimated_delivery_date' => 'Ngày dự kiến giao không được ở quá khứ.',
                ]);
            }
        }

        return [
            'shipping_carrier' => $carrier,
            'tracking_code' => $trackingCode !== '' ? $trackingCode : null,
            'estimated_delivery_date' => $estimatedDate?->toDateString(),
        ];
    }

    /**
     * Đơn VNPay chỉ được xử lý/giao khi thanh toán đã được IPN xác nhận.
     */
    private function assertVnPayPaid(Order $order): void
    {
        if (strtoupper((string) $order->payment_method) !== 'VNPAY') {
            return;
        }

        $payment = $order->payments()
            ->where('payment_method', 'vnpay')
            ->orderByDesc('payment_id')
            ->lockForUpdate()
            ->first();

        if ($payment && $payment->status === 'paid') {
            return;
        }

        $message = $payment && $payment->status === 'paid_stock_issue'
            ? 'Đơn VNPay đã thanh toán nhưng tồn kho có vấn đề. Admin cần kiểm tra kho trước khi xử lý.'
            : 'Đơn hàng VNPay chưa được xác nhận thanh toán thành công. Không thể chuyển trạng thái.';

        throw ValidationException::withMessages([
            'new_status' => $message,
        ]);
    }

    private function assertNoOpenCancellationRequest(Order $order): void
    {
        if ($this->hasOpenCancellationRequest($order)) {
            throw ValidationException::withMessages([
                'order' =>
                    'Đơn hàng đang có yêu cầu hủy chờ Admin duyệt. Hãy xử lý yêu cầu đó trước.',
            ]);
        }
    }

    /**
     * Gọi SAU khi đã khóa đơn hàng (cùng thứ tự khóa với OrderCancellationService).
     */
    private function hasOpenCancellationRequest(Order $order): bool
    {
        return OrderCancellation::query()
            ->where('order_id', $order->order_id)
            ->where('status', 'requested')
            ->lockForUpdate()
            ->exists();
    }
}
