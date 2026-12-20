@extends('layouts.app')

@section('title', 'Giỏ hàng - ElectroTech')

@section('content')

    @php
        $cartShipping = 30000;
        $cartSubtotal = (int) ($subtotal ?? 0);
        $cartDiscount = (int) ($discount ?? 0);
        $cartTotal = $cartSubtotal - $cartDiscount + $cartShipping;
    @endphp

    <main class="et-cart-page">
        <div class="et-cart-container">

            {{-- Breadcrumb --}}
            <nav class="et-cart-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Trang chủ</a>
                <i class="bi bi-chevron-right"></i>
                <span>Giỏ hàng của bạn ({{ $cartCount ?? 0 }} món)</span>
            </nav>

            {{-- Page heading --}}
            <div class="et-cart-heading">
                <h1>
                    Giỏ Hàng Mua Sắm
                    (<span id="cart-item-count">{{ $cartCount ?? 0 }}</span> sản phẩm)
                </h1>

                @if (isset($cartItems) && $cartItems->isNotEmpty())
                    <span class="et-cart-product-count">
                        {{ $cartItems->count() }} loại sản phẩm
                    </span>
                @endif
            </div>

            {{-- Kiểm tra giỏ hàng --}}
            @if (!isset($cartItems) || $cartItems->isEmpty())

                <section class="et-cart-empty" id="cart-empty">

                    <div class="et-cart-empty-icon">
                        <i class="bi bi-cart3"></i>
                    </div>

                    <h2>Giỏ hàng đang trống</h2>

                    <p>
                        Bạn chưa có sản phẩm nào trong giỏ hàng.
                        Hãy khám phá các sản phẩm công nghệ tại ElectroTech.
                    </p>

                    <a href="{{ route('products.index') }}" class="et-cart-primary-btn">
                        Tiếp tục mua sắm
                        <i class="bi bi-arrow-right"></i>
                    </a>

                </section>
            @else
                <div class="et-cart-layout">

                    {{-- Left: Product list --}}
                    <section class="et-cart-left">
                        <div class="et-cart-products" id="cart-products">

                            @foreach ($cartItems as $item)
                                <article class="et-cart-product" data-cart-item-id="{{ $item->cart_item_id }}"
                                    data-price="{{ $item->unit_price }}" data-name="{{ $item->product_name }}">

                                    {{-- Product image --}}
                                    <a href="{{ url('/products/' . $item->product_id) }}" class="et-cart-product-image">

                                        <img src="{{ \App\Support\ProductImage::resolve($item->product_image ?? null) }}"
                                            alt="{{ $item->product_name }}" loading="lazy"
                                            onerror="this.onerror=null;this.src='{{ asset('images/no-image.svg') }}';">
                                    </a>

                                    {{-- Product information --}}
                                    <div class="et-cart-product-info">

                                        <a href="{{ url('/products/' . $item->product_id) }}" class="et-cart-product-name">
                                            {{ $item->product_name }}
                                        </a>

                                        @if (!empty($item->variant_name))
                                            <p>
                                                Phân loại:
                                                <strong>{{ $item->variant_name }}</strong>
                                            </p>
                                        @endif

                                    </div>

                                    {{-- Product price --}}
                                    <div class="et-cart-product-price">

                                        <strong class="et-line-total">
                                            {{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }}₫
                                        </strong>

                                        <span>
                                            {{ number_format($item->unit_price, 0, ',', '.') }}₫ / cái
                                        </span>

                                    </div>

                                    {{-- QUANTITY & REMOVE --}}
                                    <div class="et-cart-quantity">

                                        <form action="{{ route('cart.update', $item->cart_item_id) }}" method="POST"
                                            class="et-quantity-form">

                                            @csrf
                                            @method('PATCH')

                                            <div class="et-quantity-control">

                                                <button type="button" class="et-qty-btn"
                                                    onclick="
                                                        const input = this.parentElement.querySelector('.et-qty-input');
                                                        input.value = Math.max(1, Number(input.value) - 1);
                                                        this.form.requestSubmit();
                                                    ">
                                                    <i class="bi bi-dash"></i>
                                                </button>

                                                <input type="number" name="quantity" class="et-qty-input"
                                                    value="{{ $item->quantity }}" min="1" required>

                                                <button type="button" class="et-qty-btn"
                                                    onclick="
                                                        const input = this.parentElement.querySelector('.et-qty-input');
                                                        input.value = Number(input.value) + 1;
                                                        this.form.requestSubmit();
                                                    ">
                                                    <i class="bi bi-plus"></i>
                                                </button>

                                            </div>

                                        </form>

                                        <form action="{{ route('cart.remove', $item->cart_item_id) }}" method="POST"
                                            class="et-remove-form"
                                            onsubmit="return confirm('Bạn có chắc chắn muốn xóa sản phẩm này khỏi giỏ hàng?')">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="et-remove-btn">
                                                <i class="bi bi-trash3"></i>
                                                Xóa sản phẩm
                                            </button>

                                        </form>

                                    </div>

                                </article>
                            @endforeach

                        </div>

                        {{-- Bottom of product list --}}
                        <div class="et-cart-continue">

                            <a href="{{ route('products.index') }}">
                                <i class="bi bi-arrow-left"></i>
                                Tiếp tục chọn thêm sản phẩm khác
                            </a>

                            <span>
                                Miễn phí giao hàng cho đơn từ 5 triệu
                            </span>

                        </div>

                    </section>

                    {{-- Right: Coupon and order summary --}}
                    <aside class="et-cart-right" id="cart-sidebar">

                        {{-- Coupons --}}
                        <section class="et-cart-panel et-coupon-panel">

                            <h2 class="et-cart-panel-title">
                                <i class="bi bi-tag"></i>
                                Mã giảm giá &amp; Khuyến mãi
                            </h2>

                            <p style="font-size: 13px; color: #666; margin-bottom: 12px;">
                                Chọn tối đa một voucher giảm giá sản phẩm và một voucher miễn phí vận chuyển.
                            </p>

                            <div class="et-coupon-list">

                                @forelse (($vouchers ?? collect()) as $voucher)
                                    @php
                                        $voucherType = strtolower(trim($voucher->discount_type));
                                        $isShippingVoucher = in_array($voucherType, [
                                            'free_shipping',
                                            'freeship',
                                            'free_ship',
                                        ]);

                                        $isPercentageVoucher = in_array($voucherType, ['percentage', 'percent']);
                                    @endphp

                                    <label class="et-coupon-option" style="cursor: pointer;">

                                        <span style="display:flex; align-items:flex-start; gap:10px;">

                                            <input type="checkbox" class="et-voucher-checkbox" value="{{ $voucher->code }}"
                                                data-type="{{ $isShippingVoucher ? 'shipping' : 'product' }}"
                                                style="margin-top:4px; width:17px; height:17px;">

                                            <span>
                                                <strong>{{ $voucher->code }}</strong>

                                                <small style="display:block;">

                                                    {{ $voucher->name }}

                                                    <br>

                                                    @if ($isShippingVoucher)
                                                        <span style="color:#16a34a; font-weight:600;">
                                                            <i class="bi bi-truck"></i>
                                                            Miễn phí vận chuyển
                                                        </span>
                                                    @elseif ($isPercentageVoucher)
                                                        Giảm
                                                        {{ rtrim(rtrim(number_format($voucher->discount_value, 2, ',', '.'), '0'), ',') }}%

                                                        @if ($voucher->max_discount)
                                                            - Tối đa
                                                            {{ number_format($voucher->max_discount, 0, ',', '.') }}₫
                                                        @endif
                                                    @else
                                                        Giảm
                                                        {{ number_format($voucher->discount_value, 0, ',', '.') }}₫
                                                    @endif

                                                    @if ($voucher->min_order_amount > 0)
                                                        <br>
                                                        Cho đơn từ
                                                        {{ number_format($voucher->min_order_amount, 0, ',', '.') }}₫
                                                    @endif

                                                    <br>

                                                    Hạn sử dụng:
                                                    {{ \Carbon\Carbon::parse($voucher->expires_at)->format('d/m/Y H:i') }}

                                                </small>
                                            </span>

                                        </span>

                                    </label>

                                @empty

                                    <div class="et-coupon-option">
                                        <span>
                                            <strong>Chưa có Voucher</strong>
                                            <small>
                                                Hiện tại không có mã giảm giá khả dụng.
                                            </small>
                                        </span>
                                    </div>
                                @endforelse

                            </div>

                            <div id="voucher-message" style="font-size:13px; margin-top:12px;" aria-live="polite"></div>

                            <div style="margin-top:12px;">
                                <button type="button" id="apply-vouchers-btn" class="et-coupon-use-btn"
                                    style="border:0; cursor:pointer;">

                                    Áp dụng Voucher
                                </button>

                                <button type="button" id="remove-vouchers-btn" class="et-coupon-use-btn"
                                    style="border:0; cursor:pointer; background:#777; margin-left:5px;">

                                    Bỏ chọn
                                </button>
                            </div>

                            <p class="et-coupon-note">
                                Ưu đãi sẽ được áp dụng khi hệ thống xác nhận điều kiện đơn hàng.
                            </p>

                        </section>

                        {{-- Order summary --}}
                        <section class="et-cart-panel et-order-summary">

                            <h2 class="et-cart-panel-title">
                                TÓM TẮT ĐƠN HÀNG
                            </h2>

                            <div class="et-summary-row">
                                <span>Tổng số lượng sản phẩm:</span>
                                <strong>{{ $cartCount ?? 0 }}</strong>
                            </div>

                            <div class="et-summary-row">
                                <span>Tạm tính tiền hàng:</span>

                                <strong id="cart-subtotal">
                                    {{ number_format($cartSubtotal, 0, ',', '.') }}₫
                                </strong>
                            </div>

                            <div class="et-summary-row">
                                <span>Phí vận chuyển:</span>

                                <strong class="et-free-shipping" id="cart-shipping">
                                    {{ number_format($cartShipping, 0, ',', '.') }}₫
                                </strong>
                            </div>

                            <div class="et-summary-row et-discount-row">
                                <span>Giảm giá sản phẩm:</span>

                                <strong id="cart-product-discount">
                                    -0₫
                                </strong>
                            </div>

                            <div class="et-summary-row et-discount-row">
                                <span>Giảm phí vận chuyển:</span>

                                <strong id="cart-shipping-discount">
                                    -0₫
                                </strong>
                            </div>

                            <div class="et-summary-divider"></div>

                            <div class="et-summary-total">

                                <span>Tổng thanh toán:</span>

                                <strong id="cart-total">
                                    {{ number_format($cartTotal, 0, ',', '.') }}₫
                                </strong>

                            </div>

                            <a href="{{ route('cart.checkout') }}" class="et-cart-checkout-btn" id="checkout-button">

                                Tiến Hành Đặt Hàng
                                <i class="bi bi-arrow-right"></i>
                            </a>

                            <div class="et-cart-security">

                                <p>
                                    <i class="bi bi-shield-check"></i>
                                    Bảo mật thanh toán 100% chuẩn mã hóa SSL
                                </p>

                                <p>
                                    <i class="bi bi-truck"></i>
                                    Kiểm tra hàng trước khi thanh toán (COD)
                                </p>

                            </div>

                        </section>

                    </aside>

                </div>

            @endif

        </div>
    </main>

    @if (isset($cartItems) && $cartItems->isNotEmpty())
        <script>
            document.addEventListener('DOMContentLoaded', function() {

                const checkboxes = document.querySelectorAll('.et-voucher-checkbox');
                const applyButton = document.getElementById('apply-vouchers-btn');
                const removeButton = document.getElementById('remove-vouchers-btn');
                const message = document.getElementById('voucher-message');

                const shippingElement = document.getElementById('cart-shipping');
                const productDiscountElement = document.getElementById('cart-product-discount');
                const shippingDiscountElement = document.getElementById('cart-shipping-discount');
                const totalElement = document.getElementById('cart-total');
                const checkoutButton = document.getElementById('checkout-button');

                const previewUrl = @json(route('checkout.voucher.preview'));
                const checkoutUrl = @json(route('cart.checkout'));
                const csrfToken = @json(csrf_token());

                const subtotal = Number(@json($cartSubtotal));
                const defaultShipping = 30000;

                let appliedCodes = [];

                function formatMoney(value) {
                    return new Intl.NumberFormat('vi-VN').format(Number(value || 0)) + '₫';
                }

                function showMessage(text, success = false) {
                    message.textContent = text;
                    message.style.color = success ? '#16a34a' : '#dc2626';
                }

                function getSelectedCodes() {
                    return Array.from(checkboxes)
                        .filter(checkbox => checkbox.checked)
                        .map(checkbox => checkbox.value);
                }

                function updateCheckoutUrl() {
                    const url = new URL(checkoutUrl, window.location.origin);

                    appliedCodes.forEach(code => {
                        url.searchParams.append('voucher_codes[]', code);
                    });

                    checkoutButton.href = url.toString();
                }

                checkboxes.forEach(checkbox => {
                    checkbox.addEventListener('change', function() {

                        const selected = getSelectedCodes();

                        const productCount = selected.filter(code => {
                            const input = Array.from(checkboxes).find(item => item.value ===
                                code);
                            return input && input.dataset.type === 'product';
                        }).length;

                        const shippingCount = selected.filter(code => {
                            const input = Array.from(checkboxes).find(item => item.value ===
                                code);
                            return input && input.dataset.type === 'shipping';
                        }).length;

                        if (productCount > 1 || shippingCount > 1 || selected.length > 2) {
                            this.checked = false;

                            showMessage(
                                'Chỉ được chọn một voucher giảm giá sản phẩm.'
                            );
                        }
                    });
                });

                applyButton.addEventListener('click', async function() {

                    const codes = getSelectedCodes();

                    applyButton.disabled = true;
                    applyButton.textContent = 'Đang kiểm tra...';

                    try {
                        const response = await fetch(previewUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify({
                                voucher_codes: codes
                            })
                        });

                        const result = await response.json();

                        if (!response.ok || !result.success) {
                            throw new Error(
                                result.message || 'Không thể áp dụng voucher.'
                            );
                        }

                        appliedCodes = result.codes || [];

                        shippingElement.textContent =
                            result.shipping_after_discount === 0 ?
                            'Miễn phí' :
                            formatMoney(result.shipping_after_discount);

                        productDiscountElement.textContent =
                            '-' + formatMoney(result.product_discount);

                        shippingDiscountElement.textContent =
                            '-' + formatMoney(result.shipping_discount);

                        totalElement.textContent = formatMoney(result.total);

                        updateCheckoutUrl();

                        if (appliedCodes.length === 0) {
                            showMessage('Đã bỏ áp dụng voucher.', true);
                        } else {
                            showMessage(result.message, true);
                        }

                    } catch (error) {
                        showMessage(error.message);
                    } finally {
                        applyButton.disabled = false;
                        applyButton.textContent = 'Áp dụng Voucher';
                    }
                });

                removeButton.addEventListener('click', async function() {

                    checkboxes.forEach(checkbox => {
                        checkbox.checked = false;
                    });

                    appliedCodes = [];

                    applyButton.click();
                });

            });
        </script>
    @endif

@endsection
