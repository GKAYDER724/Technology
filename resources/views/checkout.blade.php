@extends('layouts.app')

@section('title', 'Thanh Toán Đơn Hàng - ElectroTech')

@section('content')

    <div class="checkout-page">

        {{-- Breadcrumb --}}
        <nav class="checkout-breadcrumb" aria-label="breadcrumb">
            <a href="{{ url('/') }}">Trang chủ</a>
            <span>›</span>
            <a href="{{ route('cart.index') }}">Giỏ hàng</a>
            <span>›</span>
            <strong style="color:#17243b">Thanh toán đơn hàng</strong>
        </nav>

        <div class="checkout-heading">
            <h2>Xác Nhận &amp; Thanh Toán Đơn Hàng</h2>

            <a class="checkout-back" href="{{ route('cart.index') }}">
                <i class="bi bi-arrow-left"></i> Quay lại giỏ hàng
            </a>
        </div>

        {{-- Thông báo lỗi --}}
        @if ($errors->any())
            <div class="alert alert-danger mb-3">
                <strong>Không thể đặt hàng!</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger mb-3">
                {{ session('error') }}
            </div>
        @endif

        @if (session('success'))
            <div class="alert alert-success mb-3">
                {{ session('success') }}
            </div>
        @endif

        <form id="checkout-order-form" method="POST" action="{{ route('checkout.store') }}">
            @csrf

            <div class="checkout-layout">

                {{-- CỘT TRÁI --}}
                <div class="checkout-left">

                    {{-- 1. Thông tin người nhận --}}
                    <section class="checkout-card">

                        <div class="checkout-card-title">
                            <span class="checkout-step">1</span>
                            Thông tin người nhận hàng
                        </div>

                        <div class="checkout-form-grid">

                            <div class="checkout-field">
                                <label>
                                    Họ và tên người nhận
                                    <span class="checkout-required">*</span>
                                </label>

                                <input type="text" name="receiver_name"
                                    value="{{ old('receiver_name', $user['name'] ?? '') }}" maxlength="120"
                                    autocomplete="name" required>
                            </div>

                            <div class="checkout-field">
                                <label>
                                    Số điện thoại liên hệ
                                    <span class="checkout-required">*</span>
                                </label>

                                <input type="tel" name="receiver_phone"
                                    value="{{ old('receiver_phone', $user['phone'] ?? '') }}" maxlength="20"
                                    autocomplete="tel" required>
                            </div>

                            <div class="checkout-field full">
                                <label>Email tài khoản</label>

                                <input type="email" value="{{ $user['email'] ?? '' }}" autocomplete="email" readonly>

                                <small class="text-muted">
                                    Email chỉ hiển thị từ tài khoản, chưa được lưu vào đơn hàng.
                                </small>
                            </div>

                            <div class="checkout-field third">
                                <label>
                                    Tỉnh / Thành phố
                                    <span class="checkout-required">*</span>
                                </label>

                                <select name="city" required>
                                    <option value="">-- Chọn tỉnh / thành phố --</option>

                                    @foreach (['TP. Hồ Chí Minh', 'Hà Nội', 'Đà Nẵng', 'Hải Phòng', 'Cần Thơ'] as $city)
                                        <option value="{{ $city }}" {{ old('city') == $city ? 'selected' : '' }}>
                                            {{ $city }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="checkout-field third">
                                <label>
                                    Quận / Huyện
                                    <span class="checkout-required">*</span>
                                </label>

                                <select name="district" required>
                                    <option value="">-- Chọn quận / huyện --</option>

                                    @foreach (['Quận 1', 'Quận 3', 'Quận 5', 'Quận Bình Thạnh', 'Quận Tân Bình'] as $district)
                                        <option value="{{ $district }}"
                                            {{ old('district') == $district ? 'selected' : '' }}>
                                            {{ $district }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="checkout-field third">
                                <label>
                                    Phường / Xã
                                    <span class="checkout-required">*</span>
                                </label>

                                <select name="ward" required>
                                    <option value="">-- Chọn phường / xã --</option>

                                    @foreach (['Phường Bến Nghé', 'Phường Bến Thành', 'Phường Đa Kao'] as $ward)
                                        <option value="{{ $ward }}" {{ old('ward') == $ward ? 'selected' : '' }}>
                                            {{ $ward }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="checkout-field full">
                                <label>
                                    Địa chỉ số nhà, tên đường cụ thể
                                    <span class="checkout-required">*</span>
                                </label>

                                <input type="text" name="address" value="{{ old('address') }}" maxlength="500"
                                    placeholder="Nhập số nhà, tên đường..." autocomplete="street-address" required>
                            </div>

                        </div>

                    </section>

                    {{-- 2. Phương thức thanh toán --}}
                    <section class="checkout-card">

                        <div class="checkout-card-title">
                            <span class="checkout-step">2</span>
                            Phương thức thanh toán
                        </div>

                        <div class="checkout-payment-list">

                            {{-- THANH TOÁN COD --}}
                            <label
                                class="checkout-payment-option
                                {{ old('payment_method', 'cod') === 'cod' ? 'selected' : '' }}">

                                <input type="radio" name="payment_method" value="cod"
                                    {{ old('payment_method', 'cod') === 'cod' ? 'checked' : '' }} required>

                                <span class="checkout-payment-icon" style="color:#f08b26">
                                    <i class="bi bi-truck"></i>
                                </span>

                                <div class="checkout-payment-content">

                                    <div class="checkout-payment-name">
                                        Thanh toán khi nhận hàng (COD)
                                    </div>

                                    <div class="checkout-payment-desc">
                                        Nhận hàng tại nhà, kiểm tra niêm phong máy
                                        trước khi thanh toán tiền mặt cho nhân viên giao hàng.
                                    </div>

                                </div>

                            </label>

                            {{-- THANH TOÁN VNPAY --}}
                            <label
                                class="checkout-payment-option
                                {{ old('payment_method') === 'vnpay' ? 'selected' : '' }}">

                                <input type="radio" name="payment_method" value="vnpay"
                                    {{ old('payment_method') === 'vnpay' ? 'checked' : '' }}>

                                <span class="checkout-payment-icon" style="color:#0066b3">
                                    <i class="bi bi-qr-code-scan"></i>
                                </span>

                                <div class="checkout-payment-content">

                                    <div class="checkout-payment-name">
                                        Thanh toán trực tuyến qua VNPay
                                    </div>

                                    <div class="checkout-payment-desc">
                                        Chuyển đến cổng thanh toán VNPay để thanh toán
                                        bằng ứng dụng ngân hàng hoặc phương thức được hỗ trợ.
                                    </div>

                                </div>

                            </label>

                            <div class="alert alert-info mt-3 mb-0">
                                <i class="bi bi-info-circle"></i>
                                Khi chọn VNPay, bạn sẽ được chuyển đến cổng thanh toán
                                để hoàn tất giao dịch. Hệ thống xác minh kết quả thanh toán
                                thông qua thông báo IPN từ VNPay.
                            </div>

                        </div>

                    </section>

                </div>

                {{-- CỘT PHẢI --}}
                <aside class="checkout-right">

                    {{-- Tóm tắt đơn hàng --}}
                    <section class="checkout-card">

                        <div class="checkout-summary-title">
                            KIỂM TRA GIỎ HÀNG
                            ({{ count($cart['items'] ?? []) }} MẶT HÀNG)
                        </div>

                        <div>

                            @forelse($cartItems as $item)
                                <div class="checkout-product">

                                    @if (!empty($item->product_image))
                                        <img src="{{ asset('storage/' . ltrim($item->product_image, '/')) }}"
                                            alt="{{ $item->product_name }}" loading="lazy">
                                    @else
                                        <div class="checkout-product-image-placeholder">
                                            <i class="bi bi-image"></i>
                                        </div>
                                    @endif

                                    <div class="checkout-product-info">

                                        <div class="checkout-product-name">
                                            {{ $item->product_name }}
                                        </div>

                                        <div class="checkout-product-meta">
                                            @if (!empty($item->variant_name))
                                                {{ $item->variant_name }} ·
                                            @endif

                                            SL: {{ $item->quantity }}
                                        </div>

                                        <div class="checkout-product-meta">
                                            Đơn giá:
                                            {{ number_format($item->unit_price, 0, ',', '.') }}₫
                                        </div>

                                    </div>

                                    <div class="checkout-product-price">
                                        {{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }}₫
                                    </div>

                                </div>

                            @empty

                                <div style="padding:12px 0;color:#8090a8">
                                    Giỏ hàng hiện chưa có sản phẩm.

                                    <a href="{{ route('cart.index') }}">
                                        Quay lại giỏ hàng
                                    </a>
                                </div>
                            @endforelse

                        </div>

                        <div class="checkout-cost-row">
                            <span>Tạm tính tiền hàng:</span>

                            <strong>
                                {{ number_format($subtotal ?? 0, 0, ',', '.') }}₫
                            </strong>
                        </div>

                        <div class="checkout-cost-row">
                            <span>Phí vận chuyển:</span>

                            <strong class="free">
                                Miễn phí giao hàng
                            </strong>
                        </div>

                        <div class="checkout-cost-row">
                            <span>Giảm giá:</span>

                            <strong class="discount">
                                -{{ number_format($discount ?? 0, 0, ',', '.') }}₫
                            </strong>
                        </div>

                        <div class="checkout-total">

                            <div class="checkout-total-label">
                                Tổng thanh toán:
                            </div>

                            <div class="checkout-total-value">
                                {{ number_format($total ?? 0, 0, ',', '.') }}₫
                            </div>

                        </div>

                        {{-- NÚT XÁC NHẬN --}}
                        <button type="submit" id="checkout-submit-button" class="checkout-submit"
                            {{ empty($cart['items']) ? 'disabled' : '' }}>

                            <i class="bi bi-lock"></i>

                            <span id="checkout-submit-text">
                                {{ old('payment_method', 'cod') === 'vnpay' ? 'Thanh Toán Qua VNPay' : 'Xác Nhận Đặt Hàng COD' }}
                            </span>

                        </button>

                        <div class="checkout-terms">
                            Bằng việc bấm xác nhận, bạn đồng ý với
                            <a href="#">Điều khoản mua sắm</a> và
                            <a href="#">Chính sách đổi trả hàng</a>
                            của ElectroTech.
                        </div>

                    </section>

                    {{-- Hỗ trợ đặt hàng --}}
                    <section class="checkout-support">

                        <div class="checkout-support-icon">
                            <i class="bi bi-info-circle"></i>
                        </div>

                        <div>

                            <div class="checkout-support-title">
                                Hỗ trợ đặt hàng trực tuyến
                            </div>

                            <p>
                                Nếu bạn cần hỗ trợ đặt hàng hoặc tư vấn sản phẩm,
                                vui lòng liên hệ tổng đài
                                <strong>1800.6868</strong> (miễn cước).
                            </p>

                        </div>

                    </section>

                </aside>

            </div>

        </form>

    </div>

@endsection

{{-- Cập nhật giao diện theo phương thức thanh toán --}}
@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const paymentInputs = document.querySelectorAll(
                'input[name="payment_method"]'
            );

            const submitText = document.getElementById(
                'checkout-submit-text'
            );

            function updatePaymentUI() {

                paymentInputs.forEach(function(input) {

                    const label = input.closest('.checkout-payment-option');

                    if (label) {
                        label.classList.toggle('selected', input.checked);
                    }

                });

                const selected = document.querySelector(
                    'input[name="payment_method"]:checked'
                );

                if (!selected || !submitText) {
                    return;
                }

                if (selected.value === 'vnpay') {
                    submitText.textContent = 'Thanh Toán Qua VNPay';
                } else {
                    submitText.textContent = 'Xác Nhận Đặt Hàng COD';
                }

            }

            paymentInputs.forEach(function(input) {
                input.addEventListener('change', updatePaymentUI);
            });

            updatePaymentUI();

        });
    </script>
@endpush
