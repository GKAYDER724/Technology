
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

        {{-- Thông báo lỗi tổng quát --}}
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

        <form id="checkout-order-form" method="POST" action="{{ route('checkout.store') }}" novalidate>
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

                            {{-- Họ tên --}}
                            <div class="checkout-field">
                                <label>
                                    Họ và tên người nhận
                                    <span class="checkout-required">*</span>
                                </label>

                                <input
                                    type="text"
                                    name="receiver_name"
                                    value="{{ old('receiver_name', $user['name'] ?? '') }}"
                                    maxlength="120"
                                    autocomplete="name"
                                    required
                                    class="@error('receiver_name') is-invalid @enderror"
                                >

                                <small class="checkout-error" data-error-for="receiver_name">
                                    @error('receiver_name')
                                        {{ $message }}
                                    @enderror
                                </small>
                            </div>

                            {{-- Số điện thoại --}}
                            <div class="checkout-field">
                                <label>
                                    Số điện thoại liên hệ
                                    <span class="checkout-required">*</span>
                                </label>

                                <input
                                    type="tel"
                                    name="receiver_phone"
                                    value="{{ old('receiver_phone', $user['phone'] ?? '') }}"
                                    maxlength="20"
                                    autocomplete="tel"
                                    required
                                    class="@error('receiver_phone') is-invalid @enderror"
                                >

                                <small class="checkout-error" data-error-for="receiver_phone">
                                    @error('receiver_phone')
                                        {{ $message }}
                                    @enderror
                                </small>
                            </div>

                            {{-- Email --}}
                            <div class="checkout-field full">
                                <label>Email tài khoản</label>

                                <input
                                    type="email"
                                    value="{{ $user['email'] ?? '' }}"
                                    autocomplete="email"
                                    readonly
                                >

                                <small class="text-muted">
                                    Email chỉ hiển thị từ tài khoản, chưa được lưu vào đơn hàng.
                                </small>
                            </div>

                            {{-- Tỉnh thành --}}
                            <div class="checkout-field third">
                                <label>
                                    Tỉnh / Thành phố
                                    <span class="checkout-required">*</span>
                                </label>

                                <select
                                    name="city"
                                    id="checkoutCity"
                                    data-old="{{ old('city') }}"
                                    required
                                    class="@error('city') is-invalid @enderror"
                                >
                                    <option value="">-- Chọn tỉnh / thành phố --</option>
                                </select>

                                <small class="checkout-error" data-error-for="city">
                                    @error('city')
                                        {{ $message }}
                                    @enderror
                                </small>
                            </div>

                            {{-- Phường xã --}}
                            <div class="checkout-field third">
                                <label>
                                    Phường / Xã
                                    <span class="checkout-required">*</span>
                                </label>

                                <select
                                    name="ward"
                                    id="checkoutWard"
                                    data-old="{{ old('ward') }}"
                                    required
                                    disabled
                                    class="@error('ward') is-invalid @enderror"
                                >
                                    <option value="">-- Chọn phường / xã --</option>
                                </select>

                                <small class="checkout-error" data-error-for="ward">
                                    @error('ward')
                                        {{ $message }}
                                    @enderror
                                </small>
                            </div>

                            {{-- Địa chỉ cụ thể --}}
                            <div class="checkout-field full">
                                <label>
                                    Địa chỉ số nhà, tên đường cụ thể
                                    <span class="checkout-required">*</span>
                                </label>

                                <input
                                    type="text"
                                    name="address"
                                    value="{{ old('address') }}"
                                    maxlength="500"
                                    placeholder="Nhập số nhà, tên đường..."
                                    autocomplete="street-address"
                                    required
                                    class="@error('address') is-invalid @enderror"
                                >

                                <small class="checkout-error" data-error-for="address">
                                    @error('address')
                                        {{ $message }}
                                    @enderror
                                </small>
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

                            {{-- COD --}}
                            <label
                                class="checkout-payment-option
                                {{ old('payment_method', 'cod') === 'cod' ? 'selected' : '' }}">

                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="cod"
                                    {{ old('payment_method', 'cod') === 'cod' ? 'checked' : '' }}
                                    required
                                >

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

                            {{-- VNPay --}}
                            <label
                                class="checkout-payment-option
                                {{ old('payment_method') === 'vnpay' ? 'selected' : '' }}">

                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="vnpay"
                                    {{ old('payment_method') === 'vnpay' ? 'checked' : '' }}
                                >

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

                            <small class="checkout-error" data-error-for="payment_method">
                                @error('payment_method')
                                    {{ $message }}
                                @enderror
                            </small>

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

                    <section class="checkout-card">

                        <div class="checkout-summary-title">
                            KIỂM TRA GIỎ HÀNG
                            ({{ count($cart['items'] ?? []) }} MẶT HÀNG)
                        </div>

                        <div>

                            @forelse($cartItems as $item)
                                <div class="checkout-product">

                                    @if (!empty($item->product_image))
                                        <img
                                            src="{{ asset('storage/' . ltrim($item->product_image, '/')) }}"
                                            alt="{{ $item->product_name }}"
                                            loading="lazy"
                                        >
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
                            <strong class="free">Miễn phí giao hàng</strong>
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

                        <button
                            type="submit"
                            id="checkout-submit-button"
                            class="checkout-submit"
                            {{ empty($cart['items']) ? 'disabled' : '' }}
                        >
                            <i class="bi bi-lock"></i>

                            <span id="checkout-submit-text">
                                {{ old('payment_method', 'cod') === 'vnpay'
                                    ? 'Thanh Toán Qua VNPay'
                                    : 'Xác Nhận Đặt Hàng COD' }}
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

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const form = document.getElementById('checkout-order-form');

            const citySelect = document.getElementById('checkoutCity');
            const wardSelect = document.getElementById('checkoutWard');

            const paymentInputs = document.querySelectorAll(
                'input[name="payment_method"]'
            );

            const submitText = document.getElementById(
                'checkout-submit-text'
            );

            const addressDataUrl = @json(asset('data/vietnam-addresses.json'));

            // ==========================================
            // 1. HÀM HIỂN THỊ VÀ XÓA LỖI
            // ==========================================

            function showError(fieldName, message) {
                const field = form.querySelector('[name="' + fieldName + '"]');
                const errorElement = form.querySelector(
                    '[data-error-for="' + fieldName + '"]'
                );

                if (errorElement) {
                    errorElement.textContent = message;
                }

                if (field) {
                    field.classList.add('is-invalid');
                }

                if (fieldName === 'payment_method') {
                    paymentInputs.forEach(input => {
                        input.closest('.checkout-payment-option')
                            ?.classList.add('payment-invalid');
                    });
                }
            }

            function clearError(fieldName) {
                const field = form.querySelector('[name="' + fieldName + '"]');
                const errorElement = form.querySelector(
                    '[data-error-for="' + fieldName + '"]'
                );

                if (errorElement) {
                    errorElement.textContent = '';
                }

                if (field) {
                    field.classList.remove('is-invalid');
                }

                if (fieldName === 'payment_method') {
                    paymentInputs.forEach(input => {
                        input.closest('.checkout-payment-option')
                            ?.classList.remove('payment-invalid');
                    });
                }
            }

            // ==========================================
            // 2. TẢI TỈNH THÀNH VÀ PHƯỜNG XÃ
            // ==========================================

            if (citySelect && wardSelect) {

                const oldCity = citySelect.dataset.old || '';
                const oldWard = wardSelect.dataset.old || '';

                fetch(addressDataUrl)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Không thể tải dữ liệu địa chỉ.');
                        }

                        return response.json();
                    })
                    .then(provinces => {

                        provinces.forEach(province => {
                            const option = document.createElement('option');
                            option.value = province.name;
                            option.textContent = province.name;
                            citySelect.appendChild(option);
                        });

                        if (oldCity) {
                            citySelect.value = oldCity;
                        }

                        function loadWards(selectedWard = '') {

                            wardSelect.innerHTML =
                                '<option value="">-- Chọn phường / xã --</option>';

                            const province = provinces.find(item =>
                                item.name === citySelect.value
                            );

                            if (!province || !Array.isArray(province.wards)) {
                                wardSelect.disabled = true;
                                return;
                            }

                            province.wards.forEach(ward => {
                                const option = document.createElement('option');
                                option.value = ward.name;
                                option.textContent = ward.name;
                                wardSelect.appendChild(option);
                            });

                            wardSelect.disabled = false;

                            if (selectedWard) {
                                wardSelect.value = selectedWard;
                            }
                        }

                        citySelect.addEventListener('change', function() {
                            loadWards();

                            clearError('city');
                            clearError('ward');
                        });

                        wardSelect.addEventListener('change', function() {
                            if (wardSelect.value) {
                                clearError('ward');
                            }
                        });

                        if (citySelect.value) {
                            loadWards(oldWard);
                        }

                    })
                    .catch(error => {
                        console.error('Lỗi tải dữ liệu địa chỉ:', error);
                        showError('city', 'Không thể tải dữ liệu tỉnh/thành phố. Vui lòng tải lại trang.');
                    });
            }

            // ==========================================
            // 3. KIỂM TRA CÁC TRƯỜNG NHẬP
            // ==========================================

            const requiredFields = [
                'receiver_name',
                'receiver_phone',
                'city',
                'ward',
                'address'
            ];

            requiredFields.forEach(fieldName => {

                const field = form.querySelector('[name="' + fieldName + '"]');

                if (!field) return;

                field.addEventListener('input', function() {
                    if (field.value.trim()) {
                        clearError(fieldName);
                    }
                });

                field.addEventListener('change', function() {
                    if (field.value.trim()) {
                        clearError(fieldName);
                    }
                });

            });

            // ==========================================
            // 4. KIỂM TRA PHƯƠNG THỨC THANH TOÁN
            // ==========================================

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

                if (selected && submitText) {
                    submitText.textContent = selected.value === 'vnpay'
                        ? 'Thanh Toán Qua VNPay'
                        : 'Xác Nhận Đặt Hàng COD';
                }
            }

            paymentInputs.forEach(function(input) {
                input.addEventListener('change', function() {
                    clearError('payment_method');
                    updatePaymentUI();
                });
            });

            updatePaymentUI();

            // ==========================================
            // 5. KIỂM TRA FORM KHI NHẤN ĐẶT HÀNG
            // ==========================================

            form.addEventListener('submit', function(event) {

                let firstInvalidField = null;

                function checkField(fieldName, message) {
                    const field = form.querySelector('[name="' + fieldName + '"]');

                    if (!field || !field.value.trim()) {
                        showError(fieldName, message);

                        if (!firstInvalidField && field) {
                            firstInvalidField = field;
                        }

                        return false;
                    }

                    clearError(fieldName);
                    return true;
                }

                checkField('receiver_name', 'Vui lòng nhập họ và tên người nhận.');

                checkField('receiver_phone', 'Vui lòng nhập số điện thoại liên hệ.');

                checkField('city', 'Vui lòng chọn tỉnh/thành phố.');

                checkField('ward', 'Vui lòng chọn phường/xã.');

                checkField('address', 'Vui lòng nhập địa chỉ số nhà, tên đường.');

                const selectedPayment = form.querySelector(
                    'input[name="payment_method"]:checked'
                );

                if (!selectedPayment) {
                    showError('payment_method', 'Vui lòng chọn phương thức thanh toán.');

                    if (!firstInvalidField) {
                        firstInvalidField = paymentInputs[0];
                    }
                } else {
                    clearError('payment_method');
                }

                if (firstInvalidField) {
                    event.preventDefault();

                    firstInvalidField.focus();

                    firstInvalidField.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                }

            });

        });
    </script>
@endpush
