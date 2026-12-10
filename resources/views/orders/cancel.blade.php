@extends('layouts.app')

@section('title', 'Yêu Cầu Hủy Đơn Hàng - ElectroTech')

@section('content')
    @php
        $statusLabels = [
            'pending' => 'Chờ xác nhận',
            'processing' => 'Đang xử lý',
            'shipping' => 'Đang giao hàng',
            'shipped' => 'Đang giao hàng',
            'delivering' => 'Đang giao hàng',
            'delivered' => 'Đã giao hàng',
            'completed' => 'Hoàn thành',
            'cancelled' => 'Đã hủy',
            'canceled' => 'Đã hủy',
        ];

        $orderStatus = strtolower((string) $order->status);
        $paymentMethod = strtoupper((string) $order->payment_method);
        $paymentStatus = strtolower((string) ($payment->status ?? ''));

        $paymentStatusLabels = [
            'pending' => 'Đang chờ thanh toán',
            'paid' => 'Đã thanh toán',
            'failed' => 'Thanh toán thất bại',
            'paid_stock_issue' => 'Đã nhận tiền - cần kiểm tra',
        ];

        $isPaid = in_array($paymentStatus, ['paid', 'paid_stock_issue'], true);
        $isVnpay = $paymentMethod === 'VNPAY';
    @endphp

    <div class="container-xl cancel-order-page py-4">

        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item">
                    <a href="{{ url('/') }}" class="text-decoration-none">Trang chủ</a>
                </li>
                <li class="breadcrumb-item">
                    <a href="{{ route('orders.index') }}" class="text-decoration-none">Lịch sử đơn hàng</a>
                </li>
                <li class="breadcrumb-item">
                    <a href="{{ route('orders.show', $order->order_id) }}" class="text-decoration-none">
                        Đơn hàng #{{ $order->order_code }}
                    </a>
                </li>
                <li class="breadcrumb-item active">Yêu cầu hủy đơn hàng</li>
            </ol>
        </nav>

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <h3 class="fw-bold mb-2">
                    <i class="bi bi-x-circle text-danger me-2"></i>
                    Yêu Cầu Hủy Đơn Hàng
                </h3>
                <p class="text-muted small mb-0">
                    Vui lòng cung cấp lý do để ElectroTech hỗ trợ bạn tốt hơn.
                </p>
            </div>

            <a href="{{ route('orders.show', $order->order_id) }}" class="btn btn-light border rounded-3 px-3">
                <i class="bi bi-arrow-left me-1"></i>
                Quay lại đơn hàng
            </a>
        </div>

        @if ($errors->has('order'))
            <div class="alert alert-danger">
                {{ $errors->first('order') }}
            </div>
        @endif

        <div class="row g-4">

            <div class="col-lg-8">

                {{-- Thông tin đơn hàng --}}
                <div class="cancel-card mb-4">
                    <div class="cancel-card-heading">
                        <div class="d-flex align-items-center gap-2">
                            <span class="section-icon">
                                <i class="bi bi-receipt"></i>
                            </span>
                            <h5 class="fw-bold mb-0">Thông Tin Đơn Hàng</h5>
                        </div>

                        <span class="order-status">
                            {{ $statusLabels[$orderStatus] ?? ucfirst($orderStatus) }}
                        </span>
                    </div>

                    <div class="order-info-grid">
                        <div>
                            <span class="info-label">Mã đơn hàng</span>
                            <strong>#{{ $order->order_code }}</strong>
                        </div>

                        <div>
                            <span class="info-label">Ngày đặt hàng</span>
                            <strong>
                                {{ $order->created_at ? \Illuminate\Support\Carbon::parse($order->created_at)->format('d/m/Y H:i') : '—' }}
                            </strong>
                        </div>

                        <div>
                            <span class="info-label">Phương thức thanh toán</span>
                            <strong>
                                {{ $isVnpay ? 'VNPay' : 'Thanh toán khi nhận hàng (COD)' }}
                            </strong>
                        </div>

                        <div>
                            <span class="info-label">Trạng thái thanh toán</span>
                            <span class="payment-status">
                                @if (!$isVnpay)
                                    Thanh toán khi nhận hàng
                                @else
                                    {{ $paymentStatusLabels[$paymentStatus] ?? 'Chưa xác định' }}
                                @endif
                            </span>
                        </div>
                    </div>

                    @forelse ($items as $item)
                        <div class="order-product">
                            <img src="{{ !empty($item->image) ? asset('storage/' . $item->image) : 'https://placehold.co/100x100?text=Product' }}"
                                alt="{{ $item->product_name }}" class="order-product-image">

                            <div class="flex-grow-1">
                                <h6 class="fw-bold mb-1">{{ $item->product_name }}</h6>

                                @if ($item->variant_name)
                                    <p class="text-muted small mb-1">
                                        Phân loại: {{ $item->variant_name }}
                                    </p>
                                @endif

                                <span class="text-muted small">
                                    Số lượng: {{ $item->quantity }}
                                </span>
                            </div>

                            <strong class="product-price">
                                {{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }}₫
                            </strong>
                        </div>
                    @empty
                        <p class="text-muted">Không tìm thấy sản phẩm trong đơn hàng.</p>
                    @endforelse

                    <div class="order-total">
                        <span>Tổng thanh toán</span>
                        <strong>
                            {{ number_format($order->total_amount, 0, ',', '.') }}₫
                        </strong>
                    </div>
                </div>

                {{-- Form yêu cầu hủy --}}
                <div class="cancel-card">
                    <div class="cancel-card-heading">
                        <div class="d-flex align-items-center gap-2">
                            <span class="section-icon section-icon-danger">
                                <i class="bi bi-clipboard2-x"></i>
                            </span>

                            <div>
                                <h5 class="fw-bold mb-1">Thông Tin Hủy Đơn</h5>
                                <p class="text-muted small mb-0">
                                    Các trường có dấu <span class="text-danger">*</span> là bắt buộc.
                                </p>
                            </div>
                        </div>
                    </div>

                    <form id="cancel-order-form" action="{{ route('orders.cancel.store', $order->order_id) }}"
                        method="POST">
                        @csrf

                        <div class="mb-4">
                            <label class="form-label fw-semibold">
                                Lý do hủy đơn hàng <span class="text-danger">*</span>
                            </label>

                            <div class="cancel-reasons">

                                @php
                                    $reasons = [
                                        'Đặt nhầm sản phẩm' => [
                                            'bag-x',
                                            'Tôi đã chọn sai sản phẩm hoặc số lượng.',
                                            'text-primary',
                                        ],
                                        'Muốn thay đổi đơn hàng' => [
                                            'arrow-repeat',
                                            'Tôi muốn đổi sản phẩm, màu sắc hoặc cấu hình.',
                                            'text-primary',
                                        ],
                                        'Tìm được sản phẩm giá tốt hơn' => [
                                            'tags',
                                            'Tôi muốn cân nhắc một lựa chọn khác.',
                                            'text-warning',
                                        ],
                                        'Thời gian giao hàng quá lâu' => [
                                            'clock-history',
                                            'Tôi không còn nhu cầu nhận hàng đúng thời gian dự kiến.',
                                            'text-warning',
                                        ],
                                        'Lý do khác' => [
                                            'chat-square-text',
                                            'Tôi muốn cung cấp thêm thông tin.',
                                            'text-secondary',
                                        ],
                                    ];
                                @endphp

                                @foreach ($reasons as $reason => $details)
                                    <label class="reason-option">
                                        <input type="radio" name="reason" value="{{ $reason }}" required
                                            {{ old('reason') === $reason ? 'checked' : '' }}>

                                        <span class="reason-radio"></span>

                                        <span class="reason-content">
                                            <i class="bi bi-{{ $details[0] }} {{ $details[2] }}"></i>
                                            <span>
                                                <strong>{{ $reason }}</strong>
                                                <small>{{ $details[1] }}</small>
                                            </span>
                                        </span>
                                    </label>
                                @endforeach

                            </div>

                            @error('reason')
                                <div class="text-danger small mt-2">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="cancel-note" class="form-label fw-semibold">
                                Chi tiết yêu cầu
                                <span class="text-muted fw-normal">(Không bắt buộc)</span>
                            </label>

                            <textarea class="form-control cancel-textarea" id="cancel-note" name="note" rows="4" maxlength="500"
                                placeholder="Vui lòng mô tả thêm lý do bạn muốn hủy đơn hàng...">{{ old('note') }}</textarea>

                            <div class="text-end small text-muted mt-1">
                                <span id="cancel-char-count">{{ mb_strlen(old('note', '')) }}</span>/500 ký tự
                            </div>

                            @error('note')
                                <div class="text-danger small mt-2">{{ $message }}</div>
                            @enderror
                        </div>

                        @if ($isPaid)
                            <div class="refund-notice mb-4">
                                <div class="d-flex gap-3">
                                    <i class="bi bi-info-circle-fill"></i>
                                    <div>
                                        <strong>Thông tin hoàn tiền</strong>
                                        <p class="small mb-2 mt-1">
                                            Đơn hàng đã được thanh toán thành công.
                                            Nếu yêu cầu hủy được duyệt, ElectroTech sẽ kiểm tra
                                            và xử lý hoàn tiền theo quy trình phù hợp.
                                        </p>
                                        <p class="small mb-0">
                                            Việc gửi yêu cầu hủy không đồng nghĩa với việc
                                            giao dịch đã được hoàn tiền.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-info mb-4">
                                <i class="bi bi-info-circle me-2"></i>
                                Yêu cầu hủy sẽ được ElectroTech kiểm tra trước khi quyết định.
                            </div>
                        @endif

                        <div class="form-check cancel-confirm mb-4">
                            <input class="form-check-input" type="checkbox" id="confirm-cancel" name="confirm_cancel"
                                value="1" required>

                            <label class="form-check-label" for="confirm-cancel">
                                Tôi xác nhận muốn gửi yêu cầu hủy đơn hàng này.
                            </label>

                            @error('confirm_cancel')
                                <div class="text-danger small mt-2">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="cancel-actions">
                            <a href="{{ route('orders.show', $order->order_id) }}"
                                class="btn btn-light border rounded-3 px-4">
                                <i class="bi bi-arrow-left me-1"></i>
                                Quay lại
                            </a>

                            <button type="submit" class="btn btn-danger rounded-3 px-4" id="btn-submit-cancel">
                                <i class="bi bi-x-circle me-2"></i>
                                Gửi Yêu Cầu Hủy Đơn
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Cột bên phải --}}
            <div class="col-lg-4">

                <div class="cancel-card mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="section-icon section-icon-success">
                            <i class="bi bi-shield-check"></i>
                        </span>
                        <h6 class="fw-bold mb-0">Chính Sách Hủy Đơn</h6>
                    </div>

                    <div class="policy-item">
                        <i class="bi bi-check-circle-fill"></i>
                        <div>
                            <strong>Kiểm tra yêu cầu</strong>
                            <p>Yêu cầu sẽ được nhân viên kiểm tra theo trạng thái đơn hàng.</p>
                        </div>
                    </div>

                    <div class="policy-item">
                        <i class="bi bi-check-circle-fill"></i>
                        <div>
                            <strong>Hoàn tiền minh bạch</strong>
                            <p>Đơn đã thanh toán sẽ được kiểm tra và xử lý hoàn tiền nếu được duyệt.</p>
                        </div>
                    </div>

                    <div class="policy-item">
                        <i class="bi bi-check-circle-fill"></i>
                        <div>
                            <strong>Thông báo kết quả</strong>
                            <p>Bạn có thể theo dõi kết quả yêu cầu trong lịch sử đơn hàng.</p>
                        </div>
                    </div>
                </div>

                <div class="support-card mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-headset fs-4"></i>
                        <h6 class="fw-bold mb-0">Cần Hỗ Trợ?</h6>
                    </div>

                    <p class="small mb-3">
                        Nếu cần hỗ trợ về đơn hàng hoặc hoàn tiền,
                        hãy liên hệ đội ngũ chăm sóc khách hàng.
                    </p>

                    <a href="tel:18006868" class="support-phone">
                        <i class="bi bi-telephone-fill me-2"></i>
                        1800.6868
                        <span class="small fw-normal">(Miễn phí)</span>
                    </a>

                    <div class="small mt-3">
                        <i class="bi bi-clock me-1"></i>
                        Hỗ trợ khách hàng 24/7
                    </div>
                </div>

                <div class="cancel-card">
                    <h6 class="fw-bold mb-3">THAO TÁC NHANH</h6>

                    <a href="{{ route('orders.index') }}" class="quick-link">
                        <span><i class="bi bi-box-seam me-2"></i>Lịch sử đơn hàng</span>
                        <i class="bi bi-chevron-right"></i>
                    </a>

                    <a href="{{ route('account.profile') }}" class="quick-link">
                        <span><i class="bi bi-person me-2"></i>Tài khoản cá nhân</span>
                        <i class="bi bi-chevron-right"></i>
                    </a>

                    <a href="{{ url('/') }}" class="quick-link">
                        <span><i class="bi bi-house me-2"></i>Tiếp tục mua sắm</span>
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </div>

            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const textarea = document.getElementById('cancel-note');
            const counter = document.getElementById('cancel-char-count');
            const form = document.getElementById('cancel-order-form');
            const button = document.getElementById('btn-submit-cancel');

            if (textarea && counter) {
                textarea.addEventListener('input', function() {
                    counter.textContent = this.value.length;
                });
            }

            if (form && button) {
                form.addEventListener('submit', function() {
                    button.disabled = true;
                    button.innerHTML =
                        '<span class="spinner-border spinner-border-sm me-2"></span>Đang gửi yêu cầu...';
                });
            }
        });
    </script>
@endsection
