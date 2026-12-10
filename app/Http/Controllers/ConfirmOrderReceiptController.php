<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConfirmOrderReceiptController extends Controller
{
    public function __invoke(int $id): RedirectResponse
    {
        $user = auth()->user();

        abort_unless($user !== null, 401);

        DB::transaction(function () use ($id, $user): void {

            // Chỉ lấy đơn hàng thuộc về khách hàng đang đăng nhập.
            $order = Order::query()
                ->where('order_id', $id)
                ->where('user_id', $user->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Chỉ được xác nhận khi đơn đã được giao cho đơn vị vận chuyển.
            if ($order->status !== 'shipping') {
                throw ValidationException::withMessages([
                    'order' => 'Chỉ có thể xác nhận nhận hàng khi đơn đang ở trạng thái giao hàng.',
                ]);
            }

            // Ghi lịch sử xác nhận nhận hàng.
            OrderStatusHistory::create([
                'order_id' => $order->order_id,
                'old_status' => 'shipping',
                'new_status' => 'completed',
                'changed_by' => $user->user_id,
                'note' => 'Khách hàng xác nhận đã nhận được hàng.',
            ]);

            // Hoàn thành đơn hàng.
            $order->status = 'completed';
            $order->save();
        }, 3);

        return back()->with(
            'success',
            'Bạn đã xác nhận nhận hàng thành công.'
        );
    }
}
