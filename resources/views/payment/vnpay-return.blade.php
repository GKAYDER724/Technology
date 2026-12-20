<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kết quả thanh toán</title>
    @php
        $themes = [
            'paid' => ['#16a34a', '#dcfce7', 'Thanh toán thành công', 'M5 13l4 4L19 7'],
            'stock_issue' => ['#d97706', '#fef3c7', 'Đã nhận thanh toán', 'M12 8v5m0 3h.01'],
            'failed' => ['#dc2626', '#fee2e2', 'Thanh toán không thành công', 'M6 6l12 12M18 6L6 18'],
            'pending' => ['#2563eb', '#dbeafe', 'Đang xác minh thanh toán', 'M12 7v5l3 2'],
            'invalid' => ['#6b7280', '#f3f4f6', 'Không thể xác minh giao dịch', 'M12 8v5m0 3h.01'],
        ];
        [$color, $soft, $title, $icon] = $themes[$status] ?? $themes['invalid'];
        $orderCode = $order->order_code ?? ($order->order_id ?? null);
    @endphp
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: linear-gradient(135deg, {{ $soft }}, #f8fafc 60%);
            font-family: -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #111827;
        }

        .card {
            width: 100%;
            max-width: 440px;
            background: #fff;
            border-radius: 20px;
            padding: 40px 32px 32px;
            text-align: center;
            box-shadow: 0 20px 45px rgba(15, 23, 42, .10);
        }

        .badge {
            width: 84px;
            height: 84px;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: {{ $soft }};
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .badge svg {
            width: 42px;
            height: 42px;
            stroke: {{ $color }};
            fill: none;
            stroke-width: 2.6;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        h1 {
            margin: 0 0 8px;
            font-size: 22px;
            color: {{ $color }};
        }

        .msg {
            margin: 0 0 24px;
            color: #6b7280;
            font-size: 15px;
            line-height: 1.5;
        }

        .info {
            background: #f9fafb;
            border: 1px dashed #e5e7eb;
            border-radius: 14px;
            padding: 6px 18px;
            margin-bottom: 28px;
            text-align: left;
        }

        .row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 0;
            font-size: 14px;
        }

        .row+.row {
            border-top: 1px solid #eef0f3;
        }

        .row span {
            color: #6b7280;
        }

        .row strong {
            text-align: right;
            word-break: break-all;
        }

        .amount {
            color: {{ $color }};
            font-size: 16px;
        }

        .actions {
            display: flex;
            gap: 10px;
        }

        .btn {
            flex: 1;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            transition: .15s;
        }

        .btn-primary {
            background: {{ $color }};
            color: #fff;
        }

        .btn-primary:hover {
            filter: brightness(.92);
        }

        .btn-ghost {
            background: #f3f4f6;
            color: #374151;
        }

        .btn-ghost:hover {
            background: #e5e7eb;
        }
    </style>
</head>

<body>
    <div class="card">
        <div class="badge">
            <svg viewBox="0 0 24 24">
                @if ($status === 'pending')
                    <circle cx="12" cy="12" r="9"></circle>
                @endif
                <path d="{{ $icon }}"></path>
            </svg>
        </div>

        <h1>{{ $title }}</h1>
        <p class="msg">{{ $message }}</p>

        @if ($order)
            <div class="info">
                @if ($orderCode)
                    <div class="row"><span>Mã đơn hàng</span><strong>{{ $orderCode }}</strong></div>
                @endif
                <div class="row">
                    <span>Tổng tiền</span>
                    <strong class="amount">{{ number_format((float) $order->total_amount, 0, ',', '.') }}₫</strong>
                </div>
                <div class="row"><span>Phương thức</span><strong>VNPay</strong></div>
            </div>
        @endif

        <div class="actions">
            @if ($status === 'failed' || $status === 'invalid')
                <a class="btn btn-ghost" href="{{ url('/') }}">Về trang chủ</a>
                <a class="btn btn-primary" href="http://127.0.0.1:8000/orders">Xem đơn hàng</a>
            @elseif ($status === 'pending')
                <a class="btn btn-ghost" href="{{ url('/') }}">Về trang chủ</a>
                <a class="btn btn-primary" href="javascript:location.reload()">Tải lại</a>
            @else
                <a class="btn btn-ghost" href="{{ url('/') }}">Về trang chủ</a>
                <a class="btn btn-primary" href="http://127.0.0.1:8000/orders">Xem đơn hàng</a>
            @endif
        </div>
    </div>
</body>

</html>
