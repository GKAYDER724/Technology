@extends('layouts.app')

@section('title', 'Trạng thái bảo hành | ElectroTech')

@section('content')
    <div class="warranty-page">

        {{-- Breadcrumb --}}
        <div class="warranty-breadcrumb">
            <a href="/">Trang chủ</a>
            <span>/</span>
            <a href="{{ route('warranty.index') }}">Bảo hành</a>
            <span>/</span>
            <span>Trạng thái</span>
        </div>

        {{-- Tiêu đề --}}
        <div class="warranty-page-heading">
            <div>
                <span class="eyebrow">THEO DÕI YÊU CẦU</span>
                <h1>Trạng thái bảo hành</h1>
                <p>Theo dõi tiến độ xử lý các yêu cầu bảo hành của bạn.</p>
            </div>

            <div class="heading-icon">
                <i class="bi bi-search"></i>
            </div>
        </div>

        {{-- Tra cứu --}}
        <section class="w-panel status-search-panel">
            <div class="search-panel-icon">
                <i class="bi bi-search"></i>
            </div>

            <div class="search-panel-content">
                <h2>Tra cứu yêu cầu của bạn</h2>
                <p>Nhập mã yêu cầu hoặc số serial để tìm kiếm.</p>

                <form class="w-search-form" method="GET" action="{{ route('warranty.status') }}">

                    <label class="w-field">
                        <span>Mã yêu cầu / Số serial</span>
                        <input type="text" name="keyword" value="{{ $keyword }}"
                            placeholder="Nhập mã yêu cầu hoặc số serial...">
                    </label>

                    <button type="submit" class="w-btn w-btn-primary">
                        <i class="bi bi-search"></i>
                        Tra cứu
                    </button>

                    @if ($keyword !== '')
                        <a href="{{ route('warranty.status') }}" class="w-btn w-btn-light">
                            Xóa tìm kiếm
                        </a>
                    @endif
                </form>
            </div>
        </section>

        {{-- Kết quả --}}
        <div class="status-result-heading">
            <div>
                <h2>Kết quả tra cứu</h2>
                <p>
                    {{ $requests->count() }} yêu cầu
                    @if ($keyword !== '')
                        phù hợp với "{{ $keyword }}"
                    @else
                        của bạn
                    @endif
                </p>
            </div>
        </div>

        @forelse($requests as $warranty)

            @php
                $item = $warranty->orderItem;
                $product = $item?->product;
                $card = $warranty->card;
                $order = $item?->order;

                $statusLabels = [
                    'requested' => 'Chờ tiếp nhận',
                    'received' => 'Đã tiếp nhận',
                    'processing' => 'Đang xử lý',
                    'repairing' => 'Đang sửa chữa',
                    'completed' => 'Đã hoàn thành',
                    'rejected' => 'Từ chối bảo hành',
                    'cancelled' => 'Đã hủy',
                ];

                $statusLabel = $statusLabels[$warranty->status] ?? $warranty->status;

                $statusClass = match ($warranty->status) {
                    'completed' => 'status-completed',
                    'rejected', 'cancelled' => 'status-cancelled',
                    'processing', 'repairing' => 'status-processing',
                    'received' => 'status-received',
                    default => 'status-pending',
                };

                $progress = match ($warranty->status) {
                    'requested' => 0,
                    'received' => 1,
                    'processing', 'repairing' => 2,
                    'completed' => 3,
                    default => -1,
                };

                $steps = ['Đã gửi yêu cầu', 'Đã tiếp nhận', 'Đang xử lý', 'Hoàn tất'];

                $latestHistory = $warranty->history->sortByDesc('updated_at')->first();

                $historyLabels = [
                    'requested' => 'Đã gửi yêu cầu',
                    'received' => 'Đã tiếp nhận sản phẩm',
                    'processing' => 'Bắt đầu kiểm tra và xử lý',
                    'repairing' => 'Đang sửa chữa sản phẩm',
                    'completed' => 'Đã hoàn tất bảo hành',
                    'rejected' => 'Yêu cầu bị từ chối',
                    'cancelled' => 'Yêu cầu đã bị hủy',
                ];
            @endphp

            <div class="status-result-heading mt-4">
                <div>
                    <h2>Yêu cầu {{ $warranty->request_code }}</h2>
                    <p>
                        Sản phẩm:
                        {{ $product?->name ?? 'Sản phẩm không xác định' }}
                    </p>
                </div>

                <span class="status-pill {{ $statusClass }}">
                    <i class="bi bi-circle-fill"></i>
                    {{ $statusLabel }}
                </span>
            </div>

            <section class="w-panel status-detail mb-4">

                {{-- Thông tin sản phẩm --}}
                <div class="status-product-row">
                    <div class="product-placeholder">
                        <i class="bi bi-phone"></i>
                    </div>

                    <div class="status-product-info">
                        <span class="request-code">
                            MÃ YÊU CẦU: {{ $warranty->request_code }}
                        </span>

                        <h3>
                            {{ $product?->name ?? 'Sản phẩm không xác định' }}
                        </h3>

                        <p>
                            Serial:
                            {{ $card?->serial_no ?? 'Chưa được cấp' }}
                            <br>

                            Đơn hàng:
                            {{ $order?->order_code ?? 'Không có thông tin' }}
                            <br>

                            Số lượng:
                            {{ $item?->quantity ?? 0 }}
                        </p>
                    </div>

                    <div class="status-date">
                        <small>Ngày tiếp nhận</small>
                        <b>
                            {{ $warranty->received_at
                                ? \Carbon\Carbon::parse($warranty->received_at)->format('d/m/Y H:i')
                                : 'Chưa tiếp nhận' }}
                        </b>
                    </div>
                </div>

                {{-- Tiến độ --}}
                @if ($progress >= 0)
                    <div class="status-progress">

                        <div class="progress-line">
                            <span class="progress-line-active" style="width: {{ ($progress / 3) * 100 }}%">
                            </span>
                        </div>

                        @foreach ($steps as $index => $step)
                            <div
                                class="progress-step
                            {{ $index < $progress ? 'done' : '' }}
                            {{ $index === $progress ? 'current' : '' }}">

                                <span class="progress-dot">
                                    @if ($index < $progress)
                                        <i class="bi bi-check-lg"></i>
                                    @elseif($index === $progress)
                                        <i class="bi bi-arrow-repeat"></i>
                                    @else
                                        {{ $index + 1 }}
                                    @endif
                                </span>

                                <b>{{ $step }}</b>

                                <small>
                                    @if ($index === 0)
                                        Đã gửi
                                    @elseif($index === 1 && $warranty->received_at)
                                        {{ \Carbon\Carbon::parse($warranty->received_at)->format('d/m/Y') }}
                                    @elseif($index === $progress)
                                        Đang thực hiện
                                    @elseif($index < $progress)
                                        Đã hoàn thành
                                    @else
                                        Chưa cập nhật
                                    @endif
                                </small>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="status-message">
                        <i class="bi bi-exclamation-circle-fill"></i>
                        <div>
                            <b>{{ $statusLabel }}</b>
                            <p>
                                @if ($warranty->status === 'rejected')
                                    Yêu cầu bảo hành không được chấp nhận.
                                @else
                                    Yêu cầu bảo hành đã kết thúc.
                                @endif
                            </p>
                        </div>
                    </div>
                @endif

                {{-- Thông báo --}}
                <div class="status-message">
                    <i class="bi bi-info-circle-fill"></i>

                    <div>
                        <b>
                            @if ($warranty->status === 'completed')
                                Yêu cầu bảo hành đã hoàn tất
                            @elseif($warranty->status === 'rejected')
                                Yêu cầu bảo hành không được chấp nhận
                            @elseif($warranty->status === 'cancelled')
                                Yêu cầu bảo hành đã bị hủy
                            @elseif($warranty->status === 'requested')
                                Yêu cầu đang chờ Admin tiếp nhận
                            @else
                                Yêu cầu đang được xử lý
                            @endif
                        </b>

                        <p>
                            {{ $warranty->result ?: 'Thông tin tiến độ sẽ được cập nhật khi Admin xử lý yêu cầu.' }}
                        </p>
                    </div>
                </div>

                {{-- Thông tin bổ sung --}}
                <div class="status-meta-grid">
                    <div>
                        <small>Lý do bảo hành</small>
                        <b>{{ $warranty->reason }}</b>
                    </div>

                    <div>
                        <small>Serial sản phẩm</small>
                        <b>{{ $card?->serial_no ?? 'Chưa cấp serial' }}</b>
                    </div>

                    <div>
                        <small>Thời hạn bảo hành</small>
                        <b>
                            @if ($card)
                                {{ \Carbon\Carbon::parse($card->start_date)->format('d/m/Y') }}
                                -
                                {{ \Carbon\Carbon::parse($card->end_date)->format('d/m/Y') }}
                            @else
                                Chưa cấp thẻ bảo hành
                            @endif
                        </b>
                    </div>
                </div>

                {{-- Lịch sử cập nhật từ Admin --}}
                @if ($warranty->history->isNotEmpty())
                    <div class="mt-4">
                        <h3>Lịch sử xử lý</h3>

                        <div class="mt-3">
                            @foreach ($warranty->history->sortByDesc('updated_at') as $history)
                                <div class="mb-3">
                                    <b>
                                        {{ $historyLabels[$history->status] ?? $history->status }}
                                    </b>

                                    <small class="d-block text-muted">
                                        {{ \Carbon\Carbon::parse($history->updated_at)->format('d/m/Y H:i') }}
                                    </small>

                                    @if ($history->note)
                                        <p class="mb-0">{{ $history->note }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

            </section>

        @empty

            <section class="w-panel text-center py-5">
                <i class="bi bi-search fs-1 text-muted"></i>

                <h3 class="mt-3">
                    {{ $keyword !== '' ? 'Không tìm thấy yêu cầu bảo hành' : 'Bạn chưa có yêu cầu bảo hành nào' }}
                </h3>

                <p class="text-muted">
                    @if ($keyword !== '')
                        Vui lòng kiểm tra lại mã yêu cầu hoặc số serial.
                    @else
                        Các yêu cầu bảo hành bạn gửi sẽ được hiển thị tại đây.
                    @endif
                </p>

                @if ($keyword === '')
                    <a href="{{ route('warranty.create') }}" class="w-btn w-btn-primary">
                        <i class="bi bi-plus-lg"></i>
                        Tạo yêu cầu bảo hành
                    </a>
                @endif
            </section>

        @endforelse

        {{-- Thao tác --}}
        <div class="status-bottom-actions">
            <a class="w-btn w-btn-light" href="{{ route('warranty.history') }}">
                <i class="bi bi-clock-history"></i>
                Xem lịch sử bảo hành
            </a>

            <a class="w-btn w-btn-primary" href="{{ route('warranty.create') }}">
                <i class="bi bi-plus-lg"></i>
                Tạo yêu cầu mới
            </a>
        </div>

    </div>
@endsection
