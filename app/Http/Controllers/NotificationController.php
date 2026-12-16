<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    /**
     * Truy vấn các thông báo thuộc nhóm đơn hàng.
     * Bao gồm order và tất cả loại order_*.
     */
    private function orderNotifications($userId)
    {
        return Notification::query()
            ->where('user_id', $userId)
            ->where(function ($query) {
                $query->where('type', 'order')
                    ->orWhere('type', 'like', 'order\_%');
            });
    }

    /**
     * Danh sách thông báo của người dùng đang đăng nhập.
     */
    public function index(Request $request)
    {
        $userId = auth()->id();

        $allowedFilters = [
            'all',
            'order',
            'promotion',
            'system',
        ];

        $filter = $request->query('filter', 'all');

        if (!in_array($filter, $allowedFilters, true)) {
            $filter = 'all';
        }

        // Lấy thông báo của tài khoản hiện tại.
        $query = Notification::query()
            ->where('user_id', $userId);

        // Lọc thông báo theo danh mục.
        if ($filter === 'order') {
            $query = $this->orderNotifications($userId);
        } elseif ($filter !== 'all') {
            $query->where('type', $filter);
        }

        $notifications = $query
            ->orderByDesc('created_at')
            ->orderByDesc('notification_id')
            ->paginate(10)
            ->withQueryString();

        // Tổng số thông báo chưa đọc.
        $unreadCount = Notification::query()
            ->where('user_id', $userId)
            ->where('is_read', 0)
            ->count();

        // Đếm thông báo theo từng danh mục.
        $filterCounts = [
            'all' => Notification::where('user_id', $userId)
                ->count(),

            'order' => $this->orderNotifications($userId)
                ->count(),

            'promotion' => Notification::where('user_id', $userId)
                ->where('type', 'promotion')
                ->count(),

            'system' => Notification::where('user_id', $userId)
                ->where('type', 'system')
                ->count(),
        ];

        // Tổng số sản phẩm trong giỏ hàng.
        $cartCount = DB::table('carts as c')
            ->leftJoin('cart_items as ci', 'c.cart_id', '=', 'ci.cart_id')
            ->where('c.user_id', $userId)
            ->sum('ci.quantity');

        return view('notifications.index', compact(
            'notifications',
            'filter',
            'filterCounts',
            'unreadCount',
            'cartCount'
        ));
    }

    /**
     * Đánh dấu một thông báo là đã đọc.
     */
    public function markAsRead($id)
    {
        $notification = Notification::query()
            ->where('notification_id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $notification->update([
            'is_read' => 1,
        ]);

        return back()->with(
            'success',
            'Đã đánh dấu thông báo là đã đọc.'
        );
    }

    /**
     * Đánh dấu tất cả thông báo là đã đọc.
     */
    public function markAllAsRead()
    {
        Notification::query()
            ->where('user_id', auth()->id())
            ->where('is_read', 0)
            ->update([
                'is_read' => 1,
            ]);

        return back()->with(
            'success',
            'Đã đánh dấu tất cả thông báo là đã đọc.'
        );
    }
}
