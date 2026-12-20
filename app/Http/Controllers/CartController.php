<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CartController extends Controller
{
    /**
     * Phí vận chuyển mặc định.
     */
    private const SHIPPING_FEE = 30000;

    /**
     * Lấy giỏ hàng của người dùng đang đăng nhập.
     * Nếu chưa có thì tạo giỏ hàng mới.
     */
    private function getUserCart(): Cart
    {
        return Cart::firstOrCreate([
            'user_id' => Auth::id(),
        ]);
    }

    /**
     * Hiển thị giỏ hàng.
     */
    public function index()
    {
        $userId = Auth::id();

        // Lấy giỏ hàng của người dùng.
        $cart = DB::table('carts')
            ->where('user_id', $userId)
            ->first();

        // Mặc định giỏ hàng rỗng.
        $cartItems = collect();

        // Lấy danh sách sản phẩm trong giỏ.
        if ($cart) {
            $cartItems = DB::table('cart_items as ci')
                ->join('products as p', 'ci.product_id', '=', 'p.product_id')
                ->leftJoin(
                    'product_variants as pv',
                    'ci.variant_id',
                    '=',
                    'pv.variant_id'
                )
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
                    'p.stock as product_stock',
                    'pv.variant_name',
                    'pv.stock as variant_stock',
                    DB::raw("
                        COALESCE(
                            NULLIF(pv.image, ''),
                            pi.image
                        ) as product_image
                    ")
                )
                ->orderByDesc('ci.cart_item_id')
                ->get();
        }

        // Tính tổng tiền hàng.
        $subtotal = (int) $cartItems->sum(function ($item) {
            return (float) $item->unit_price * (int) $item->quantity;
        });

        // Tổng số lượng sản phẩm.
        $cartCount = (int) $cartItems->sum('quantity');

        // Lấy danh sách voucher đang hoạt động và còn hạn.
        $now = now();

        $vouchers = Voucher::query()
            ->where('status', 'active')
            ->where('starts_at', '<=', $now)
            ->where('expires_at', '>=', $now)
            ->where(function ($query) {
                $query->whereNull('usage_limit')
                    ->orWhereColumn('used_count', '<', 'usage_limit');
            })
            ->orderBy('min_order_amount')
            ->orderByDesc('discount_value')
            ->get();

        /*
         * TÍNH TIỀN GIỎ HÀNG
         *
         * Chưa áp dụng voucher:
         * - Giảm giá sản phẩm: 0
         * - Giảm phí vận chuyển: 0
         * - Phí vận chuyển: 30.000đ
         */

        $shipping = self::SHIPPING_FEE;

        $discount = 0;

        $shippingDiscount = 0;

        $shippingAfterDiscount = max(
            0,
            $shipping - $shippingDiscount
        );

        $total = max(
            0,
            $subtotal - $discount + $shippingAfterDiscount
        );

        return view('cart', [
            'cart' => $cart,
            'cartItems' => $cartItems,
            'cartCount' => $cartCount,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping' => $shipping,
            'shippingDiscount' => $shippingDiscount,
            'shippingAfterDiscount' => $shippingAfterDiscount,
            'total' => $total,
            'vouchers' => $vouchers,
        ]);
    }

    /**
     * Thêm sản phẩm vào giỏ hàng.
     */

    public function add(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'variant_id' => ['nullable', 'integer'],
            'quantity' => ['required', 'integer', 'min:1'],
            'buy_now' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first(),
                ], 422);
            }

            return back()->with('error', $validator->errors()->first());
        }

        try {
            $result = DB::transaction(function () use ($request, $id) {

                $product = DB::table('products')
                    ->where('product_id', $id)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->first();

                if (!$product) {
                    throw new \Exception(
                        'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.'
                    );
                }

                $variant = null;

                // Kiểm tra sản phẩm có biến thể đang hoạt động không.
                $hasVariants = DB::table('product_variants')
                    ->where('product_id', $id)
                    ->where('status', 'active')
                    ->exists();

                if ($hasVariants && !$request->filled('variant_id')) {
                    throw new \Exception(
                        'Vui lòng chọn phiên bản sản phẩm.'
                    );
                }

                // Kiểm tra biến thể được chọn.
                if ($request->filled('variant_id')) {
                    $variant = DB::table('product_variants')
                        ->where('variant_id', $request->variant_id)
                        ->where('product_id', $id)
                        ->where('status', 'active')
                        ->lockForUpdate()
                        ->first();

                    if (!$variant) {
                        throw new \Exception(
                            'Phiên bản sản phẩm không hợp lệ.'
                        );
                    }
                }

                $quantity = (int) $request->quantity;

                // Lấy tồn kho.
                $stock = $variant
                    ? (int) $variant->stock
                    : (int) $product->stock;

                if ($stock <= 0) {
                    throw new \Exception(
                        'Sản phẩm hiện đã hết hàng.'
                    );
                }

                if ($quantity > $stock) {
                    throw new \Exception(
                        "Số lượng vượt quá tồn kho. Hiện chỉ còn {$stock} sản phẩm."
                    );
                }

                // Lấy giá sản phẩm.
                $price = $variant
                    ? (float) $variant->price
                    : (
                        (float) $product->sale_price > 0
                        ? (float) $product->sale_price
                        : (float) $product->base_price
                    );

                // ==========================================
                // MUA NGAY: KHÔNG THÊM VÀO CART_ITEMS
                // ==========================================
                if ($request->boolean('buy_now')) {
                    return [
                        'buy_now' => true,
                        'product_id' => (int) $product->product_id,
                        'variant_id' => $variant
                            ? (int) $variant->variant_id
                            : null,
                        'quantity' => $quantity,
                    ];
                }

                // ==========================================
                // THÊM VÀO GIỎ HÀNG: GIỮ NGUYÊN LOGIC CŨ
                // ==========================================
                $cart = $this->getUserCart();

                $itemQuery = CartItem::where(
                    'cart_id',
                    $cart->cart_id
                )->where(
                    'product_id',
                    $id
                );

                if ($variant) {
                    $itemQuery->where(
                        'variant_id',
                        $variant->variant_id
                    );
                } else {
                    $itemQuery->whereNull('variant_id');
                }

                $cartItem = $itemQuery
                    ->lockForUpdate()
                    ->first();

                $newQuantity = $quantity + (
                    $cartItem ? (int) $cartItem->quantity : 0
                );

                if ($newQuantity > $stock) {
                    throw new \Exception(
                        "Số lượng vượt quá tồn kho. Hiện chỉ còn {$stock} sản phẩm."
                    );
                }

                if ($cartItem) {
                    $cartItem->update([
                        'quantity' => $newQuantity,
                        'unit_price' => $price,
                    ]);
                } else {
                    CartItem::create([
                        'cart_id' => $cart->cart_id,
                        'product_id' => $id,
                        'variant_id' => $variant?->variant_id,
                        'quantity' => $quantity,
                        'unit_price' => $price,
                    ]);
                }

                return [
                    'buy_now' => false,
                    'cart_count' => (int) CartItem::where(
                        'cart_id',
                        $cart->cart_id
                    )->sum('quantity'),
                ];
            });

            // Lưu thông tin mua ngay vào session.
            if ($result['buy_now']) {
                session([
                    'buy_now' => [
                        'product_id' => $result['product_id'],
                        'variant_id' => $result['variant_id'],
                        'quantity' => $result['quantity'],
                    ],
                ]);

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Đang chuyển đến trang thanh toán.',
                        'redirect' => route('cart.checkout'),
                    ]);
                }

                return redirect()->route('cart.checkout');
            }

            // Phản hồi khi thêm vào giỏ hàng.
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Đã thêm sản phẩm vào giỏ hàng.',
                    'cart_count' => $result['cart_count'],
                    'redirect' => null,
                ]);
            }

            return redirect()
                ->route('cart.index')
                ->with('success', 'Đã thêm sản phẩm vào giỏ hàng.');
        } catch (\Throwable $e) {

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }


    /**
     * Cập nhật số lượng sản phẩm.
     */
    public function update(Request $request, $cartItemId)
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $cart = $this->getUserCart();

        $item = CartItem::where('cart_id', $cart->cart_id)
            ->where('cart_item_id', $cartItemId)
            ->with(['product', 'variant'])
            ->firstOrFail();

        // Lấy tồn kho theo biến thể hoặc sản phẩm.
        if ($item->variant_id) {
            $stock = $item->variant?->stock ?? 0;
        } else {
            $stock = $item->product?->stock ?? 0;
        }

        if ($validated['quantity'] > $stock) {
            return redirect()
                ->route('cart.index')
                ->with(
                    'error',
                    'Số lượng vượt quá tồn kho hiện tại.'
                );
        }

        // Cập nhật số lượng.
        $item->quantity = $validated['quantity'];
        $item->save();

        return redirect()
            ->route('cart.index')
            ->with(
                'success',
                'Đã cập nhật số lượng sản phẩm.'
            );
    }

    /**
     * Xóa sản phẩm khỏi giỏ hàng.
     */
    public function remove($cartItemId)
    {
        $cart = $this->getUserCart();

        CartItem::where('cart_item_id', $cartItemId)
            ->where('cart_id', $cart->cart_id)
            ->delete();

        return back()->with(
            'success',
            'Đã xóa sản phẩm khỏi giỏ hàng.'
        );
    }
}
