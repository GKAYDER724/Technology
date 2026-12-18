@extends('layouts.app')

@section('title', 'Thanh Toán Đơn Hàng - ElectroTech')

@section('content')

    <div class="checkout-page">

        {{-- BREADCRUMB --}}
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

        {{-- THÔNG BÁO LỖI --}}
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

            {{-- MÃ VOUCHER ĐƯỢC XÁC NHẬN --}}
            <input type="hidden" name="voucher_code" id="checkout-voucher-code" value="">

            <div class="checkout-layout">

                {{-- ==========================================
                     CỘT TRÁI
                =========================================== --}}
                <div class="checkout-left">

                    {{-- 1. THÔNG TIN NGƯỜI NHẬN --}}
                    <section class="checkout-card">

                        <div class="checkout-card-title">
                            <span class="checkout-step">1</span>
                            Thông tin người nhận hàng
                        </div>

                        <div class="checkout-form-grid">

                            {{-- HỌ TÊN --}}
                            <div class="checkout-field">
                                <label>
                                    Họ và tên người nhận
                                    <span class="checkout-required">*</span>
                                </label>

                                <input type="text" name="receiver_name"
                                    value="{{ old('receiver_name', $user['name'] ?? '') }}" maxlength="120"
                                    autocomplete="name" required class="@error('receiver_name') is-invalid @enderror">

                                <small class="checkout-error" data-error-for="receiver_name">
                                    @error('receiver_name')
                                        {{ $message }}
                                    @enderror
                                </small>
                            </div>

                            {{-- SỐ ĐIỆN THOẠI --}}
                            <div class="checkout-field">
                                <label>
                                    Số điện thoại liên hệ
                                    <span class="checkout-required">*</span>
                                </label>

                                <input type="tel" name="receiver_phone"
                                    value="{{ old('receiver_phone', $user['phone'] ?? '') }}" maxlength="20"
                                    autocomplete="tel" required class="@error('receiver_phone') is-invalid @enderror">

                                <small class="checkout-error" data-error-for="receiver_phone">
                                    @error('receiver_phone')
                                        {{ $message }}
                                    @enderror
                                </small>
                            </div>

                            {{-- EMAIL --}}
                            <div class="checkout-field full">
                                <label>Email tài khoản</label>

                                <input type="email" value="{{ $user['email'] ?? '' }}" autocomplete="email" readonly>

                                <small class="text-muted">
                                    Email chỉ hiển thị từ tài khoản, chưa được lưu vào đơn hàng.
                                </small>
                            </div>

                            {{-- TỈNH THÀNH --}}
                            <div class="checkout-field third">
                                <label>
                                    Tỉnh / Thành phố
                                    <span class="checkout-required">*</span>
                                </label>

                                <select name="city" id="checkoutCity" data-old="{{ old('city') }}" required
                                    class="@error('city') is-invalid @enderror">

                                    <option value="">-- Chọn tỉnh / thành phố --</option>
                                </select>

                                <small class="checkout-error" data-error-for="city">
                                    @error('city')
                                        {{ $message }}
                                    @enderror
                                </small>
                            </div>

                            {{-- PHƯỜNG XÃ --}}
                            <div class="checkout-field third">
                                <label>
                                    Phường / Xã
                                    <span class="checkout-required">*</span>
                                </label>

                                <select name="ward" id="checkoutWard" data-old="{{ old('ward') }}" required disabled
                                    class="@error('ward') is-invalid @enderror">

                                    <option value="">-- Chọn phường / xã --</option>
                                </select>

                                <small class="checkout-error" data-error-for="ward">
                                    @error('ward')
                                        {{ $message }}
                                    @enderror
                                </small>
                            </div>

                            {{-- ĐỊA CHỈ --}}
                            <div class="checkout-field full">
                                <label>
                                    Địa chỉ số nhà, tên đường cụ thể
                                    <span class="checkout-required">*</span>
                                </label>

                                <input type="text" name="address" value="{{ old('address') }}" maxlength="500"
                                    placeholder="Nhập số nhà, tên đường..." autocomplete="street-address" required
                                    class="@error('address') is-invalid @enderror">

                                <small class="checkout-error" data-error-for="address">
                                    @error('address')
                                        {{ $message }}
                                    @enderror
                                </small>
                            </div>

                        </div>
                    </section>

                    {{-- 2. PHƯƠNG THỨC THANH TOÁN --}}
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

                            {{-- VNPAY --}}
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

                {{-- ==========================================
                     CỘT PHẢI
                =========================================== --}}
                <aside class="checkout-right">

                    <section class="checkout-card">

                        <div class="checkout-summary-title">
                            KIỂM TRA GIỎ HÀNG
                            ({{ count($cart['items'] ?? []) }} MẶT HÀNG)
                        </div>

                        {{-- DANH SÁCH SẢN PHẨM --}}
                        <div>
                            @forelse($cartItems as $item)
                                <div class="checkout-product">

                                    <img src="{{ \App\Support\ProductImage::resolve($item->product_image ?? null) }}"
                                        alt="{{ $item->product_name }}" loading="lazy"
                                        onerror="this.onerror=null;this.src='{{ asset('images/no-image.svg') }}';">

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

                        {{-- ======================================
                             ÁP DỤNG VOUCHER
                        ======================================= --}}
                        <div class="checkout-voucher-box mt-3 mb-3">

                            <label for="voucher-code-input" class="form-label fw-semibold">
                                <i class="bi bi-ticket-perforated"></i>
                                Mã giảm giá Voucher
                            </label>

                            <div class="d-flex gap-2">

                                <input type="text" id="voucher-code-input" class="form-control"
                                    placeholder="Nhập mã Voucher" maxlength="50" autocomplete="off"
                                    value="{{ old('voucher_code', request()->query('voucher', '')) }}">

                                <button type="button" id="apply-voucher-button" class="btn btn-primary text-nowrap">
                                    Áp dụng
                                </button>

                            </div>

                            <div id="voucher-message" class="small mt-2" role="status" aria-live="polite"></div>

                            <button type="button" id="remove-voucher-button"
                                class="btn btn-link btn-sm text-danger p-0 mt-1" hidden>

                                <i class="bi bi-x-circle"></i>
                                Hủy Voucher

                            </button>

                        </div>

                        {{-- TẠM TÍNH --}}
                        <div class="checkout-cost-row">
                            <span>Tạm tính tiền hàng:</span>

                            <strong>
                                {{ number_format($subtotal ?? 0, 0, ',', '.') }}₫
                            </strong>
                        </div>

                        {{-- PHÍ VẬN CHUYỂN --}}
                        <div class="checkout-cost-row">
                            <span>Phí vận chuyển:</span>

                            <strong class="free">
                                Miễn phí giao hàng
                            </strong>
                        </div>

                        {{-- GIẢM GIÁ --}}
                        <div class="checkout-cost-row">
                            <span>Giảm giá Voucher:</span>

                            <strong class="discount" id="checkout-discount">
                                -{{ number_format($discount ?? 0, 0, ',', '.') }}₫
                            </strong>
                        </div>

                        {{-- TỔNG THANH TOÁN --}}
                        <div class="checkout-total">

                            <div class="checkout-total-label">
                                Tổng thanh toán:
                            </div>

                            <div class="checkout-total-value" id="checkout-total"
                                data-subtotal="{{ (int) ($subtotal ?? 0) }}">

                                {{ number_format($total ?? 0, 0, ',', '.') }}₫

                            </div>

                        </div>

                        {{-- NÚT ĐẶT HÀNG --}}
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

                    {{-- HỖ TRỢ ĐẶT HÀNG --}}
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

            if (!form) {
                return;
            }

            const citySelect = document.getElementById('checkoutCity');
            const wardSelect = document.getElementById('checkoutWard');

            const paymentInputs = document.querySelectorAll(
                'input[name="payment_method"]'
            );

            const submitText = document.getElementById('checkout-submit-text');
            const submitButton = document.getElementById('checkout-submit-button');

            const addressDataUrl = @json(asset('data/vietnam-addresses.json'));

            // ==========================================
            // 1. HIỂN THỊ VÀ XÓA LỖI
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

                        if (!Array.isArray(provinces)) {
                            throw new Error('Dữ liệu địa chỉ không đúng định dạng.');
                        }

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

                        showError(
                            'city',
                            'Không thể tải dữ liệu tỉnh/thành phố. Vui lòng tải lại trang.'
                        );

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

                if (!field) {
                    return;
                }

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
            // 4. PHƯƠNG THỨC THANH TOÁN
            // ==========================================

            function updatePaymentUI() {

                paymentInputs.forEach(function(input) {

                    const label = input.closest('.checkout-payment-option');

                    if (label) {
                        label.classList.toggle('selected', input.checked);
                    }

                });

                const selected = form.querySelector(
                    'input[name="payment_method"]:checked'
                );

                if (selected && submitText) {

                    submitText.textContent = selected.value === 'vnpay' ?
                        'Thanh Toán Qua VNPay' :
                        'Xác Nhận Đặt Hàng COD';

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
            // 5. ÁP DỤNG VOUCHER BẰNG AJAX
            // ==========================================

            const voucherInput = document.getElementById('voucher-code-input');

            const voucherHidden = document.getElementById('checkout-voucher-code');

            const applyVoucherButton = document.getElementById('apply-voucher-button');

            const removeVoucherButton = document.getElementById('remove-voucher-button');

            const voucherMessage = document.getElementById('voucher-message');

            const discountElement = document.getElementById('checkout-discount');

            const totalElement = document.getElementById('checkout-total');

            const originalSubtotal = Number(totalElement?.dataset.subtotal || 0);

            let appliedVoucherCode = '';

            let voucherIsValid = false;

            let voucherRequesting = false;

            function formatCurrency(amount) {

                return new Intl.NumberFormat('vi-VN').format(amount) + '₫';

            }

            function showVoucherMessage(message, type = 'danger') {

                if (!voucherMessage) {
                    return;
                }

                voucherMessage.textContent = message;

                voucherMessage.className = 'small mt-2 text-' + type;

            }

            function resetVoucher(message = '') {

                appliedVoucherCode = '';

                voucherIsValid = false;

                if (voucherHidden) {
                    voucherHidden.value = '';
                }

                if (discountElement) {
                    discountElement.textContent = '-0₫';
                }

                if (totalElement) {
                    totalElement.textContent = formatCurrency(originalSubtotal);
                }

                if (removeVoucherButton) {
                    removeVoucherButton.hidden = true;
                }

                if (message) {

                    showVoucherMessage(message, 'secondary');

                } else if (voucherMessage) {

                    voucherMessage.textContent = '';

                }

            }

            async function applyVoucher() {

                if (voucherRequesting) {
                    return;
                }

                const code = voucherInput?.value.trim().toUpperCase();

                if (!code) {

                    resetVoucher();

                    showVoucherMessage('Vui lòng nhập mã Voucher.', 'danger');

                    voucherInput?.focus();

                    return;
                }

                const csrfInput = form.querySelector('input[name="_token"]');

                if (!csrfInput) {

                    showVoucherMessage(
                        'Không tìm thấy mã bảo mật CSRF. Vui lòng tải lại trang.',
                        'danger'
                    );

                    return;
                }

                voucherRequesting = true;

                applyVoucherButton.disabled = true;

                applyVoucherButton.textContent = 'Đang kiểm tra...';

                showVoucherMessage(
                    'Đang kiểm tra điều kiện Voucher...',
                    'secondary'
                );

                try {

                    const response = await fetch(
                        @json(route('checkout.voucher.preview')), {
                            method: 'POST',

                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfInput.value
                            },

                            body: JSON.stringify({
                                voucher_code: code
                            })
                        }
                    );

                    const result = await response.json();

                    if (!response.ok || !result.success) {

                        const errorMessage =
                            result.errors?.voucher_code?.[0] ||
                            result.message ||
                            'Voucher không hợp lệ hoặc không đủ điều kiện.';

                        resetVoucher();

                        showVoucherMessage(errorMessage, 'danger');

                        return;
                    }

                    const discount = Number(result.discount);

                    const total = Number(result.total);

                    if (
                        !Number.isFinite(discount) ||
                        !Number.isFinite(total) ||
                        discount < 0 ||
                        total < 0
                    ) {

                        resetVoucher();

                        showVoucherMessage(
                            'Dữ liệu Voucher trả về không hợp lệ.',
                            'danger'
                        );

                        return;
                    }

                    appliedVoucherCode = result.code;

                    voucherIsValid = true;

                    voucherHidden.value = result.code;

                    voucherInput.value = result.code;

                    discountElement.textContent =
                        '-' + formatCurrency(discount);

                    totalElement.textContent =
                        formatCurrency(total);

                    removeVoucherButton.hidden = false;

                    showVoucherMessage(
                        'Áp dụng thành công: ' + result.name,
                        'success'
                    );

                } catch (error) {

                    console.error('Lỗi áp dụng Voucher:', error);

                    resetVoucher();

                    showVoucherMessage(
                        'Không thể kiểm tra Voucher. Vui lòng thử lại.',
                        'danger'
                    );

                } finally {

                    voucherRequesting = false;

                    applyVoucherButton.disabled = false;

                    applyVoucherButton.textContent = 'Áp dụng';

                }

            }

            if (applyVoucherButton) {

                applyVoucherButton.addEventListener('click', applyVoucher);

            }

            if (voucherInput) {

                voucherInput.addEventListener('keydown', function(event) {

                    if (event.key === 'Enter') {

                        event.preventDefault();

                        applyVoucher();

                    }

                });

                voucherInput.addEventListener('input', function() {

                    const currentCode = voucherInput.value.trim().toUpperCase();

                    if (
                        voucherIsValid &&
                        currentCode !== appliedVoucherCode
                    ) {

                        resetVoucher(
                            'Mã Voucher đã thay đổi. Vui lòng áp dụng lại.'
                        );

                    }

                });

            }

            if (removeVoucherButton) {

                removeVoucherButton.addEventListener('click', function() {

                    voucherInput.value = '';

                    resetVoucher('Đã hủy Voucher.');

                });

            }

            // Nếu có mã cũ sau khi validate thất bại thì kiểm tra lại từ máy chủ.
            if (voucherInput?.value.trim()) {

                applyVoucher();

            }

            // ==========================================
            // 6. KIỂM TRA FORM KHI NHẤN ĐẶT HÀNG
            // ==========================================

            form.addEventListener('submit', function(event) {

                let firstInvalidField = null;

                function checkField(fieldName, message) {

                    const field = form.querySelector(
                        '[name="' + fieldName + '"]'
                    );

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

                checkField(
                    'receiver_name',
                    'Vui lòng nhập họ và tên người nhận.'
                );

                checkField(
                    'receiver_phone',
                    'Vui lòng nhập số điện thoại liên hệ.'
                );

                checkField(
                    'city',
                    'Vui lòng chọn tỉnh/thành phố.'
                );

                checkField(
                    'ward',
                    'Vui lòng chọn phường/xã.'
                );

                checkField(
                    'address',
                    'Vui lòng nhập địa chỉ số nhà, tên đường.'
                );

                const selectedPayment = form.querySelector(
                    'input[name="payment_method"]:checked'
                );

                if (!selectedPayment) {

                    showError(
                        'payment_method',
                        'Vui lòng chọn phương thức thanh toán.'
                    );

                    if (!firstInvalidField) {
                        firstInvalidField = paymentInputs[0];
                    }

                } else {

                    clearError('payment_method');

                }

                // Chưa kiểm tra xong Voucher thì không cho gửi form.
                if (voucherRequesting) {

                    event.preventDefault();

                    showVoucherMessage(
                        'Vui lòng đợi hệ thống kiểm tra Voucher.',
                        'warning'
                    );

                    return;

                }

                // Có nhập mã nhưng chưa được xác nhận thì không cho đặt hàng.
                const enteredVoucherCode = voucherInput?.value.trim() || '';

                if (
                    enteredVoucherCode &&
                    (
                        !voucherIsValid ||
                        enteredVoucherCode.toUpperCase() !== appliedVoucherCode
                    )
                ) {

                    event.preventDefault();

                    showVoucherMessage(
                        'Bạn cần áp dụng và xác nhận Voucher trước khi đặt hàng.',
                        'danger'
                    );

                    voucherInput?.focus();

                    return;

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
