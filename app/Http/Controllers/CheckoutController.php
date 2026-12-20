<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Services\VoucherService;
use App\Models\Voucher;
use App\Services\VnPayService;
use App\Models\UserAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    private const SHIPPING_FEE = 30000;

    public function __construct(
        protected VoucherService $voucherService,
        protected VnPayService $vnPayService
    ) {}

    /**
     * Lấy giỏ hàng hiện tại.
     */
    private function getCartItems(bool $lock = false)
    {
        $cart = Cart::where('user_id', Auth::id())->first();

        if (!$cart) {
            return collect();
        }

        $query = DB::table('cart_items as ci')
            ->join('products as p', 'p.product_id', '=', 'ci.product_id')
            ->leftJoin(
                'product_variants as pv',
                'pv.variant_id',
                '=',
                'ci.variant_id'
            )
            ->leftJoin('product_images as pi', function ($join) {
                $join->on('pi.product_id', '=', 'p.product_id')
                    ->where('pi.is_primary', '=', 1);
            })
            ->where('ci.cart_id', $cart->cart_id)
            ->select([
                'ci.cart_item_id',
                'ci.cart_id',
                'ci.product_id',
                'ci.variant_id',
                'ci.quantity',

                'p.name as product_name',
                'p.base_price',
                'p.sale_price',
                'p.stock as product_stock',
                'p.status as product_status',

                'pv.variant_name',
                'pv.price as variant_price',
                'pv.stock as variant_stock',
                'pv.status as variant_status',

                // Ưu tiên ảnh biến thể, nếu không có thì lấy ảnh chính.
                DB::raw("
                    COALESCE(
                        NULLIF(pv.image, ''),
                        NULLIF(pi.image, '')
                    ) as product_image
                "),
            ]);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get()->map(function ($item) {
            $productPrice = (float) (
                $item->sale_price > 0
                ? $item->sale_price
                : $item->base_price
            );

            $variantPrice = (float) ($item->variant_price ?? 0);

            $item->unit_price = $item->variant_id && $variantPrice > 0
                ? $variantPrice
                : $productPrice;

            $item->line_total = $item->unit_price * (int) $item->quantity;

            return $item;
        });
    }

    /**
     * Lấy sản phẩm Mua ngay từ session.
     * Không đọc hoặc thay đổi cart_items.
     */
    private function getBuyNowItems(bool $lock = false)
    {
        $buyNow = session('buy_now');

        if (
            !is_array($buyNow)
            || empty($buyNow['product_id'])
            || empty($buyNow['quantity'])
        ) {
            return collect();
        }

        $query = DB::table('products as p')
            ->leftJoin('product_variants as pv', function ($join) use ($buyNow) {
                $join->on('pv.product_id', '=', 'p.product_id');

                if (!empty($buyNow['variant_id'])) {
                    $join->where('pv.variant_id', '=', $buyNow['variant_id']);
                }
            })
            ->leftJoin('product_images as pi', function ($join) {
                $join->on('pi.product_id', '=', 'p.product_id')
                    ->where('pi.is_primary', '=', 1);
            })
            ->where('p.product_id', $buyNow['product_id'])
            ->select([
                'p.product_id',
                'p.name as product_name',
                'p.base_price',
                'p.sale_price',
                'p.stock as product_stock',
                'p.status as product_status',
                'pv.variant_id',
                'pv.variant_name',
                'pv.price as variant_price',
                'pv.stock as variant_stock',
                'pv.status as variant_status',
                DB::raw("
                COALESCE(
                    NULLIF(pv.image, ''),
                    NULLIF(pi.image, '')
                ) as product_image
            "),
            ]);

        if (empty($buyNow['variant_id'])) {
            $query->whereNull('pv.variant_id');
        }

        if ($lock) {
            $query->lockForUpdate();
        }

        $item = $query->first();

        if (!$item) {
            return collect();
        }

        $item->quantity = (int) $buyNow['quantity'];

        $productPrice = (float) (
            $item->sale_price > 0
            ? $item->sale_price
            : $item->base_price
        );

        $variantPrice = (float) ($item->variant_price ?? 0);

        $item->unit_price = $item->variant_id && $variantPrice > 0
            ? $variantPrice
            : $productPrice;

        $item->line_total = $item->unit_price * $item->quantity;

        return collect([$item]);
    }

    /**
     * Lấy danh sách mã voucher từ request.
     *
     * Hỗ trợ voucher_codes (mới) và voucher_code (cũ).
     */
    private function getVoucherCodes(Request $request): array
    {
        $codes = $request->input('voucher_codes', []);

        if (!is_array($codes)) {
            $codes = [];
        }

        $oldCode = $request->input('voucher_code');

        if (!empty($oldCode)) {
            $codes[] = $oldCode;
        }

        return collect($codes)
            ->map(fn($code) => trim((string) $code))
            ->filter()
            ->unique(fn($code) => Str::upper($code))
            ->values()
            ->all();
    }

    /**
     * Lấy danh sách Voucher đang hoạt động và đủ điều kiện sử dụng.
     */
    public function availableVouchers()
    {
        $items = $this->getCartItems();

        if ($items->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Giỏ hàng của bạn đang trống.',
                'vouchers' => [],
            ], 422);
        }

        $subtotal = (int) $items->sum('line_total');

        $vouchers = Voucher::query()
            ->where('status', 'active')
            ->where(function ($query) {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>=', now());
            })
            ->orderBy('expires_at')
            ->get();

        $available = [];

        foreach ($vouchers as $voucher) {
            try {
                $result = $this->voucherService->validateVouchers(
                    [$voucher->code],
                    Auth::id(),
                    $subtotal,
                    self::SHIPPING_FEE
                );

                $isShipping = $this->voucherService
                    ->isShippingVoucher($voucher);

                $available[] = [
                    'voucher_id' => $voucher->voucher_id,
                    'code' => $voucher->code,
                    'name' => $voucher->name,
                    'discount_type' => $voucher->discount_type,
                    'category' => $isShipping ? 'shipping' : 'product',
                    'discount_value' => (float) $voucher->discount_value,
                    'max_discount' => $voucher->max_discount,
                    'min_order_amount' => (float) $voucher->min_order_amount,
                    'discount_amount' => $isShipping
                        ? $result['shipping_discount']
                        : $result['product_discount'],
                    'expires_at' => $voucher->expires_at,
                ];
            } catch (ValidationException $e) {
                // Không đưa Voucher không đủ điều kiện vào danh sách.
                continue;
            }
        }

        return response()->json([
            'success' => true,
            'subtotal' => $subtotal,
            'shipping_fee' => self::SHIPPING_FEE,
            'vouchers' => $available,
        ]);
    }

    /**
     * Trang thanh toán.
     *
     * Nhận Voucher đã áp dụng từ trang giỏ hàng.
     * Không tự động chọn Voucher mới.
     */
    public function index(Request $request)
    {
        // Ưu tiên sản phẩm Mua ngay nếu session tồn tại.
        $isBuyNow = session()->has('buy_now');

        $items = $isBuyNow
            ? $this->getBuyNowItems()
            : $this->getCartItems();

        if ($items->isEmpty()) {
            if ($isBuyNow) {
                session()->forget('buy_now');
            }

            return redirect()
                ->route('cart.index')
                ->with('error', 'Không tìm thấy sản phẩm cần thanh toán.');
        }

        $subtotal = (int) $items->sum('line_total');

        // Mua ngay không lấy voucher đã áp dụng cho giỏ hàng.
        $codes = $isBuyNow
            ? []
            : $this->getVoucherCodes($request);

        try {
            $voucherResult = $this->voucherService->validateVouchers(
                $codes,
                Auth::id(),
                $subtotal,
                self::SHIPPING_FEE
            );
        } catch (ValidationException $e) {
            return redirect()
                ->route('cart.index')
                ->with(
                    'error',
                    collect($e->errors())->flatten()->first()
                        ?? 'Voucher không còn hợp lệ. Vui lòng kiểm tra lại.'
                );
        }

        $cartItems = $items;

        $discount = (int) $voucherResult['product_discount'];
        $shipping = (int) $voucherResult['shipping_fee'];
        $shippingDiscount = (int) $voucherResult['shipping_discount'];
        $shippingAfterDiscount = (int) $voucherResult['shipping_after_discount'];
        $totalDiscount = (int) $voucherResult['total_discount'];
        $total = (int) $voucherResult['total'];

        $appliedVouchers = $voucherResult['vouchers'];
        $appliedVoucherCodes = $voucherResult['codes'];

        // Lấy tất cả địa chỉ của tài khoản đang đăng nhập.
        // Địa chỉ mặc định đứng đầu, nhưng khách vẫn được chọn địa chỉ khác.
        $addresses = UserAddress::query()
            ->where('user_id', Auth::id())
            ->orderByDesc('is_default')
            ->orderByDesc('address_id')
            ->get();

        $defaultAddress = $addresses->firstWhere('is_default', true)
            ?? $addresses->first();

        $user = Auth::user();

        return view('checkout', compact(
            'cartItems',
            'subtotal',
            'discount',
            'shipping',
            'shippingDiscount',
            'shippingAfterDiscount',
            'totalDiscount',
            'total',
            'appliedVouchers',
            'appliedVoucherCodes',
            'addresses',
            'defaultAddress',
            'user'
        ));
    }

    /**
     * Xem trước voucher.
     *
     * Hỗ trợ một voucher sản phẩm + một voucher freeship.
     */
    public function previewVoucher(Request $request)
    {
        $items = $this->getCartItems();

        if ($items->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Giỏ hàng của bạn đang trống.',
            ], 422);
        }

        $subtotal = (int) $items->sum('line_total');

        $codes = $this->getVoucherCodes($request);

        try {
            $result = $this->voucherService->validateVouchers(
                $codes,
                Auth::id(),
                $subtotal,
                self::SHIPPING_FEE
            );

            return response()->json([
                'success' => true,
                'codes' => $result['codes'],

                'vouchers' => $result['vouchers']->map(function ($voucher) {
                    return [
                        'voucher_id' => $voucher->voucher_id,
                        'code' => $voucher->code,
                        'name' => $voucher->name,
                        'discount_type' => $voucher->discount_type,
                    ];
                })->values(),

                'code' => $result['codes'][0] ?? null,
                'name' => $result['vouchers']->first()?->name,

                'subtotal' => $result['subtotal'],
                'product_discount' => $result['product_discount'],
                'shipping_fee' => $result['shipping_fee'],
                'shipping_discount' => $result['shipping_discount'],
                'shipping_after_discount' => $result['shipping_after_discount'],
                'discount' => $result['discount'],
                'total_discount' => $result['total_discount'],
                'total' => $result['total'],

                'message' => 'Áp dụng voucher thành công.',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first()
                    ?? 'Không thể áp dụng voucher.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * Tạo đơn hàng.
     */

    public function store(Request $request)
    {
        $request->validate([
            // Có thể chọn địa chỉ đã lưu hoặc nhập địa chỉ mới.
            'address_id' => ['nullable', 'integer'],

            'receiver_name' => ['required_without:address_id', 'nullable', 'string', 'max:120'],
            'receiver_phone' => ['required_without:address_id', 'nullable', 'string', 'max:20'],
            'province_city' => ['required_without:address_id', 'nullable', 'string', 'max:120'],
            'ward' => ['required_without:address_id', 'nullable', 'string', 'max:120'],
            'address_detail' => ['required_without:address_id', 'nullable', 'string', 'max:500'],

            'save_address' => ['nullable', 'boolean'],

            'payment_method' => ['required', 'in:COD,VNPAY'],

            'voucher_codes' => ['nullable', 'array', 'max:2'],
            'voucher_codes.*' => ['nullable', 'string', 'max:50'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
        ], [
            'address_id.integer' => 'Địa chỉ giao hàng không hợp lệ.',
            'receiver_name.required_without' => 'Vui lòng nhập tên người nhận.',
            'receiver_phone.required_without' => 'Vui lòng nhập số điện thoại người nhận.',
            'province_city.required_without' => 'Vui lòng chọn tỉnh/thành phố.',
            'ward.required_without' => 'Vui lòng chọn phường/xã.',
            'address_detail.required_without' => 'Vui lòng nhập địa chỉ chi tiết.',
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán.',
            'payment_method.in' => 'Phương thức thanh toán không hợp lệ.',
        ]);

        /*
     * Xác định chế độ thanh toán.
     */
        $isBuyNow = session()->has('buy_now');

        /*
     * Lấy voucher.
     * Mua ngay không sử dụng voucher đã áp dụng
     * cho giỏ hàng trước đó.
     */
        $codes = $isBuyNow
            ? []
            : $this->getVoucherCodes($request);

        if (count($codes) > 2) {
            throw ValidationException::withMessages([
                'voucher_codes' => 'Mỗi đơn hàng chỉ được áp dụng tối đa 2 voucher.',
            ]);
        }

        $payment = null;
        $order = null;

        /*
     * Tạo đơn hàng trong transaction.
     */
        DB::transaction(function () use (
            $request,
            $codes,
            $isBuyNow,
            &$payment,
            &$order
        ) {
            $cart = null;
            // Lấy địa chỉ khách đã chọn và xác minh quyền sở hữu.
            // Không cho phép sử dụng address_id của tài khoản khác.
            // Nếu khách chọn địa chỉ đã lưu thì xác minh quyền sở hữu.
            $selectedAddress = null;

            if ($request->filled('address_id')) {
                $selectedAddress = UserAddress::query()
                    ->where('address_id', $request->address_id)
                    ->where('user_id', Auth::id())
                    ->lockForUpdate()
                    ->first();

                if (!$selectedAddress) {
                    throw ValidationException::withMessages([
                        'address_id' => 'Địa chỉ giao hàng không tồn tại hoặc không thuộc tài khoản của bạn. Vui lòng chọn lại.',
                    ]);
                }
            }
            /*
         * 1. LẤY SẢN PHẨM
         */
            if ($isBuyNow) {
                // Chỉ lấy sản phẩm từ session Mua ngay.
                // Không truy cập cart_items.
                $cartItems = $this->getBuyNowItems(true);
            } else {
                // Thanh toán giỏ hàng bình thường.
                $cart = Cart::where('user_id', Auth::id())
                    ->lockForUpdate()
                    ->first();

                if (!$cart) {
                    throw ValidationException::withMessages([
                        'cart' => 'Giỏ hàng của bạn đang trống.',
                    ]);
                }

                $cartItems = DB::table('cart_items as ci')
                    ->join('products as p', 'p.product_id', '=', 'ci.product_id')
                    ->leftJoin(
                        'product_variants as pv',
                        'pv.variant_id',
                        '=',
                        'ci.variant_id'
                    )
                    ->leftJoin('product_images as pi', function ($join) {
                        $join->on('pi.product_id', '=', 'p.product_id')
                            ->where('pi.is_primary', '=', 1);
                    })
                    ->where('ci.cart_id', $cart->cart_id)
                    ->select([
                        'ci.cart_item_id',
                        'ci.product_id',
                        'ci.variant_id',
                        'ci.quantity',

                        'p.name as product_name',
                        'p.base_price',
                        'p.sale_price',
                        'p.stock as product_stock',
                        'p.status as product_status',

                        'pv.variant_name',
                        'pv.price as variant_price',
                        'pv.stock as variant_stock',
                        'pv.status as variant_status',

                        DB::raw("
                        COALESCE(
                            NULLIF(pv.image, ''),
                            NULLIF(pi.image, '')
                        ) as product_image
                    "),
                    ])
                    ->lockForUpdate()
                    ->get();
            }

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => $isBuyNow
                        ? 'Không tìm thấy sản phẩm cần mua.'
                        : 'Giỏ hàng của bạn đang trống.',
                ]);
            }

            /*
         * 2. KIỂM TRA SẢN PHẨM VÀ TỒN KHO
         */
            $subtotal = 0;
            $orderItemsData = [];

            foreach ($cartItems as $item) {
                if (
                    strtolower((string) $item->product_status) !== 'active'
                ) {
                    throw ValidationException::withMessages([
                        'cart' => "Sản phẩm {$item->product_name} hiện không kinh doanh.",
                    ]);
                }

                $quantity = (int) $item->quantity;

                if ($quantity < 1) {
                    throw ValidationException::withMessages([
                        'cart' => 'Số lượng sản phẩm không hợp lệ.',
                    ]);
                }

                if ($item->variant_id) {
                    if (
                        strtolower((string) $item->variant_status) !== 'active'
                    ) {
                        throw ValidationException::withMessages([
                            'cart' => "Phiên bản {$item->variant_name} hiện không kinh doanh.",
                        ]);
                    }

                    if ((int) $item->variant_stock < $quantity) {
                        throw ValidationException::withMessages([
                            'cart' => "Phiên bản {$item->variant_name} không đủ số lượng tồn kho.",
                        ]);
                    }
                } else {
                    if ((int) $item->product_stock < $quantity) {
                        throw ValidationException::withMessages([
                            'cart' => "Sản phẩm {$item->product_name} không đủ số lượng tồn kho.",
                        ]);
                    }
                }

                /*
             * Tính giá sản phẩm.
             */
                $productPrice = (float) (
                    $item->sale_price > 0
                    ? $item->sale_price
                    : $item->base_price
                );

                $variantPrice = (float) ($item->variant_price ?? 0);

                $unitPrice = $item->variant_id && $variantPrice > 0
                    ? $variantPrice
                    : $productPrice;

                $lineTotal = $unitPrice * $quantity;

                $subtotal += $lineTotal;

                $orderItemsData[] = [
                    'product_id' => $item->product_id,
                    'variant_id' => $item->variant_id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                ];
            }

            /*
         * 3. KIỂM TRA VÀ TÍNH VOUCHER
         */
            $voucherResult = $this->voucherService->validateVouchers(
                $codes,
                Auth::id(),
                $subtotal,
                self::SHIPPING_FEE
            );

            $totalDiscount = $voucherResult['total_discount'];
            $totalAmount = $voucherResult['total'];

            // Lấy thông tin người nhận từ địa chỉ đã lưu hoặc form nhập mới.
            if ($selectedAddress) {
                $receiverName = $selectedAddress->receiver_name;
                $receiverPhone = $selectedAddress->receiver_phone;
                $provinceCity = $selectedAddress->province_city;
                $ward = $selectedAddress->ward;
                $addressDetail = $selectedAddress->address_detail;
            } else {
                $receiverName = trim($request->receiver_name);
                $receiverPhone = trim($request->receiver_phone);
                $provinceCity = trim($request->province_city);
                $ward = trim($request->ward);
                $addressDetail = trim($request->address_detail);

                // Chỉ lưu vào sổ địa chỉ nếu khách tích chọn.
                if ($request->boolean('save_address')) {
                    $hasDefaultAddress = UserAddress::where('user_id', Auth::id())
                        ->where('is_default', true)
                        ->exists();

                    UserAddress::create([
                        'user_id' => Auth::id(),
                        'receiver_name' => $receiverName,
                        'receiver_phone' => $receiverPhone,
                        'province_city' => $provinceCity,
                        'ward' => $ward,
                        'address_detail' => $addressDetail,
                        'is_default' => !$hasDefaultAddress,
                    ]);
                }
            }

            $address = implode(', ', [
                $addressDetail,
                $ward,
                $provinceCity,
            ]);

            $firstVoucher = $voucherResult['vouchers']->first();

            /*
         * 4. TẠO ĐƠN HÀNG
         */
            $order = Order::create([
                'user_id' => Auth::id(),
                'order_code' => 'ET' . now()->format('YmdHis') . Str::upper(Str::random(4)),
                'name' => $receiverName,
                'phone' => $receiverPhone,
                'address' => $address,
                'subtotal' => $subtotal,
                'voucher_id' => $firstVoucher?->voucher_id,
                'voucher_code' => $firstVoucher?->code,
                'voucher_discount' => $totalDiscount,
                'total_amount' => $totalAmount,
                'payment_method' => $request->payment_method,
                'status' => 'pending',
            ]);

            /*
         * 5. LƯU CHI TIẾT ĐƠN HÀNG
         */
            foreach ($orderItemsData as $itemData) {
                OrderItem::create([
                    'order_id' => $order->order_id,
                    'product_id' => $itemData['product_id'],
                    'variant_id' => $itemData['variant_id'],
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                ]);
            }

            /*
         * 6. LƯU LỊCH SỬ SỬ DỤNG VOUCHER
         */
            if (!empty($codes)) {
                $this->voucherService->attachCodesToOrder(
                    $codes,
                    $order->order_id,
                    Auth::id(),
                    $subtotal,
                    $request->payment_method,
                    self::SHIPPING_FEE
                );
            }

            /*
         * 7. XỬ LÝ TỒN KHO
         *
         * COD: trừ tồn kho ngay.
         * VNPay: chờ IPN hợp lệ mới trừ tồn kho.
         */
            if ($request->payment_method === 'COD') {
                foreach ($orderItemsData as $itemData) {
                    $quantity = $itemData['quantity'];

                    if (!empty($itemData['variant_id'])) {
                        DB::table('product_variants')
                            ->where('variant_id', $itemData['variant_id'])
                            ->decrement('stock', $quantity);
                    } else {
                        DB::table('products')
                            ->where('product_id', $itemData['product_id'])
                            ->decrement('stock', $quantity);
                    }
                }
            }

            /*
         * 8. TẠO THANH TOÁN VNPAY
         */
            if ($request->payment_method === 'VNPAY') {
                $payment = Payment::create([
                    'order_id' => $order->order_id,
                    'payment_code' => 'ETPAY' . Str::upper(Str::random(10)),
                    'payment_method' => 'VNPAY',
                    'amount' => $totalAmount,
                    'status' => 'pending',
                ]);
            }

            /*
         * 9. XÓA GIỎ HÀNG
         *
         * Chỉ xóa khi thanh toán giỏ hàng bình thường.
         * Mua ngay tuyệt đối không xóa cart_items
         * và không xóa bản ghi carts.
         */
            if (!$isBuyNow && $cart) {
                DB::table('cart_items')
                    ->where('cart_id', $cart->cart_id)
                    ->delete();

                $cart->delete();
            }
        });

        /*
     * 10. ĐIỀU HƯỚNG SAU KHI TẠO ĐƠN THÀNH CÔNG
     */
        if ($request->payment_method === 'VNPAY') {
            $paymentUrl = $this->vnPayService->createPaymentUrl(
                $payment,
                $request,
                'Thanh toan don hang ' . $order->order_code
            );

            // Chỉ xóa session sau khi đã tạo được URL thanh toán.
            if ($isBuyNow) {
                session()->forget('buy_now');
            }

            return redirect()->away($paymentUrl);
        }

        // COD: xóa session Mua ngay sau khi tạo đơn thành công.
        if ($isBuyNow) {
            session()->forget('buy_now');
        }

        return redirect()
            ->route('checkout.success', $order->order_code)
            ->with('success', 'Đặt hàng thành công.');
    }

    /**
     * Trang đặt hàng thành công.
     */
    public function success(string $order_code)
    {
        $order = Order::with([
            'items.product',
            'items.variant',
        ])
            ->where('order_code', $order_code)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('checkout.success', compact('order'));
    }
}
