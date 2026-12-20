@extends('layouts.app')

@section('title', 'Thanh Toán Đơn Hàng - ElectroTech')

@section('content')

    @php
        $hasAddresses = isset($addresses) && $addresses->isNotEmpty();
        $selectedAddressId = old('address_id', $defaultAddress?->address_id);
        $selectedAddressId = old('address_id', $defaultAddress?->address_id);
        $checkoutShipping = (int) ($shipping ?? 30000);
        $checkoutProductDiscount = (int) ($discount ?? 0);
        $checkoutShippingDiscount = (int) ($shippingDiscount ?? 0);
        $checkoutShippingAfterDiscount =
            (int) ($shippingAfterDiscount ?? max(0, $checkoutShipping - $checkoutShippingDiscount));
        $checkoutTotalDiscount = (int) ($totalDiscount ?? $checkoutProductDiscount + $checkoutShippingDiscount);
        $checkoutTotal = (int) ($total ?? ($subtotal ?? 0) - $checkoutProductDiscount + $checkoutShippingAfterDiscount);

        $appliedVoucherCodes = $appliedVoucherCodes ?? [];
        $appliedVouchers = $appliedVouchers ?? [];
    @endphp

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

            {{-- CHỈ GIỮ LẠI VOUCHER ĐÃ ÁP DỤNG TỪ GIỎ HÀNG --}}
            @foreach ($appliedVoucherCodes as $code)
                <input type="hidden" name="voucher_codes[]" value="{{ $code }}">
            @endforeach

            <div class="checkout-layout">

                {{-- ==========================================
                     CỘT TRÁI
                =========================================== --}}
                <div class="checkout-left">

                    {{-- 1. ĐỊA CHỈ GIAO HÀNG --}}

                    <section class="checkout-card">

                        <div class="checkout-card-title">
                            <span class="checkout-step">1</span>
                            Chọn địa chỉ giao hàng
                        </div>
                        {{-- LỰA CHỌN THÊM ĐỊA CHỈ MỚI --}}
                        <label
                            class="checkout-address-option d-flex align-items-start gap-3 p-3 mb-3 rounded border
    {{ empty($selectedAddressId) ? 'border-primary bg-light' : '' }}">

                            <input type="radio" name="address_id" value="" class="form-check-input mt-1"
                                {{ empty($selectedAddressId) ? 'checked' : '' }}>

                            <div class="flex-grow-1">
                                <strong class="text-primary">
                                    <i class="bi bi-plus-circle"></i>
                                    Thêm địa chỉ giao hàng mới
                                </strong>

                                <div class="small text-muted mt-1">
                                    Nhập thông tin người nhận và địa chỉ giao hàng khác.
                                </div>
                            </div>
                        </label>

                        {{-- FORM NHẬP ĐỊA CHỈ MỚI --}}
                        <div id="checkout-new-address"
                            class="{{ $hasAddresses && !empty($selectedAddressId) ? 'd-none' : '' }}">

                            <div class="fw-semibold mb-3">
                                <i class="bi bi-geo-alt text-primary"></i>
                                Thông tin địa chỉ giao hàng mới
                            </div>

                            <div class="row g-3">

                                <div class="col-md-6">
                                    <label class="form-label">
                                        Họ và tên người nhận <span class="text-danger">*</span>
                                    </label>

                                    <input type="text" name="receiver_name"
                                        class="form-control @error('receiver_name') is-invalid @enderror"
                                        value="{{ old('receiver_name') }}" maxlength="120"
                                        placeholder="Nhập họ và tên người nhận">

                                    @error('receiver_name')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">
                                        Số điện thoại <span class="text-danger">*</span>
                                    </label>

                                    <input type="text" name="receiver_phone"
                                        class="form-control @error('receiver_phone') is-invalid @enderror"
                                        value="{{ old('receiver_phone') }}" maxlength="20"
                                        placeholder="Nhập số điện thoại">

                                    @error('receiver_phone')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">
                                        Tỉnh/Thành phố <span class="text-danger">*</span>
                                    </label>

                                    <select name="province_city" id="checkout-province"
                                        class="form-select @error('province_city') is-invalid @enderror">
                                        <option value="">-- Chọn tỉnh/thành phố --</option>
                                    </select>

                                    @error('province_city')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">
                                        Phường/Xã <span class="text-danger">*</span>
                                    </label>

                                    <select name="ward" id="checkout-ward"
                                        class="form-select @error('ward') is-invalid @enderror" disabled>
                                        <option value="">-- Chọn phường/xã --</option>
                                    </select>

                                    @error('ward')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                                <div class="col-12">
                                    <label class="form-label">
                                        Địa chỉ chi tiết <span class="text-danger">*</span>
                                    </label>

                                    <textarea name="address_detail" class="form-control @error('address_detail') is-invalid @enderror" rows="2"
                                        maxlength="500" placeholder="Số nhà, tên đường, khu vực...">{{ old('address_detail') }}</textarea>

                                    @error('address_detail')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                                <div class="col-12">
                                    <label class="d-flex align-items-center gap-2">
                                        <input type="checkbox" name="save_address" value="1"
                                            class="form-check-input mt-0" {{ old('save_address') ? 'checked' : '' }}>

                                        <span>
                                            Lưu địa chỉ này vào sổ địa chỉ tài khoản để sử dụng lần sau.
                                        </span>
                                    </label>
                                </div>

                            </div>
                        </div>

                        {{-- THÔNG BÁO LỖI ĐỊA CHỈ --}}
                        <small class="checkout-error d-block mb-2" data-error-for="address_id">
                            @error('address_id')
                                {{ $message }}
                            @enderror
                        </small>

                        {{-- DANH SÁCH ĐỊA CHỈ ĐÃ LƯU --}}
                        @if ($hasAddresses)

                            @php
                                // Ưu tiên đưa địa chỉ mặc định lên đầu danh sách
                                $orderedAddresses = $addresses->sortByDesc('is_default')->values();
                            @endphp

                            <div class="checkout-address-list mt-4">

                                <div class="fw-semibold mb-3">
                                    <i class="bi bi-bookmark-check text-primary"></i>
                                    Địa chỉ đã lưu
                                </div>

                                @foreach ($orderedAddresses as $index => $address)
                                    <label
                                        class="checkout-address-option d-flex align-items-start gap-3 p-3 mb-3 rounded border
                    {{ (string) $selectedAddressId === (string) $address->address_id ? 'border-primary bg-light' : '' }}
                    {{ $index >= 2 && (string) $selectedAddressId !== (string) $address->address_id ? 'd-none checkout-extra-address' : '' }}">

                                        <input type="radio" name="address_id" value="{{ $address->address_id }}"
                                            class="form-check-input mt-1"
                                            {{ (string) $selectedAddressId === (string) $address->address_id ? 'checked' : '' }}>

                                        <div class="flex-grow-1">

                                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">

                                                <strong>{{ $address->receiver_name }}</strong>

                                                <span class="text-muted">|</span>

                                                <span>{{ $address->receiver_phone }}</span>

                                                @if ($address->is_default)
                                                    <span class="badge bg-primary">Mặc định</span>
                                                @endif

                                            </div>

                                            <div class="text-muted">
                                                {{ $address->address_detail }},
                                                {{ $address->ward }},
                                                {{ $address->province_city }}
                                            </div>

                                        </div>

                                    </label>
                                @endforeach

                                {{-- NÚT XEM THÊM / THU GỌN --}}
                                @if ($orderedAddresses->count() > 2)
                                    <button type="button" id="checkout-toggle-addresses"
                                        class="btn btn-link text-decoration-none p-0 mb-3">

                                        <i class="bi bi-chevron-down me-1"></i>
                                        Xem thêm địa chỉ

                                    </button>
                                @endif

                            </div>
                        @else
                            <div class="alert alert-info mt-3 mb-0">
                                <i class="bi bi-info-circle"></i>
                                Bạn chưa có địa chỉ giao hàng đã lưu.
                                Vui lòng nhập thông tin địa chỉ bên trên.
                            </div>

                        @endif

                        <div class="small text-muted mt-3">
                            <i class="bi bi-info-circle"></i>
                            Bạn có thể nhập địa chỉ mới hoặc chọn một địa chỉ đã lưu bên dưới.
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

                                <input type="radio" name="payment_method" value="COD"
                                    {{ old('payment_method', 'COD') === 'COD' ? 'checked' : '' }} required>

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

                                <input type="radio" name="payment_method" value="VNPAY"
                                    {{ old('payment_method') === 'VNPAY' ? 'checked' : '' }} required>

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
                            ({{ $cartItems->count() }} MẶT HÀNG)
                        </div>

                        {{-- DANH SÁCH SẢN PHẨM --}}
                        <div>
                            @forelse($cartItems as $item)
                                <div class="checkout-product">

                                    <img src="{{ \App\Support\ProductImage::resolve($item->product_image ?? null) }}"
                                        alt="{{ $item->product_name }}" loading="lazy"
                                        onerror="this.onerror=null;this.src='{{ asset('images/no-image.png') }}';">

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
                                        {{ number_format($item->line_total ?? $item->unit_price * $item->quantity, 0, ',', '.') }}₫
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
                             VOUCHER ĐÃ ÁP DỤNG TỪ GIỎ HÀNG
                        ======================================= --}}
                        <div class="checkout-voucher-box mt-3 mb-3">

                            <div class="fw-semibold mb-2">
                                <i class="bi bi-ticket-perforated text-success"></i>
                                Voucher đã áp dụng
                            </div>

                            @if (count($appliedVoucherCodes) > 0)

                                <div class="checkout-applied-vouchers">

                                    @foreach ($appliedVoucherCodes as $index => $code)
                                        @php
                                            $voucherInfo = collect($appliedVouchers)->first(function ($voucher) use (
                                                $code,
                                            ) {
                                                return strtoupper((string) data_get($voucher, 'code')) ===
                                                    strtoupper((string) $code);
                                            });

                                            $voucherName =
                                                data_get($voucherInfo, 'name') ??
                                                (data_get($voucherInfo, 'voucher_name') ?? 'Voucher giảm giá');
                                        @endphp

                                        <div
                                            class="d-flex align-items-center justify-content-between gap-2 mb-2 p-2 rounded border">

                                            <div>
                                                <div class="fw-semibold text-success">
                                                    <i class="bi bi-check-circle-fill"></i>
                                                    {{ $voucherName }}
                                                </div>

                                                <div class="small text-muted">
                                                    Mã: {{ $code }}
                                                </div>
                                            </div>

                                            <span class="badge bg-success">
                                                Đã áp dụng
                                            </span>

                                        </div>
                                    @endforeach

                                </div>

                                <div class="small text-success mt-2">
                                    <i class="bi bi-shield-check"></i>
                                    Voucher đã được xác nhận tại giỏ hàng.
                                </div>
                            @else
                                <div class="small text-muted">
                                    Bạn chưa áp dụng Voucher nào trong giỏ hàng.
                                </div>

                                <a href="{{ route('cart.index') }}" class="btn btn-outline-primary btn-sm mt-2">
                                    <i class="bi bi-arrow-left"></i>
                                    Quay lại giỏ hàng để chọn Voucher
                                </a>

                            @endif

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

                            <strong id="checkout-shipping-fee">
                                {{ number_format($checkoutShipping, 0, ',', '.') }}₫
                            </strong>
                        </div>

                        {{-- GIẢM GIÁ SẢN PHẨM --}}
                        <div class="checkout-cost-row">
                            <span>Giảm giá sản phẩm:</span>

                            <strong class="discount" id="checkout-discount">
                                -{{ number_format($checkoutProductDiscount, 0, ',', '.') }}₫
                            </strong>
                        </div>

                        {{-- GIẢM PHÍ VẬN CHUYỂN --}}
                        <div class="checkout-cost-row">
                            <span>Giảm phí vận chuyển:</span>

                            <strong class="discount" id="checkout-shipping-discount">
                                -{{ number_format($checkoutShippingDiscount, 0, ',', '.') }}₫
                            </strong>
                        </div>

                        {{-- TỔNG THANH TOÁN --}}
                        <div class="checkout-total">

                            <div class="checkout-total-label">
                                Tổng thanh toán:
                            </div>

                            <div class="checkout-total-value" id="checkout-total"
                                data-subtotal="{{ (int) ($subtotal ?? 0) }}" data-shipping="{{ $checkoutShipping }}">
                                {{ number_format($checkoutTotal, 0, ',', '.') }}₫
                            </div>

                        </div>

                        {{-- NÚT ĐẶT HÀNG --}}
                        <button type="submit" id="checkout-submit-button" class="checkout-submit"
                            {{ $cartItems->isEmpty() ? 'disabled' : '' }}>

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

            if (!form) return;

            // ==========================================
            // 1. KHAI BÁO CÁC PHẦN TỬ
            // ==========================================

            const paymentInputs = form.querySelectorAll(
                'input[name="payment_method"]'
            );

            const addressInputs = form.querySelectorAll(
                'input[name="address_id"]'
            );

            const submitText = document.getElementById(
                'checkout-submit-text'
            );

            const newAddressPanel = document.getElementById(
                'checkout-new-address'
            );

            const provinceSelect = document.getElementById(
                'checkout-province'
            );

            const wardSelect = document.getElementById(
                'checkout-ward'
            );

            const newAddressFields = [
                'receiver_name',
                'receiver_phone',
                'province_city',
                'ward',
                'address_detail'
            ];

            // ==========================================
            // 2. HIỂN THỊ VÀ XÓA LỖI
            // ==========================================

            function showError(fieldName, message) {

                const field = form.querySelector(
                    '[name="' + fieldName + '"]'
                );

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

                const field = form.querySelector(
                    '[name="' + fieldName + '"]'
                );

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

            function clearAllNewAddressErrors() {
                newAddressFields.forEach(fieldName => {
                    clearError(fieldName);
                });
            }

            function showFieldError(fieldName, message) {

                const field = form.querySelector(
                    '[name="' + fieldName + '"]'
                );

                if (!field) return;

                field.classList.add('is-invalid');

                let errorElement = field.parentElement.querySelector(
                    '.checkout-client-error'
                );

                if (!errorElement) {
                    errorElement = document.createElement('small');
                    errorElement.className =
                        'checkout-client-error text-danger d-block mt-1';

                    field.insertAdjacentElement(
                        'afterend',
                        errorElement
                    );
                }

                errorElement.textContent = message;
            }

            function clearFieldError(fieldName) {

                const field = form.querySelector(
                    '[name="' + fieldName + '"]'
                );

                if (!field) return;

                field.classList.remove('is-invalid');

                const errorElement = field.parentElement.querySelector(
                    '.checkout-client-error'
                );

                if (errorElement) {
                    errorElement.remove();
                }
            }

            // ==========================================
            // 3. CHỌN ĐỊA CHỈ GIAO HÀNG
            // ==========================================

            function updateAddressUI() {

                const selectedAddress = form.querySelector(
                    'input[name="address_id"]:checked'
                );

                // Không chọn địa chỉ đã lưu hoặc radio có value rỗng
                // nghĩa là khách muốn nhập địa chỉ mới.
                const isNewAddress = !selectedAddress || selectedAddress.value === '';

                if (newAddressPanel) {
                    newAddressPanel.classList.toggle(
                        'd-none',
                        !isNewAddress
                    );
                }

                document.querySelectorAll(
                    '.checkout-address-option'
                ).forEach(option => {

                    const radio = option.querySelector(
                        'input[name="address_id"]'
                    );

                    const isChecked = !!radio?.checked;

                    option.classList.toggle(
                        'border-primary',
                        isChecked
                    );

                    option.classList.toggle(
                        'bg-light',
                        isChecked
                    );
                });

                // Khi chuyển sang địa chỉ đã lưu thì xóa lỗi form mới.
                if (!isNewAddress) {
                    clearAllNewAddressErrors();
                }

                return isNewAddress;
            }

            addressInputs.forEach(input => {

                input.addEventListener('change', function() {

                    clearError('address_id');

                    updateAddressUI();

                });

            });

            updateAddressUI();

            // ==========================================
            // 4. TẢI TỈNH/THÀNH PHỐ VÀ PHƯỜNG/XÃ
            // ==========================================

            if (provinceSelect && wardSelect) {

                const oldProvince = @json(old('province_city'));
                const oldWard = @json(old('ward'));

                fetch(@json(asset('data/vietnam-addresses.json')))
                    .then(response => {

                        if (!response.ok) {
                            throw new Error(
                                'Không thể tải dữ liệu địa chỉ.'
                            );
                        }

                        return response.json();

                    })
                    .then(provinces => {

                        if (!Array.isArray(provinces)) {
                            throw new Error(
                                'Dữ liệu tỉnh/thành phố không hợp lệ.'
                            );
                        }

                        // Nạp tỉnh/thành phố
                        provinceSelect.innerHTML =
                            '<option value="">-- Chọn tỉnh/thành phố --</option>';

                        provinces.forEach(province => {

                            const option = document.createElement('option');

                            option.value = province.name;
                            option.textContent = province.name;

                            provinceSelect.appendChild(option);

                        });

                        // Nạp phường/xã theo tỉnh đã chọn
                        function loadWards() {

                            const selectedProvince = provinces.find(
                                province =>
                                province.name === provinceSelect.value
                            );

                            wardSelect.innerHTML =
                                '<option value="">-- Chọn phường/xã --</option>';

                            wardSelect.disabled = true;

                            if (!selectedProvince) {
                                return;
                            }

                            // Dữ liệu API địa chỉ có thể sử dụng wards
                            // hoặc communes tùy phiên bản JSON.
                            const wards =
                                selectedProvince.wards ||
                                selectedProvince.communes || [];

                            if (!Array.isArray(wards)) {
                                return;
                            }

                            wards.forEach(ward => {

                                const option = document.createElement('option');

                                // Hỗ trợ cả dữ liệu object và chuỗi.
                                const wardName =
                                    typeof ward === 'string' ?
                                    ward :
                                    ward.name;

                                if (!wardName) return;

                                option.value = wardName;
                                option.textContent = wardName;

                                wardSelect.appendChild(option);

                            });

                            wardSelect.disabled = false;

                            if (oldWard) {
                                wardSelect.value = oldWard;
                            }

                        }

                        provinceSelect.addEventListener(
                            'change',
                            function() {

                                loadWards();

                                clearError('province_city');
                                clearError('ward');

                            }
                        );

                        wardSelect.addEventListener(
                            'change',
                            function() {
                                clearError('ward');
                            }
                        );

                        // Khôi phục dữ liệu khi validation thất bại.
                        if (oldProvince) {

                            provinceSelect.value = oldProvince;

                            loadWards();

                        }

                    })
                    .catch(error => {

                        console.error(
                            'Lỗi tải dữ liệu địa chỉ:',
                            error
                        );

                        provinceSelect.innerHTML =
                            '<option value="">Không thể tải tỉnh/thành phố</option>';

                    });

            }

            // ==========================================
            // 5. XÓA LỖI KHI NHẬP THÔNG TIN MỚI
            // ==========================================

            newAddressFields.forEach(fieldName => {

                const field = form.querySelector(
                    '[name="' + fieldName + '"]'
                );

                if (!field) return;

                field.addEventListener('input', function() {
                    clearFieldError(fieldName);
                    clearError(fieldName);
                });

                field.addEventListener('change', function() {
                    clearFieldError(fieldName);
                    clearError(fieldName);
                });

            });

            // ==========================================
            // 6. PHƯƠNG THỨC THANH TOÁN
            // ==========================================

            function updatePaymentUI() {

                paymentInputs.forEach(function(input) {

                    const label = input.closest(
                        '.checkout-payment-option'
                    );

                    if (label) {
                        label.classList.toggle(
                            'selected',
                            input.checked
                        );
                    }

                });

                const selectedPayment = form.querySelector(
                    'input[name="payment_method"]:checked'
                );

                if (selectedPayment && submitText) {

                    submitText.textContent =
                        selectedPayment.value === 'VNPAY' ?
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
            // 7. KIỂM TRA ĐỊA CHỈ MỚI
            // ==========================================

            function validateNewAddress() {

                let firstInvalidField = null;

                const fields = [{
                        name: 'receiver_name',
                        message: 'Vui lòng nhập họ và tên người nhận.'
                    },
                    {
                        name: 'receiver_phone',
                        message: 'Vui lòng nhập số điện thoại người nhận.'
                    },
                    {
                        name: 'province_city',
                        message: 'Vui lòng chọn tỉnh/thành phố.'
                    },
                    {
                        name: 'ward',
                        message: 'Vui lòng chọn phường/xã.'
                    },
                    {
                        name: 'address_detail',
                        message: 'Vui lòng nhập địa chỉ chi tiết.'
                    }
                ];

                fields.forEach(item => {

                    const field = form.querySelector(
                        '[name="' + item.name + '"]'
                    );

                    if (!field) return;

                    const value = field.value.trim();

                    if (!value) {

                        showFieldError(
                            item.name,
                            item.message
                        );

                        if (!firstInvalidField) {
                            firstInvalidField = field;
                        }

                    } else {

                        clearFieldError(item.name);

                    }

                });

                return firstInvalidField;

            }

            // ==========================================
            // 8. KIỂM TRA FORM KHI NHẤN ĐẶT HÀNG
            // ==========================================

            form.addEventListener('submit', function(event) {

                let firstInvalidField = null;

                // Kiểm tra địa chỉ
                const isNewAddress = updateAddressUI();

                const selectedAddress = form.querySelector(
                    'input[name="address_id"]:checked'
                );

                if (isNewAddress) {

                    // Khách nhập địa chỉ mới
                    firstInvalidField = validateNewAddress();

                } else if (!selectedAddress) {

                    // Không có địa chỉ nào được chọn
                    showError(
                        'address_id',
                        'Vui lòng chọn địa chỉ giao hàng.'
                    );

                    firstInvalidField = addressInputs[0] || null;

                } else {

                    clearError('address_id');
                    clearAllNewAddressErrors();

                }

                // Kiểm tra phương thức thanh toán
                const selectedPayment = form.querySelector(
                    'input[name="payment_method"]:checked'
                );

                if (!selectedPayment) {

                    showError(
                        'payment_method',
                        'Vui lòng chọn phương thức thanh toán.'
                    );

                    if (!firstInvalidField) {
                        firstInvalidField = paymentInputs[0] || null;
                    }

                } else {

                    clearError('payment_method');

                }

                // Ngăn gửi form nếu có lỗi
                if (firstInvalidField) {

                    event.preventDefault();

                    firstInvalidField.focus();

                    firstInvalidField.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });

                }

            });


            const toggleAddressesBtn = document.getElementById(
                'checkout-toggle-addresses'
            );

            if (toggleAddressesBtn) {
                let addressesExpanded = false;

                toggleAddressesBtn.addEventListener('click', function() {
                    addressesExpanded = !addressesExpanded;

                    document.querySelectorAll('.checkout-extra-address').forEach(item => {
                        item.classList.toggle('d-none', !addressesExpanded);
                    });

                    this.innerHTML = addressesExpanded ?
                        '<i class="bi bi-chevron-up me-1"></i> Thu gọn' :
                        '<i class="bi bi-chevron-down me-1"></i> Xem thêm địa chỉ';
                });
            }


        });
    </script>
@endpush
