<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Services\VnPayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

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
            ->leftJoin('product_variants as pv', 'ci.variant_id', '=', 'pv.variant_id')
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
                'ci.unit_price',
                'p.name as product_name',
                'pv.variant_name',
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

        $subtotal = $cartItems->sum(function ($item) {
            return (float) $item->unit_price * $item->quantity;
        });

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
     * Xử lý đặt hàng COD và VNPay.
     */
    public function store(Request $request, VnPayService $vnPayService)
    {
        $validated = $request->validate([
            'receiver_name' => ['required', 'string', 'max:120'],
            'receiver_phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^[0-9+\s().-]+$/',
            ],
            'city' => ['required', 'string', 'max:120'],
            'district' => ['required', 'string', 'max:120'],
            'ward' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:250'],
            'payment_method' => ['required', 'in:cod,vnpay'],
        ], [
            'receiver_name.required' => 'Vui lòng nhập tên người nhận.',
            'receiver_phone.required' => 'Vui lòng nhập số điện thoại.',
            'receiver_phone.regex' => 'Số điện thoại không hợp lệ.',
            'city.required' => 'Vui lòng chọn tỉnh/thành phố.',
            'district.required' => 'Vui lòng chọn quận/huyện.',
            'ward.required' => 'Vui lòng nhập phường/xã.',
            'address.required' => 'Vui lòng nhập địa chỉ cụ thể.',
            'payment_method.in' => 'Phương thức thanh toán không hợp lệ.',
        ]);

        $paymentMethod = $validated['payment_method'];

        // Không tạo đơn VNPay nếu chưa có thông tin xác thực.
        if (
            $paymentMethod === 'vnpay' &&
            !$vnPayService->isConfigured()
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
                $request,
                $vnPayService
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
                $totalAmount = 0;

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

                    // Lấy giá hiện tại từ database.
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

                    $totalAmount += $price * $quantity;

                    $orderItems[] = [
                        'product_id' => $product->product_id,
                        'variant_id' => $variant?->variant_id,
                        'quantity' => $quantity,
                        'unit_price' => $price,
                    ];

                    /*
                     * COD: trừ tồn kho ngay khi tạo đơn.
                     * VNPay: chưa trừ tồn kho.
                     * Chỉ IPN hợp lệ mới thực hiện trừ kho.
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
                    $validated['district'],
                    $validated['city'],
                ]);

                // Sinh mã đơn hàng.
                do {
                    $orderCode = 'ET' . now()->format('YmdHis')
                        . strtoupper(Str::random(5));
                } while (
                    Order::where('order_code', $orderCode)->exists()
                );

                // Tạo đơn hàng.
                $order = new Order();

                $order->user_id = Auth::id();
                $order->order_code = $orderCode;
                $order->name = $validated['receiver_name'];
                $order->phone = $validated['receiver_phone'];
                $order->address = $fullAddress;
                $order->total_amount = $totalAmount;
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

                $payment = null;
                $paymentUrl = null;

                if ($paymentMethod === 'vnpay') {
                    // Sinh mã giao dịch duy nhất.
                    do {
                        $paymentCode = 'ETPAY'
                            . now()->format('YmdHis')
                            . strtoupper(Str::random(8));
                    } while (
                        Payment::where('payment_code', $paymentCode)->exists()
                    );

                    // Tạo bản ghi thanh toán chờ xử lý.
                    $payment = Payment::create([
                        'order_id' => $order->order_id,
                        'payment_code' => $paymentCode,
                        'payment_method' => 'vnpay',
                        'amount' => $totalAmount,
                        'status' => 'pending',
                    ]);

                    // Tạo URL trước khi xóa giỏ hàng.
                    // Nếu có lỗi, transaction sẽ rollback.
                    $paymentUrl = $vnPayService->createPaymentUrl(
                        $payment,
                        $request,
                        'Thanh toan don hang ' . $orderCode
                    );
                }

                // Chỉ xóa giỏ hàng khi đã tạo đơn thành công.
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
