@extends('layouts.app')

@section('title', 'Tạo yêu cầu bảo hành | ElectroTech')

@section('content')
    <div class="warranty-page">

        <div class="warranty-breadcrumb">
            <a href="/">Trang chủ</a>
            <span>/</span>
            <a href="{{ route('warranty.index') }}">Bảo hành</a>
            <span>/</span>
            <span>Tạo yêu cầu</span>
        </div>

        <div class="warranty-page-heading">
            <div>
                <span class="eyebrow">ELECTROTECH CARE</span>
                <h1>Tạo yêu cầu bảo hành</h1>
                <p>Chọn sản phẩm đã mua và mô tả tình trạng để tạo phiếu yêu cầu hỗ trợ.</p>
            </div>
            <div class="heading-icon">
                <i class="bi bi-file-earmark-plus"></i>
            </div>
        </div>

        <div class="warranty-form-layout">

            <form class="w-panel warranty-form" action="{{ route('warranty.store') }}" method="POST">
                @csrf

                {{-- BƯỚC 1 --}}
                <div class="panel-heading">
                    <div>
                        <span class="step-label">BƯỚC 1</span>
                        <h2>Thông tin sản phẩm</h2>
                    </div>
                    <span class="required-note"><b>*</b> Thông tin bắt buộc</span>
                </div>

                @if ($orderItems->isEmpty())
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        Bạn chưa có sản phẩm nào đủ điều kiện tạo yêu cầu bảo hành.
                        Chỉ những sản phẩm thuộc đơn hàng đã giao hoặc hoàn thành
                        mới được hỗ trợ.
                    </div>
                @else
                    <div class="w-form-grid">
                        <label class="w-field full">
                            <span>Chọn sản phẩm cần bảo hành <b>*</b></span>

                            <select name="order_item_id" id="order_item_id" required>
                                <option value="">-- Chọn sản phẩm --</option>

                                @foreach ($orderItems as $item)
                                    <option value="{{ $item->order_item_id }}" data-order="{{ $item->order_code }}"
                                        data-product="{{ $item->product_name }}" data-variant="{{ $item->variant_name }}"
                                        data-quantity="{{ $item->quantity }}"
                                        {{ old('order_item_id') == $item->order_item_id ? 'selected' : '' }}>
                                        {{ $item->order_code }}
                                        - {{ $item->product_name }}
                                        @if ($item->variant_name)
                                            ({{ $item->variant_name }})
                                        @endif
                                    </option>
                                @endforeach
                            </select>

                            @error('order_item_id')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </label>

                        <div class="w-field">
                            <span>Mã đơn hàng</span>
                            <input type="text" id="w_order_code" readonly placeholder="Tự động hiển thị">
                        </div>

                        <div class="w-field">
                            <span>Tên sản phẩm</span>
                            <input type="text" id="w_product_name" readonly placeholder="Tự động hiển thị">
                        </div>

                        <div class="w-field">
                            <span>Phân loại sản phẩm</span>
                            <input type="text" id="w_variant_name" readonly placeholder="Không có phân loại">
                        </div>

                        <div class="w-field">
                            <span>Số lượng đã mua</span>
                            <input type="text" id="w_quantity" readonly placeholder="Tự động hiển thị">
                        </div>
                    </div>
                @endif

                <div class="form-divider"></div>

                {{-- BƯỚC 2 --}}
                <div class="panel-heading">
                    <div>
                        <span class="step-label">BƯỚC 2</span>
                        <h2>Mô tả tình trạng</h2>
                    </div>
                </div>

                <div class="w-form-grid">
                    <label class="w-field full">
                        <span>Tình trạng / lỗi sản phẩm <b>*</b></span>
                        <select id="w_issue_type">
                            <option value="">-- Chọn tình trạng --</option>
                            <option>Không lên nguồn</option>
                            <option>Lỗi màn hình</option>
                            <option>Lỗi pin / sạc</option>
                            <option>Lỗi phần mềm</option>
                            <option>Lỗi kết nối</option>
                            <option>Hư hỏng khác</option>
                        </select>
                    </label>

                    <label class="w-field full">
                        <span>Mô tả chi tiết <b>*</b></span>
                        <textarea name="reason" id="w_reason" rows="5" maxlength="1500" required
                            placeholder="Mô tả chi tiết tình trạng sản phẩm, thời điểm phát sinh lỗi và các vấn đề bạn gặp phải...">{{ old('reason') }}</textarea>

                        @error('reason')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror

                        <small>Tối đa 1500 ký tự. Nội dung này sẽ được gửi đến bộ phận bảo hành.</small>
                    </label>
                </div>

                <div class="form-divider"></div>

                {{-- BƯỚC 3 --}}
                <div class="panel-heading">
                    <div>
                        <span class="step-label">BƯỚC 3</span>
                        <h2>Xác nhận thông tin</h2>
                    </div>
                </div>

                <div class="w-form-grid">
                    <label class="w-field">
                        <span>Người gửi yêu cầu</span>
                        <input type="text" value="{{ auth()->user()->name ?? '' }}" readonly>
                    </label>

                    <label class="w-field">
                        <span>Email tài khoản</span>
                        <input type="text" value="{{ auth()->user()->email ?? '' }}" readonly>
                    </label>
                </div>

                <div class="form-divider"></div>

                <label class="w-check">
                    <input type="checkbox" id="w_confirm" required>
                    <span>
                        Tôi xác nhận thông tin cung cấp là chính xác và đồng ý
                        để ElectroTech tiếp nhận, xử lý yêu cầu bảo hành.
                    </span>
                </label>

                <div class="w-form-grid">
                    <a class="w-btn w-btn-light" href="{{ route('warranty.index') }}">
                        Hủy bỏ
                    </a>

                    <button class="w-btn w-btn-primary" type="submit" {{ $orderItems->isEmpty() ? 'disabled' : '' }}>
                        <i class="bi bi-send"></i>
                        Gửi yêu cầu
                    </button>
                </div>

                <p class="form-demo-note">
                    <i class="bi bi-info-circle"></i>
                    Sau khi gửi, hệ thống sẽ tạo mã phiếu để bạn theo dõi
                    tiến trình xử lý bảo hành.
                </p>
            </form>

            {{-- SIDEBAR --}}
            <aside class="warranty-sidebar">
                <div class="w-panel sidebar-help">
                    <div class="sidebar-help-icon">
                        <i class="bi bi-headset"></i>
                    </div>

                    <h3>Cần hỗ trợ thêm?</h3>
                    <p>Đội ngũ chăm sóc khách hàng luôn sẵn sàng hướng dẫn bạn.</p>

                    <div class="help-row">
                        <i class="bi bi-telephone"></i>
                        <span>
                            <small>Hotline hỗ trợ</small>
                            <b>1800.6868</b>
                        </span>
                    </div>

                    <div class="help-row">
                        <i class="bi bi-clock"></i>
                        <span>
                            <small>Thời gian hỗ trợ</small>
                            <b>08:00 - 21:00</b>
                        </span>
                    </div>
                </div>
            </aside>

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const select = document.getElementById('order_item_id');

            if (!select) return;

            const fields = {
                order: document.getElementById('w_order_code'),
                product: document.getElementById('w_product_name'),
                variant: document.getElementById('w_variant_name'),
                quantity: document.getElementById('w_quantity')
            };

            function updateProductInfo() {
                const option = select.options[select.selectedIndex];

                fields.order.value = option.dataset.order || '';
                fields.product.value = option.dataset.product || '';
                fields.variant.value = option.dataset.variant || '';
                fields.quantity.value = option.dataset.quantity || '';
            }

            select.addEventListener('change', updateProductInfo);
            updateProductInfo();

            const issueType = document.getElementById('w_issue_type');
            const reason = document.getElementById('w_reason');

            issueType.addEventListener('change', function() {
                const selected = this.value;

                if (selected && !reason.value.trim()) {
                    reason.value = selected + ': ';
                    reason.focus();
                }
            });
        });
    </script>
@endsection
