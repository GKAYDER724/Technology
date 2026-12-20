@extends('layouts.app')

@section('title', 'Tài khoản cá nhân - ElectroTech')

@section('content')
    @php
        $nameParts = preg_split('/\s+/u', trim($user->fullname ?? 'User'));

        $firstName = $nameParts[0] ?? 'U';
        $lastName = count($nameParts) > 1 ? end($nameParts) : '';

        $avatarInitials = mb_strtoupper(mb_substr($firstName, 0, 1) . ($lastName ? mb_substr($lastName, 0, 1) : ''));

        $avatarColors = [
            ['#DBEAFE', '#1D4ED8'],
            ['#FCE7F3', '#BE185D'],
            ['#DCFCE7', '#15803D'],
            ['#EDE9FE', '#6D28D9'],
            ['#FEF3C7', '#B45309'],
            ['#CFFAFE', '#0E7490'],
            ['#FFE4E6', '#BE123C'],
        ];

        $avatarColorIndex = crc32(mb_strtolower(trim($user->fullname ?? 'User'))) % count($avatarColors);

        $avatarBackground = $avatarColors[$avatarColorIndex][0];
        $avatarForeground = $avatarColors[$avatarColorIndex][1];
    @endphp
    <main class="et-profile-page">
        <div class="et-profile-container">

            {{-- BREADCRUMB --}}
            <div class="et-profile-breadcrumb">
                <a href="{{ url('/') }}">Trang chủ</a>
                <i class="bi bi-chevron-right"></i>
                <span>Tài khoản cá nhân</span>
            </div>

            {{-- PROFILE HERO --}}
            <section class="et-profile-hero">
                <div class="et-profile-hero-top">
                    <div class="et-profile-identity">
                        <div class="et-profile-avatar et-avatar-generated"
                            style="--avatar-bg: {{ $avatarBackground }};
           --avatar-color: {{ $avatarForeground }};">

                            <span class="et-avatar-initials">
                                {{ $avatarInitials }}
                            </span>

                            <span class="et-avatar-status"></span>
                        </div>

                        <div class="et-profile-user-info">
                            <h1>
                                {{ $user->fullname }}
                                <span class="et-vip-badge">
                                    <i class="bi bi-award-fill"></i>
                                    Tech VIP
                                </span>
                            </h1>

                            <p class="et-profile-contact">
                                {{ $user->email }}
                                <span>•</span>
                                {{ $user->phone ?? 'Chưa cập nhật số điện thoại' }}
                            </p>
                        </div>
                    </div>

                    <a href="{{ url('/orders') }}" class="et-profile-orders-btn">
                        <i class="bi bi-box-seam"></i>
                        Xem lịch sử đơn hàng
                    </a>
                </div>

                <div class="et-profile-stats">
                    <div class="et-profile-stat">
                        <strong>{{ $totalOrders ?? 0 }}</strong>
                        <span>Tổng đơn đã mua</span>
                    </div>

                    <div class="et-profile-stat">
                        <strong>{{ $processingOrders ?? 0 }}</strong>
                        <span>Đơn hàng đang xử lý</span>
                    </div>

                    <div class="et-profile-stat">
                        <strong>{{ $totalReviews ?? 0 }}</strong>
                        <span>Đánh giá sản phẩm</span>
                    </div>
                </div>
            </section>

            {{-- MAIN CONTENT --}}
            <div class="et-profile-layout">

                {{-- LEFT: PERSONAL INFORMATION --}}
                <section class="et-profile-panel et-profile-form-panel">

                    <div class="et-profile-section-heading">
                        <h2>
                            <i class="bi bi-person"></i>
                            HỒ SƠ THÔNG TIN CÁ NHÂN
                        </h2>
                        <span>Cập nhật thông tin nhận hàng và tài khoản</span>
                    </div>

                    {{-- THÔNG BÁO THÀNH CÔNG --}}
                    @if (session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif

                    {{-- THÔNG BÁO LỖI CHUNG --}}
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <strong>Vui lòng kiểm tra lại thông tin.</strong>
                            <ul style="margin: 8px 0 0; padding-left: 20px;">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- PROFILE FORM --}}
                    <form id="profile-update-form" class="et-profile-form" action="{{ route('account.profile.update') }}"
                        method="POST">

                        @csrf
                        @method('PUT')

                        <div class="et-profile-fields">

                            {{-- FULL NAME --}}
                            <div class="et-profile-field">
                                <label for="profile-name">
                                    Họ và tên đầy đủ <b>*</b>
                                </label>

                                <input type="text" id="profile-name" name="fullname"
                                    value="{{ old('fullname', $user->fullname) }}" maxlength="120"
                                    pattern="[\p{L}\p{M}]+([ ]+[\p{L}\p{M}]+)*"
                                    title="Họ tên chỉ được chứa chữ cái và khoảng trắng." required
                                    class="@error('fullname') input-error @enderror">

                                @error('fullname')
                                    <small class="field-error">{{ $message }}</small>
                                @enderror
                            </div>

                            {{-- PHONE --}}
                            <div class="et-profile-field">
                                <label for="profile-phone">
                                    Số điện thoại <b>*</b>
                                </label>

                                <input type="tel" id="profile-phone" name="phone"
                                    value="{{ old('phone', $user->phone) }}" inputmode="numeric" pattern="[0-9]{10,11}"
                                    minlength="10" maxlength="11" title="Vui lòng nhập số điện thoại gồm 10–11 chữ số."
                                    required class="@error('phone') input-error @enderror">

                                @error('phone')
                                    <small class="field-error">{{ $message }}</small>
                                @enderror
                            </div>

                            {{-- EMAIL --}}
                            <div class="et-profile-field">
                                <label for="profile-email">Email tài khoản</label>
                                <input type="email" id="profile-email" value="{{ $user->email }}" readonly>
                            </div>

                            {{-- BIRTHDAY --}}
                            <div class="et-profile-field">
                                <label for="profile-birthday">Ngày sinh</label>

                                <input type="date" id="profile-birthday" name="date_of_birth"
                                    value="{{ old('date_of_birth', $user->date_of_birth) }}" max="{{ date('Y-m-d') }}"
                                    class="@error('date_of_birth') input-error @enderror">

                                @error('date_of_birth')
                                    <small class="field-error">{{ $message }}</small>
                                @enderror
                            </div>

                            {{-- GENDER --}}
                            <fieldset class="et-profile-gender">
                                <legend>Giới tính</legend>

                                <label>
                                    <input type="radio" name="gender" value="male"
                                        {{ old('gender', $user->gender) === 'male' ? 'checked' : '' }}>
                                    <span>Nam</span>
                                </label>

                                <label>
                                    <input type="radio" name="gender" value="female"
                                        {{ old('gender', $user->gender) === 'female' ? 'checked' : '' }}>
                                    <span>Nữ</span>
                                </label>

                                <label>
                                    <input type="radio" name="gender" value="other"
                                        {{ old('gender', $user->gender) === 'other' ? 'checked' : '' }}>
                                    <span>Khác</span>
                                </label>

                                @error('gender')
                                    <small class="field-error">{{ $message }}</small>
                                @enderror
                            </fieldset>

                            {{-- SAVE BUTTON --}}
                            <div class="et-profile-form-actions">
                                <button type="submit" class="et-profile-primary-btn">
                                    <i class="bi bi-floppy"></i>
                                    Lưu Thay Đổi Thông Tin
                                </button>
                            </div>

                        </div>
                    </form>

                    {{-- CHANGE PASSWORD --}}
                    <div class="et-profile-password-section">

                        <div class="et-profile-section-heading">
                            <h2>
                                <i class="bi bi-lock"></i>
                                ĐỔI MẬT KHẨU BẢO MẬT
                            </h2>
                        </div>

                        @if (session('password_success'))
                            <div class="alert alert-success">
                                {{ session('password_success') }}
                            </div>
                        @endif

                        @if ($errors->has('current_password') || $errors->has('new_password') || $errors->has('confirm_password'))
                            <div class="et-password-errors">
                                @foreach (['current_password', 'new_password', 'confirm_password'] as $field)
                                    @error($field)
                                        <small class="field-error">{{ $message }}</small>
                                    @enderror
                                @endforeach
                            </div>
                        @endif

                        <form id="profile-password-form" action="{{ route('account.password.update') }}" method="POST">

                            @csrf
                            @method('PUT')

                            <div class="et-password-fields">

                                <div class="et-profile-field">
                                    <label for="current-password">Mật khẩu hiện tại</label>
                                    <input type="password" id="current-password" name="current_password"
                                        placeholder="Nhập mật khẩu hiện tại" required>
                                </div>

                                <div class="et-profile-field">
                                    <label for="new-password">Mật khẩu mới</label>
                                    <input type="password" id="new-password" name="new_password"
                                        placeholder="Tối thiểu 6 ký tự" minlength="6" required>
                                </div>

                                <div class="et-profile-field">
                                    <label for="confirm-password">Xác nhận mật khẩu</label>
                                    <input type="password" id="confirm-password" name="confirm_password"
                                        placeholder="Nhập lại mật khẩu mới" minlength="6" required>
                                </div>

                            </div>

                            <div class="et-profile-password-actions">
                                <button type="submit" class="et-profile-password-btn">
                                    Cập nhật mật khẩu
                                </button>
                            </div>
                        </form>
                    </div>


                    {{-- SỔ ĐỊA CHỈ GIAO HÀNG --}}
                    <div class="et-profile-address-book mt-4">

                        <div class="et-profile-section-heading">
                            <h2>
                                <i class="bi bi-geo-alt"></i>
                                SỔ ĐỊA CHỈ GIAO HÀNG
                            </h2>
                            <span>Quản lý các địa chỉ nhận hàng của bạn</span>
                        </div>

                        {{-- THÔNG BÁO LỖI ĐỊA CHỈ --}}
                        @if (
                            $errors->has('receiver_name') ||
                                $errors->has('receiver_phone') ||
                                $errors->has('province_city') ||
                                $errors->has('ward') ||
                                $errors->has('address_detail'))
                            <div class="alert alert-danger mt-3">
                                <strong>Không thể lưu địa chỉ. Vui lòng kiểm tra lại:</strong>

                                <ul class="mb-0 mt-2">
                                    @foreach (['receiver_name', 'receiver_phone', 'province_city', 'ward', 'address_detail'] as $field)
                                        @error($field)
                                            <li>{{ $message }}</li>
                                        @enderror
                                    @endforeach
                                </ul>
                            </div>
                        @endif


                        {{-- ==========================================
        THÊM ĐỊA CHỈ MỚI
    =========================================== --}}
                        <div class="border rounded-3 p-3 mt-3" id="add-address-section">

                            <h5 class="fw-bold mb-3">
                                <i class="bi bi-plus-circle text-primary me-1"></i>
                                Thêm địa chỉ giao hàng mới
                            </h5>

                            <form id="add-address-form" class="et-address-form"
                                action="{{ route('account.addresses.store') }}" method="POST"
                                data-city="{{ old('province_city', '') }}" data-ward="{{ old('ward', '') }}">

                                @csrf

                                <div class="row g-3">

                                    {{-- HỌ TÊN --}}
                                    <div class="col-md-6">
                                        <label class="form-label">
                                            Họ tên người nhận <span class="text-danger">*</span>
                                        </label>

                                        <input type="text" name="receiver_name"
                                            class="form-control @error('receiver_name') is-invalid @enderror"
                                            maxlength="120" value="{{ old('receiver_name') }}"
                                            placeholder="Nhập họ tên người nhận">

                                        @error('receiver_name')
                                            <small class="text-danger d-block mt-1">{{ $message }}</small>
                                        @enderror
                                    </div>

                                    {{-- SỐ ĐIỆN THOẠI --}}
                                    <div class="col-md-6">
                                        <label class="form-label">
                                            Số điện thoại <span class="text-danger">*</span>
                                        </label>

                                        <input type="tel" name="receiver_phone"
                                            class="form-control @error('receiver_phone') is-invalid @enderror"
                                            maxlength="11" minlength="10" pattern="[0-9]{10,11}" inputmode="numeric"
                                            value="{{ old('receiver_phone') }}" placeholder="Nhập số điện thoại">

                                        @error('receiver_phone')
                                            <small class="text-danger d-block mt-1">{{ $message }}</small>
                                        @enderror
                                    </div>

                                    {{-- TỈNH / THÀNH PHỐ --}}
                                    <div class="col-md-6">
                                        <label class="form-label">
                                            Tỉnh / Thành phố <span class="text-danger">*</span>
                                        </label>

                                        <select name="province_city"
                                            class="form-select et-address-city @error('province_city') is-invalid @enderror">

                                            <option value="">-- Chọn tỉnh / thành phố --</option>
                                        </select>

                                        @error('province_city')
                                            <small class="text-danger d-block mt-1">{{ $message }}</small>
                                        @enderror
                                    </div>

                                    {{-- PHƯỜNG / XÃ --}}
                                    <div class="col-md-6">
                                        <label class="form-label">
                                            Phường / Xã <span class="text-danger">*</span>
                                        </label>

                                        <select name="ward"
                                            class="form-select et-address-ward @error('ward') is-invalid @enderror"
                                            disabled>

                                            <option value="">-- Chọn phường / xã --</option>
                                        </select>

                                        @error('ward')
                                            <small class="text-danger d-block mt-1">{{ $message }}</small>
                                        @enderror
                                    </div>

                                    {{-- ĐỊA CHỈ CỤ THỂ --}}
                                    <div class="col-12">
                                        <label class="form-label">
                                            Địa chỉ cụ thể <span class="text-danger">*</span>
                                        </label>

                                        <input type="text" name="address_detail"
                                            class="form-control @error('address_detail') is-invalid @enderror"
                                            maxlength="500" value="{{ old('address_detail') }}"
                                            placeholder="Số nhà, tên đường...">

                                        @error('address_detail')
                                            <small class="text-danger d-block mt-1">{{ $message }}</small>
                                        @enderror
                                    </div>

                                    {{-- ĐỊA CHỈ MẶC ĐỊNH --}}
                                    @if ($addresses->isNotEmpty())
                                        <div class="col-12">
                                            <label class="d-flex align-items-center gap-2">
                                                <input type="checkbox" name="is_default" value="1"
                                                    {{ old('is_default') ? 'checked' : '' }}>

                                                Đặt làm địa chỉ mặc định
                                            </label>
                                        </div>
                                    @endif

                                    {{-- NÚT LƯU --}}
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary" title="Lưu địa chỉ mới"
                                            aria-label="Lưu địa chỉ mới">
                                            <i class="bi bi-floppy"></i>
                                        </button>
                                    </div>

                                </div>
                            </form>
                        </div>


                        {{-- ==========================================
        DANH SÁCH ĐỊA CHỈ ĐÃ LƯU
    =========================================== --}}
                        <div class="et-address-list mt-4">

                            @forelse ($addresses as $index => $savedAddress)
                                <div
                                    class="et-address-item border rounded-3 p-3 mb-3 bg-white
                {{ $index >= 2 ? 'et-address-hidden' : '' }}">

                                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">

                                        <div>
                                            <div class="fw-bold">
                                                <i class="bi bi-person-circle me-1"></i>
                                                {{ $savedAddress->receiver_name }}

                                                @if ($savedAddress->is_default)
                                                    <span class="badge bg-success ms-2">
                                                        Địa chỉ mặc định
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="text-muted small mt-2">
                                                <i class="bi bi-telephone me-1"></i>
                                                {{ $savedAddress->receiver_phone }}
                                            </div>

                                            <div class="text-muted small mt-1">
                                                <i class="bi bi-geo-alt me-1"></i>
                                                {{ $savedAddress->address_detail }},
                                                {{ $savedAddress->ward }},
                                                {{ $savedAddress->province_city }}
                                            </div>
                                        </div>

                                        <div class="d-flex flex-wrap gap-2">

                                            {{-- SỬA --}}
                                            <button type="button" class="btn btn-sm btn-outline-primary"
                                                onclick="toggleAddressEdit({{ $savedAddress->address_id }})"
                                                title="Sửa địa chỉ" aria-label="Sửa địa chỉ">

                                                <i class="bi bi-pencil"></i>
                                            </button>

                                            {{-- ĐẶT MẶC ĐỊNH --}}
                                            @unless ($savedAddress->is_default)
                                                <form
                                                    action="{{ route('account.addresses.default', $savedAddress->address_id) }}"
                                                    method="POST">

                                                    @csrf
                                                    @method('PATCH')

                                                    <button type="submit" class="btn btn-sm btn-outline-success">

                                                        <i class="bi bi-check-circle"></i>
                                                        Đặt mặc định
                                                    </button>
                                                </form>
                                            @endunless

                                            {{-- XÓA --}}
                                            <form
                                                action="{{ route('account.addresses.destroy', $savedAddress->address_id) }}"
                                                method="POST"
                                                onsubmit="return confirm('Bạn có chắc chắn muốn xóa địa chỉ này không?')">

                                                @csrf
                                                @method('DELETE')

                                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    title="Xóa địa chỉ" aria-label="Xóa địa chỉ">

                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>

                                        </div>
                                    </div>


                                    {{-- FORM SỬA ĐỊA CHỈ --}}
                                    <div id="edit-address-{{ $savedAddress->address_id }}" class="mt-3 pt-3 border-top"
                                        style="display:none">

                                        <form class="et-address-form"
                                            action="{{ route('account.addresses.update', $savedAddress->address_id) }}"
                                            method="POST" data-city="{{ $savedAddress->province_city }}"
                                            data-ward="{{ $savedAddress->ward }}">

                                            @csrf
                                            @method('PUT')

                                            <div class="row g-3">

                                                {{-- HỌ TÊN --}}
                                                <div class="col-md-6">
                                                    <label class="form-label">
                                                        Họ tên người nhận <span class="text-danger">*</span>
                                                    </label>

                                                    <input type="text" name="receiver_name" class="form-control"
                                                        maxlength="120" value="{{ $savedAddress->receiver_name }}"
                                                        required>
                                                </div>

                                                {{-- SỐ ĐIỆN THOẠI --}}
                                                <div class="col-md-6">
                                                    <label class="form-label">
                                                        Số điện thoại <span class="text-danger">*</span>
                                                    </label>

                                                    <input type="tel" name="receiver_phone" class="form-control"
                                                        maxlength="20" pattern="[0-9]{10,11}"
                                                        value="{{ $savedAddress->receiver_phone }}" required>
                                                </div>

                                                {{-- TỈNH / THÀNH PHỐ --}}
                                                <div class="col-md-6">
                                                    <label class="form-label">
                                                        Tỉnh / Thành phố <span class="text-danger">*</span>
                                                    </label>

                                                    <select name="province_city" class="form-select et-address-city"
                                                        required>

                                                        <option value="">-- Chọn tỉnh / thành phố --</option>
                                                    </select>
                                                </div>

                                                {{-- PHƯỜNG / XÃ --}}
                                                <div class="col-md-6">
                                                    <label class="form-label">
                                                        Phường / Xã <span class="text-danger">*</span>
                                                    </label>

                                                    <select name="ward" class="form-select et-address-ward" required
                                                        disabled>

                                                        <option value="">-- Chọn phường / xã --</option>
                                                    </select>
                                                </div>

                                                {{-- ĐỊA CHỈ CỤ THỂ --}}
                                                <div class="col-12">
                                                    <label class="form-label">
                                                        Địa chỉ cụ thể <span class="text-danger">*</span>
                                                    </label>

                                                    <input type="text" name="address_detail" class="form-control"
                                                        maxlength="500" value="{{ $savedAddress->address_detail }}"
                                                        placeholder="Số nhà, tên đường..." required>
                                                </div>

                                                {{-- ĐẶT MẶC ĐỊNH --}}
                                                @unless ($savedAddress->is_default)
                                                    <div class="col-12">
                                                        <label class="d-flex align-items-center gap-2">
                                                            <input type="checkbox" name="is_default" value="1">

                                                            Đặt làm địa chỉ mặc định
                                                        </label>
                                                    </div>
                                                @endunless

                                                {{-- NÚT LƯU / HỦY --}}
                                                <div class="col-12 d-flex gap-2">

                                                    <button type="submit" class="btn btn-primary">
                                                        <i class="bi bi-floppy"></i>
                                                        Lưu địa chỉ
                                                    </button>

                                                    <button type="button" class="btn btn-outline-secondary"
                                                        onclick="toggleAddressEdit({{ $savedAddress->address_id }})">

                                                        Hủy
                                                    </button>

                                                </div>

                                            </div>
                                        </form>
                                    </div>

                                </div>

                            @empty

                                <div class="alert alert-light border text-center py-4">
                                    <i class="bi bi-geo-alt fs-3 d-block mb-2 text-muted"></i>
                                    Bạn chưa có địa chỉ giao hàng nào.
                                </div>
                            @endforelse


                            {{-- XEM THÊM / THU GỌN --}}
                            @if ($addresses->count() > 2)
                                <div class="et-address-toggle-wrap text-center mt-3">

                                    <button type="button" id="etAddressToggle" class="et-address-toggle-btn"
                                        aria-expanded="false" onclick="toggleAddressList()">

                                        <span id="etAddressToggleText">
                                            Xem thêm địa chỉ
                                        </span>

                                        <i id="etAddressToggleIcon" class="bi bi-chevron-down"></i>

                                    </button>

                                </div>
                            @endif

                        </div>

                    </div>

                </section>

                {{-- RIGHT SIDEBAR --}}
                <aside class="et-profile-sidebar">

                    {{-- VIP BENEFITS --}}
                    <section class="et-profile-vip-card">
                        <div class="et-profile-vip-heading">
                            <h2>
                                <i class="bi bi-award"></i>
                                ĐẶC QUYỀN TECH VIP
                            </h2>
                            <i class="bi bi-stars et-profile-vip-stars"></i>
                        </div>

                        <p>
                            Bạn là thành viên VIP với đặc quyền ưu tiên
                            dành cho khách hàng cao cấp nhất tại ElectroTech.
                        </p>

                        <ul>
                            <li>
                                <i class="bi bi-shield-check"></i>
                                Miễn phí vận chuyển hóa tốc trọn đời
                            </li>
                            <li>
                                <i class="bi bi-shield-check"></i>
                                Hỗ trợ kỹ thuật viên kiểm tra tận nhà
                            </li>
                            <li>
                                <i class="bi bi-shield-check"></i>
                                Tặng 500.000đ voucher quà tặng sinh nhật
                            </li>
                            <li>
                                <i class="bi bi-shield-check"></i>
                                Tích lũy 1% giá trị mỗi đơn hàng thành điểm
                            </li>
                        </ul>
                    </section>

                    {{-- QUICK ACTIONS --}}
                    <section class="et-profile-panel et-profile-quick-card">
                        <h2>THAO TÁC NHANH</h2>

                        <a href="{{ url('/orders') }}" class="et-profile-quick-link">
                            <span>
                                <i class="bi bi-box-seam"></i>
                                Theo dõi đơn hàng của tôi
                            </span>
                            <i class="bi bi-chevron-right"></i>
                        </a>

                        <a href="{{ url('/notifications') }}" class="et-profile-quick-link">
                            <span>
                                <i class="bi bi-envelope"></i>
                                Hộp thư thông báo
                            </span>
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </section>

                </aside>
            </div>
        </div>
    </main>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const addressDataUrl = @json(asset('data/vietnam-addresses.json'));

            // Xác định form thêm địa chỉ có lỗi validate hay không.
            const hasAddressErrors = @json(
                $errors->has('receiver_name') ||
                    $errors->has('receiver_phone') ||
                    $errors->has('province_city') ||
                    $errors->has('ward') ||
                    $errors->has('address_detail'));

            // Nếu có lỗi thì cuộn đến form thêm địa chỉ.
            if (hasAddressErrors) {
                const addressSection = document.getElementById('add-address-section');

                if (addressSection) {
                    setTimeout(function() {
                        addressSection.scrollIntoView({
                            behavior: 'smooth',
                            block: 'center'
                        });
                    }, 300);
                }
            }

            // Mở / đóng form sửa địa chỉ.
            window.toggleAddressEdit = function(addressId) {
                const form = document.getElementById('edit-address-' + addressId);

                if (!form) {
                    return;
                }

                form.style.display = form.style.display === 'none' ? 'block' : 'none';
            };

            // Tải dữ liệu tỉnh/thành và phường/xã.
            fetch(addressDataUrl)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Không tải được dữ liệu địa chỉ.');
                    }

                    return response.json();
                })
                .then(provinces => {

                    if (!Array.isArray(provinces)) {
                        throw new Error('Dữ liệu địa chỉ không hợp lệ.');
                    }

                    document.querySelectorAll('.et-address-form').forEach(form => {

                        const citySelect = form.querySelector('.et-address-city');
                        const wardSelect = form.querySelector('.et-address-ward');

                        if (!citySelect || !wardSelect) {
                            return;
                        }

                        const selectedCity = form.dataset.city || '';
                        const selectedWard = form.dataset.ward || '';

                        // Tạo danh sách tỉnh/thành phố.
                        provinces.forEach(province => {
                            const option = document.createElement('option');

                            option.value = province.name;
                            option.textContent = province.name;

                            citySelect.appendChild(option);
                        });

                        // Nạp danh sách phường/xã theo tỉnh/thành phố.
                        function loadWards(cityName, wardName = '') {

                            wardSelect.innerHTML =
                                '<option value="">-- Chọn phường / xã --</option>';

                            const province = provinces.find(item =>
                                item.name === cityName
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

                            if (wardName) {
                                wardSelect.value = wardName;
                            }
                        }

                        // Khi người dùng thay đổi tỉnh/thành phố.
                        citySelect.addEventListener('change', function() {
                            loadWards(this.value);
                        });

                        // Khôi phục tỉnh/thành phố và phường/xã sau validate.
                        if (selectedCity) {
                            citySelect.value = selectedCity;
                            loadWards(selectedCity, selectedWard);
                        }

                    });

                })
                .catch(error => {
                    console.error('Lỗi tải dữ liệu địa chỉ:', error);

                    document.querySelectorAll('.et-address-city').forEach(select => {
                        select.innerHTML =
                            '<option value="">Không tải được dữ liệu địa chỉ</option>';
                    });
                });

            /* ========================================
               TOGGLE ADDRESS LIST
            ======================================== */

            window.toggleAddressList = function() {
                const addressItems = document.querySelectorAll('.et-address-item');
                const toggleButton = document.getElementById('etAddressToggle');
                const toggleText = document.getElementById('etAddressToggleText');
                const toggleIcon = document.getElementById('etAddressToggleIcon');

                if (!toggleButton || !toggleText || !toggleIcon) {
                    return;
                }

                const isExpanded =
                    toggleButton.getAttribute('aria-expanded') === 'true';

                addressItems.forEach((item, index) => {
                    if (index >= 2) {
                        item.classList.toggle('et-address-hidden', isExpanded);
                    }
                });

                toggleButton.setAttribute('aria-expanded', String(!isExpanded));

                toggleButton.classList.toggle('is-expanded', !isExpanded);

                toggleText.textContent = isExpanded ?
                    'Xem thêm địa chỉ' :
                    'Thu gọn';

                toggleIcon.className = isExpanded ?
                    'bi bi-chevron-down' :
                    'bi bi-chevron-up';
            };


            /* ========================================
               TOGGLE EDIT ADDRESS FORM
            ======================================== */

            window.toggleAddressEdit = function(addressId) {
                const form = document.getElementById('edit-address-' + addressId);

                if (!form) {
                    return;
                }

                form.style.display =
                    form.style.display === 'none' ? 'block' : 'none';
            };

        });
    </script>
@endpush
