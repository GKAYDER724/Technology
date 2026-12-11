<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderCancellation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    private function getCartCount(): int
    {
        return (int) DB::table('carts')
            ->join('cart_items', 'carts.cart_id', '=', 'cart_items.cart_id')
            ->where('carts.user_id', Auth::id())
            ->sum('cart_items.quantity');
    }

    /**
     * Lịch sử đơn hàng của người dùng đang đăng nhập.
     */
    public function index(Request $request)
    {
        $userId = Auth::id();

        $query = DB::table('orders')
            ->where('user_id', $userId);

        $keyword = trim((string) $request->input('keyword', ''));

        if ($keyword !== '') {
            $query->where('order_code', 'like', '%' . $keyword . '%');
        }

        $statusFilter = $request->input('status', 'all');

        if ($statusFilter === 'completed') {
            $query->whereIn('status', ['completed', 'delivered']);
        } elseif ($statusFilter !== 'all' && $statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        if (Schema::hasColumn('orders', 'created_at')) {
            $query->orderByDesc('created_at');
        } else {
            $query->orderByDesc('order_id');
        }

        $orders = $query->paginate(8)->withQueryString();

        $orderIds = $orders->getCollection()
            ->pluck('order_id')
            ->all();

        $itemsByOrder = collect();

        if (!empty($orderIds)) {
            $itemsByOrder = DB::table('order_items as oi')
                ->join('products as p', 'oi.product_id', '=', 'p.product_id')
                ->leftJoin(
                    'product_variants as pv',
                    'oi.variant_id',
                    '=',
                    'pv.variant_id'
                )
                ->whereIn('oi.order_id', $orderIds)
                ->select([
                    'oi.order_id',
                    'oi.order_item_id',
                    'oi.quantity',
                    'oi.unit_price',
                    'p.name as product_name',
                    'pv.variant_name',
                ])
                ->selectSub(function ($subQuery) {
                    $subQuery->from('product_images as pi')
                        ->select('pi.image')
                        ->whereColumn('pi.product_id', 'oi.product_id')
                        ->orderByDesc('pi.is_primary')
                        ->orderByDesc('pi.image_id')
                        ->limit(1);
                }, 'image')
                ->get()
                ->groupBy('order_id');
        }

        foreach ($orders as $order) {
            $order->items = $itemsByOrder->get(
                $order->order_id,
                collect()
            );
        }

        $statuses = DB::table('orders')
            ->where('user_id', $userId)
            ->whereNotNull('status')
            ->distinct()
            ->orderBy('status')
            ->pluck('status');

        return view('orders.index', [
            'orders' => $orders,
            'statuses' => $statuses,
            'currentStatus' => $statusFilter,
            'keyword' => $keyword,
            'cartCount' => $this->getCartCount(),
        ]);
    }

    /**
     * Chi tiết đơn hàng.
     */
    public function show($id)
    {
        $order = DB::table('orders')
            ->where('order_id', $id)
            ->where('user_id', Auth::id())
            ->first();

        abort_if(!$order, 404);

        $items = DB::table('order_items as oi')
            ->join('products as p', 'oi.product_id', '=', 'p.product_id')
            ->leftJoin(
                'product_variants as pv',
                'oi.variant_id',
                '=',
                'pv.variant_id'
            )
            ->where('oi.order_id', $order->order_id)
            ->select([
                'oi.order_item_id',
                'oi.product_id',
                'oi.variant_id',
                'oi.quantity',
                'oi.unit_price',
                'p.name as product_name',
                'pv.variant_name',
            ])
            ->selectSub(function ($subQuery) {
                $subQuery->from('product_images as pi')
                    ->select('pi.image')
                    ->whereColumn('pi.product_id', 'oi.product_id')
                    ->orderByDesc('pi.is_primary')
                    ->orderByDesc('pi.image_id')
                    ->limit(1);
            }, 'image')
            ->get();

        return view('orders.show', [
            'order' => $order,
            'items' => $items,
            'cartCount' => $this->getCartCount(),
        ]);
    }

    /**
     * Hiển thị trang yêu cầu hủy đơn hàng.
     */
    public function cancelForm($id)
    {
        $order = Order::where('order_id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $allowedStatuses = [
            'pending',
            'processing',
            'confirmed',
            'shipping',
        ];

        $orderStatus = strtolower(trim((string) $order->status));

        if (!in_array($orderStatus, $allowedStatuses, true)) {
            return redirect()
                ->route('orders.show', $order->order_id)
                ->with(
                    'error',
                    'Đơn hàng này không còn đủ điều kiện gửi yêu cầu hủy.'
                );
        }

        $existingRequest = OrderCancellation::where(
            'order_id',
            $order->order_id
        )
            ->whereIn('status', ['requested', 'approved'])
            ->first();

        if ($existingRequest) {
            return redirect()
                ->route('orders.show', $order->order_id)
                ->with(
                    'info',
                    'Đơn hàng đã có yêu cầu hủy đang được xử lý hoặc đã được duyệt.'
                );
        }

        $items = DB::table('order_items as oi')
            ->join('products as p', 'oi.product_id', '=', 'p.product_id')
            ->leftJoin(
                'product_variants as pv',
                'oi.variant_id',
                '=',
                'pv.variant_id'
            )
            ->where('oi.order_id', $order->order_id)
            ->select([
                'oi.order_item_id',
                'oi.quantity',
                'oi.unit_price',
                'p.name as product_name',
                'pv.variant_name',
            ])
            ->selectSub(function ($subQuery) {
                $subQuery->from('product_images as pi')
                    ->select('pi.image')
                    ->whereColumn('pi.product_id', 'oi.product_id')
                    ->orderByDesc('pi.is_primary')
                    ->orderByDesc('pi.image_id')
                    ->limit(1);
            }, 'image')
            ->get();

        $payment = DB::table('payments')
            ->where('order_id', $order->order_id)
            ->orderByDesc('payment_id')
            ->first();

        return view('orders.cancel', [
            'order' => $order,
            'items' => $items,
            'payment' => $payment,
            'cartCount' => $this->getCartCount(),
        ]);
    }

    /**
     * Lưu yêu cầu hủy đơn hàng của khách.
     */
    public function submitCancellation(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:250'],
            'note' => ['nullable', 'string', 'max:500'],
            'confirm_cancel' => ['required', 'accepted'],
        ], [
            'reason.required' => 'Vui lòng chọn lý do hủy đơn hàng.',
            'reason.max' => 'Lý do hủy không hợp lệ.',
            'confirm_cancel.required' => 'Vui lòng xác nhận yêu cầu hủy đơn.',
            'confirm_cancel.accepted' => 'Bạn cần xác nhận trước khi gửi yêu cầu.',
            'note.max' => 'Chi tiết yêu cầu không được vượt quá 500 ký tự.',
        ]);

        DB::transaction(function () use ($validated, $id) {
            $order = Order::where('order_id', $id)
                ->where('user_id', Auth::id())
                ->lockForUpdate()
                ->firstOrFail();

            $allowedStatuses = [
                'pending',
                'processing',
                'confirmed',
                'shipping',
            ];

            $orderStatus = strtolower(trim((string) $order->status));

            if (!in_array($orderStatus, $allowedStatuses, true)) {
                throw ValidationException::withMessages([
                    'order' => 'Đơn hàng này không còn đủ điều kiện gửi yêu cầu hủy.',
                ]);
            }

            $existingRequest = OrderCancellation::where(
                'order_id',
                $order->order_id
            )
                ->whereIn('status', ['requested', 'approved'])
                ->lockForUpdate()
                ->first();

            if ($existingRequest) {
                throw ValidationException::withMessages([
                    'order' => 'Đơn hàng đã có yêu cầu hủy đang được xử lý hoặc đã được duyệt.',
                ]);
            }

            $reason = trim($validated['reason']);
            $note = trim((string) ($validated['note'] ?? ''));

            if ($note !== '') {
                $reason .= "\nChi tiết: " . $note;
            }

            $reason = mb_substr($reason, 0, 1000);

            OrderCancellation::create([
                'order_id' => $order->order_id,
                'reason' => $reason,
                'status' => 'requested',
                'requested_at' => now(),
                'approved_at' => null,
                'approved_by' => null,
            ]);
        }, 3);

        return redirect()
            ->route('orders.show', $id)
            ->with(
                'success',
                'Gửi yêu cầu hủy đơn hàng thành công. Vui lòng chờ ElectroTech kiểm tra và phản hồi.'
            );
    }


    /**
     * Khách hàng xác nhận đã nhận được hàng.
     *
     * Chỉ chủ sở hữu đơn hàng mới được xác nhận.
     * Chỉ đơn hàng đang giao (shipping) mới được xác nhận.
     */
    public function confirmReceived($id)
    {
        DB::transaction(function () use ($id) {
            $order = DB::table('orders')
                ->where('order_id', $id)
                ->where('user_id', Auth::id())
                ->lockForUpdate()
                ->first();

            if (!$order) {
                abort(404);
            }

            $currentStatus = strtolower(trim((string) $order->status));

            if ($currentStatus !== 'shipping') {
                throw ValidationException::withMessages([
                    'order' => 'Bạn chỉ có thể xác nhận đã nhận hàng khi đơn hàng đang giao.',
                ]);
            }

            $updated = DB::table('orders')
                ->where('order_id', $order->order_id)
                ->where('user_id', Auth::id())
                ->where('status', 'shipping')
                ->update([
                    'status' => 'completed',
                ]);

            if ($updated !== 1) {
                throw ValidationException::withMessages([
                    'order' => 'Không thể xác nhận đơn hàng. Vui lòng tải lại trang.',
                ]);
            }

            DB::table('order_status_histories')->insert([
                'order_id' => $order->order_id,
                'old_status' => 'shipping',
                'new_status' => 'completed',
                'changed_by' => Auth::id(),
                'note' => 'Khách hàng xác nhận đã nhận được hàng.',
                'created_at' => now(),
            ]);
        }, 3);

        return redirect()
            ->route('orders.show', $id)
            ->with(
                'success',
                'Cảm ơn bạn! Bạn đã xác nhận nhận hàng thành công.'
            );
    }
}
