<?php

namespace App\Services;

use App\Enums\OrderStatus;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Dựng dữ liệu "hành trình đơn hàng" hiển thị cho KHÁCH HÀNG.
 *
 * Chỉ trả về nội dung dành cho khách: ghi chú nội bộ của nhân viên
 * (order_status_histories.note) KHÔNG bao giờ được đưa ra ngoài.
 */
class OrderTrackingService
{
    /**
     * @param  object  $order  Bản ghi từ DB::table('orders')
     */
    public function build(object $order): array
    {
        $status = OrderStatus::fromValue($order->status) ?? OrderStatus::Pending;
        $canonical = $status->canonical();
        $isCancelled = $canonical === OrderStatus::Cancelled;

        $histories = DB::table('order_status_histories')
            ->where('order_id', $order->order_id)
            ->orderBy('created_at')
            ->orderBy('history_id')
            ->get();

        $firstAt = function (array $values) use ($histories): ?Carbon {
            $row = $histories->first(
                fn ($h) => in_array(strtolower((string) $h->new_status), $values, true)
            );

            return $row ? Carbon::parse($row->created_at) : null;
        };

        $placedAt = $this->date($order->created_at ?? null);
        $shippedAt = $this->date($order->shipped_at ?? null) ?? $firstAt(['shipping']);
        $completedAt = $this->date($order->completed_at ?? null)
            ?? $firstAt(['completed', 'delivered']);

        $cancellation = DB::table('order_cancellations')
            ->where('order_id', $order->order_id)
            ->orderByDesc('cancellation_id')
            ->first();

        $openCancellation = $cancellation && $cancellation->status === 'requested'
            ? $cancellation
            : null;

        // ---- Thanh tiến trình 4 bước -------------------------------------
        $stage = $canonical->stage();

        $steps = [
            ['key' => 'placed', 'label' => 'Đặt hàng', 'at' => $placedAt],
            ['key' => 'preparing', 'label' => 'Chuẩn bị hàng', 'at' => $firstAt(['processing'])],
            ['key' => 'shipping', 'label' => 'Đang giao', 'at' => $shippedAt],
            ['key' => 'completed', 'label' => 'Giao thành công', 'at' => $completedAt],
        ];

        foreach ($steps as $index => &$step) {
            if ($stage >= 3 || $index < $stage) {
                $step['state'] = 'done';
            } elseif ($index === $stage) {
                $step['state'] = 'current';
            } else {
                $step['state'] = 'upcoming';
            }
        }
        unset($step);

        // ---- Nhật ký hành trình (mới nhất trước) --------------------------
        $events = [];

        if ($placedAt) {
            $events[] = [
                'title' => 'Đặt hàng thành công',
                'detail' => null,
                'at' => $placedAt,
                'tone' => 'muted',
            ];
        }

        $paidPayment = DB::table('payments')
            ->where('order_id', $order->order_id)
            ->where('payment_method', 'vnpay')
            ->where('status', 'paid')
            ->orderByDesc('payment_id')
            ->first();

        if ($paidPayment && $paidPayment->paid_at) {
            $events[] = [
                'title' => 'Thanh toán VNPay thành công',
                'detail' => null,
                'at' => Carbon::parse($paidPayment->paid_at),
                'tone' => 'muted',
            ];
        }

        foreach ($histories as $history) {
            $to = OrderStatus::fromValue($history->new_status);

            // "pending" là bước khởi tạo, đã có dòng "Đặt hàng thành công" ở trên.
            if ($to === null || $to === OrderStatus::Pending) {
                continue;
            }

            // "confirmed" do IPN VNPay tạo, đã có dòng "Thanh toán thành công".
            if ($to === OrderStatus::Confirmed && $paidPayment) {
                continue;
            }

            $title = $to->customerEvent();
            $detail = null;

            if ($to === OrderStatus::Shipping && filled($order->shipping_carrier ?? null)) {
                $detail = 'Đơn vị vận chuyển: ' . $order->shipping_carrier
                    . (filled($order->tracking_code ?? null)
                        ? ' - Mã vận đơn: ' . $order->tracking_code
                        : '');
            }

            // Đơn do hệ thống tự hoàn tất (không có người thực hiện).
            if ($to->canonical() === OrderStatus::Completed && $history->changed_by === null) {
                $title = 'Đơn hàng tự động hoàn tất';
                $detail = 'Hệ thống xác nhận giao thành công sau thời gian chờ phản hồi.';
            }

            $events[] = [
                'title' => $title,
                'detail' => $detail,
                'at' => Carbon::parse($history->created_at),
                'tone' => $to->tone(),
            ];
        }

        usort(
            $events,
            fn (array $a, array $b) => $b['at']->getTimestamp() <=> $a['at']->getTimestamp()
        );

        // ---- Thông tin vận chuyển ----------------------------------------
        $shipping = null;

        if (filled($order->shipping_carrier ?? null)) {
            $shipping = [
                'carrier' => $order->shipping_carrier,
                'tracking_code' => $order->tracking_code ?? null,
                'eta' => $this->date($order->estimated_delivery_date ?? null),
                'shipped_at' => $shippedAt,
            ];
        }

        $days = (int) config('orders.auto_complete_days', 7);

        return [
            'status' => $canonical,
            'tone' => $canonical->tone(),
            'headline' => $canonical->customerHeadline(),
            'hint' => $canonical->customerHint(),
            'is_cancelled' => $isCancelled,
            'is_completed' => $canonical === OrderStatus::Completed,
            'steps' => $steps,
            'events' => $events,
            'shipping' => $shipping,
            'completed_at' => $completedAt,
            'open_cancellation' => $openCancellation,
            'cancel_reason' => $isCancelled && $cancellation && $cancellation->status === 'approved'
                ? $cancellation->reason
                : null,
            'can_confirm' => $canonical === OrderStatus::Shipping && !$openCancellation,
            'auto_complete_at' => $canonical === OrderStatus::Shipping && $shippedAt && $days > 0
                ? $shippedAt->copy()->addDays($days)
                : null,
        ];
    }

    private function date(mixed $value): ?Carbon
    {
        return filled($value) ? Carbon::parse($value) : null;
    }
}
