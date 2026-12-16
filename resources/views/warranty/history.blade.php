
@extends('layouts.app')

@section('title', 'Lịch sử bảo hành - ElectroTech')

@section('content')
<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h2 class="fw-bold mb-1">Lịch sử bảo hành</h2>
            <p class="text-muted mb-0">
                Theo dõi các yêu cầu bảo hành của bạn
            </p>
        </div>

        <a href="{{ route('warranty.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-2"></i>
            Tạo yêu cầu mới
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">

            <div class="d-flex align-items-center mb-4">
                <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-3 me-3">
                    <i class="bi bi-folder2-open fs-4"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-1">Danh sách yêu cầu</h5>
                    <p class="text-muted small mb-0">
                        Tổng số {{ $requests->total() }} yêu cầu bảo hành
                    </p>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="border rounded-3 p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Đang xử lý</span>
                            <i class="bi bi-arrow-repeat text-warning fs-5"></i>
                        </div>
                        <h3 class="fw-bold mt-2 mb-0">
                            {{ $requests->getCollection()->whereIn('status', ['requested', 'processing', 'received', 'repairing'])->count() }}
                        </h3>
                        <small class="text-muted">Trong trang hiện tại</small>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="border rounded-3 p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Đã hoàn thành</span>
                            <i class="bi bi-check-circle-fill text-success fs-5"></i>
                        </div>
                        <h3 class="fw-bold mt-2 mb-0">
                            {{ $requests->getCollection()->where('status', 'completed')->count() }}
                        </h3>
                        <small class="text-muted">Trong trang hiện tại</small>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="border rounded-3 p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Đã từ chối / hủy</span>
                            <i class="bi bi-file-earmark-x text-danger fs-5"></i>
                        </div>
                        <h3 class="fw-bold mt-2 mb-0">
                            {{ $requests->getCollection()->whereIn('status', ['rejected', 'cancelled'])->count() }}
                        </h3>
                        <small class="text-muted">Trong trang hiện tại</small>
                    </div>
                </div>
            </div>

            @if ($requests->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-clipboard-x text-secondary" style="font-size: 3rem;"></i>
                    <h5 class="fw-bold mt-3">Chưa có yêu cầu bảo hành</h5>
                    <p class="text-muted mb-3">
                        Các yêu cầu bảo hành bạn gửi sẽ được hiển thị tại đây.
                    </p>
                    <a href="{{ route('warranty.create') }}" class="btn btn-primary">
                        <i class="bi bi-plus-lg me-2"></i>
                        Tạo yêu cầu bảo hành
                    </a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Mã yêu cầu</th>
                                <th>Sản phẩm</th>
                                <th>Ngày gửi</th>
                                <th>Trạng thái</th>
                                <th class="text-end">Thao tác</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($requests as $item)
                                @php
                                    $statusInfo = match ($item->status) {
                                        'requested' => ['Chờ tiếp nhận', 'warning', 'hourglass-split'],
                                        'processing' => ['Đang xử lý', 'primary', 'arrow-repeat'],
                                        'received' => ['Đã tiếp nhận', 'info', 'inbox'],
                                        'repairing' => ['Đang sửa chữa', 'primary', 'tools'],
                                        'completed' => ['Đã hoàn thành', 'success', 'check-circle-fill'],
                                        'rejected' => ['Từ chối bảo hành', 'danger', 'x-circle-fill'],
                                        'cancelled' => ['Đã hủy', 'secondary', 'file-earmark-x'],
                                        default => [$item->status, 'secondary', 'question-circle'],
                                    };

                                    $product = $item->orderItem?->product;
                                @endphp

                                <tr>
                                    <td>
                                        <span class="fw-semibold">
                                            {{ $item->request_code }}
                                        </span>
                                    </td>

                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-light rounded-3 p-3 me-3">
                                                <i class="bi bi-box-seam fs-4 text-primary"></i>
                                            </div>
                                            <div>
                                                <div class="fw-semibold">
                                                    {{ $product?->name ?? 'Sản phẩm không tồn tại' }}
                                                </div>
                                                <small class="text-muted">
                                                    Số lượng:
                                                    {{ $item->orderItem?->quantity ?? 0 }}
                                                </small>

                                                @if ($item->card?->serial_no)
                                                    <br>
                                                    <small class="text-muted">
                                                        Serial: {{ $item->card->serial_no }}
                                                    </small>
                                                @endif
                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="text-muted">
                                            Chưa ghi nhận
                                        </span>
                                    </td>

                                    <td>
                                        <span class="badge bg-{{ $statusInfo[1] }}-subtle text-{{ $statusInfo[1] }}-emphasis rounded-pill px-3 py-2">
                                            <i class="bi bi-{{ $statusInfo[2] }} me-1"></i>
                                            {{ $statusInfo[0] }}
                                        </span>
                                    </td>

                                    <td class="text-end">
                                        <a href="{{ route('warranty.status') }}"
                                           class="btn btn-sm btn-outline-primary">
                                            Chi tiết
                                            <i class="bi bi-chevron-right ms-1"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-4">
                    <small class="text-muted">
                        Hiển thị {{ $requests->firstItem() }}–{{ $requests->lastItem() }}
                        trong tổng số {{ $requests->total() }} yêu cầu
                    </small>

                    {{ $requests->links() }}
                </div>
            @endif
        </div>
    </div>

    <div class="alert alert-info border-0 rounded-3 mt-4">
        <i class="bi bi-info-circle me-2"></i>
        Nếu cần hỗ trợ thêm về yêu cầu bảo hành, vui lòng liên hệ bộ phận chăm sóc khách hàng.
    </div>
</div>
@endsection
