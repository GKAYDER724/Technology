<?php

namespace App\Http\Controllers;

use App\Models\WarrantyRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WarrantyController extends Controller
{
    public function index()
    {
        $requests = WarrantyRequest::where('user_id', Auth::id())
            ->orderByDesc('warranty_request_id')
            ->get();

        return view('warranty.index', compact('requests'));
    }

    public function create()
    {
        $orderItems = DB::table('order_items as oi')
            ->join('orders as o', 'o.order_id', '=', 'oi.order_id')
            ->join('products as p', 'p.product_id', '=', 'oi.product_id')
            ->leftJoin('product_variants as pv', 'pv.variant_id', '=', 'oi.variant_id')
            ->where('o.user_id', Auth::id())
            ->whereIn('o.status', ['delivered', 'completed'])
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('warranty_requests as wr')
                    ->whereColumn('wr.order_item_id', 'oi.order_item_id');
            })
            ->select([
                'oi.order_item_id',
                'oi.quantity',
                'oi.unit_price',
                'o.order_code',
                'o.status as order_status',
                'p.name as product_name',
                'pv.variant_name',
            ])
            ->orderByDesc('oi.order_item_id')
            ->get();

        return view('warranty.create', compact('orderItems'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_item_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:1500'],
        ], [
            'order_item_id.required' => 'Vui lòng chọn sản phẩm cần bảo hành.',
            'reason.required' => 'Vui lòng nhập lý do bảo hành.',
            'reason.max' => 'Lý do bảo hành không được vượt quá 1500 ký tự.',
        ]);

        $userId = Auth::id();

        $warrantyRequest = DB::transaction(function () use ($validated, $userId) {
            $orderItem = DB::table('order_items as oi')
                ->join('orders as o', 'o.order_id', '=', 'oi.order_id')
                ->where('oi.order_item_id', $validated['order_item_id'])
                ->where('o.user_id', $userId)
                ->whereIn('o.status', ['delivered', 'completed'])
                ->lockForUpdate()
                ->first();

            if (!$orderItem) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'order_item_id' => 'Sản phẩm không hợp lệ hoặc đơn hàng chưa đủ điều kiện bảo hành.',
                ]);
            }

            $exists = WarrantyRequest::where(
                'order_item_id',
                $validated['order_item_id']
            )->exists();

            if ($exists) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'order_item_id' => 'Sản phẩm này đã có yêu cầu bảo hành.',
                ]);
            }

            do {
                $requestCode = 'ETBH'
                    . now()->format('Ymd')
                    . strtoupper(Str::random(8));
            } while (
                WarrantyRequest::where('request_code', $requestCode)->exists()
            );

            return WarrantyRequest::create([
                'user_id' => $userId,
                'order_item_id' => $validated['order_item_id'],
                'request_code' => $requestCode,
                'reason' => $validated['reason'],
                'status' => 'requested',
            ]);
        });

        return redirect()
            ->route('warranty.status')
            ->with('success', 'Gửi yêu cầu bảo hành thành công. Mã phiếu: '
                . $warrantyRequest->request_code);
    }


    public function status(Request $request)
    {
        $keyword = trim($request->query('keyword', ''));

        $query = WarrantyRequest::with([
            'orderItem.product',
            'orderItem.order',
            'history',
            'card',
        ])
            ->where('user_id', Auth::id());

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('request_code', 'like', '%' . $keyword . '%')
                    ->orWhereHas('card', function ($cardQuery) use ($keyword) {
                        $cardQuery->where('serial_no', 'like', '%' . $keyword . '%');
                    });
            });
        }

        $requests = $query
            ->orderByDesc('warranty_request_id')
            ->get();

        return view('warranty.status', compact('requests', 'keyword'));
    }


    public function history()
    {
        $requests = WarrantyRequest::with([
            'orderItem.product',
            'card',
        ])
            ->where('user_id', Auth::id())
            ->orderByDesc('warranty_request_id')
            ->paginate(10);

        return view('warranty.history', compact('requests'));
    }
}
