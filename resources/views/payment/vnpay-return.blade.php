<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kết quả thanh toán - ElectroTech</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="card shadow-sm mx-auto" style="max-width: 600px;">
            <div class="card-body text-center p-4 p-md-5">

                @if ($status === 'paid')
                    <div class="text-success mb-3">
                        <i class="bi bi-check-circle-fill" style="font-size: 64px;"></i>
                    </div>
                    <h3 class="text-success">Thanh toán thành công</h3>

                @elseif ($status === 'stock_issue')
                    <div class="text-warning mb-3">
                        <i class="bi bi-exclamation-triangle-fill" style="font-size: 64px;"></i>
                    </div>
                    <h3 class="text-warning">Đơn hàng cần được kiểm tra</h3>

                @elseif ($status === 'failed')
                    <div class="text-danger mb-3">
                        <i class="bi bi-x-circle-fill" style="font-size: 64px;"></i>
                    </div>
                    <h3 class="text-danger">Thanh toán không thành công</h3>

                @elseif ($status === 'pending')
                    <div class="text-primary mb-3">
                        <i class="bi bi-clock-history" style="font-size: 64px;"></i>
                    </div>
                    <h3 class="text-primary">Đang xác minh thanh toán</h3>

                @else
                    <div class="text-danger mb-3">
                        <i class="bi bi-exclamation-circle-fill" style="font-size: 64px;"></i>
                    </div>
                    <h3 class="text-danger">Không xác minh được giao dịch</h3>
                @endif

                <p class="text-muted mt-3">{{ $message }}</p>

                @if ($order)
                    <div class="bg-light rounded p-3 my-4 text-start">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Mã đơn hàng</span>
                            <strong>{{ $order->order_code }}</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Tổng tiền</span>
                            <strong>{{ number_format((float) $order->total_amount, 0, ',', '.') }}₫</strong>
                        </div>
                    </div>
                @endif

                <a href="{{ url('/') }}" class="btn btn-primary px-4">
                    Về trang chủ
                </a>
            </div>
        </div>
    </div>
</body>
</html>
