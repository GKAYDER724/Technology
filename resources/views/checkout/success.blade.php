
@extends('layouts.app')

@section('title', 'Đặt hàng thành công - ElectroTech')

@section('content')

<style>
/* =========================================
   ELECTROTECH - ORDER SUCCESS PAGE
========================================= */

.order-success-page {
    padding: 65px 0;
}

.order-success-page .order-success-icon {
    width: 108px;
    height: 108px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 25px;
    border-radius: 50%;
    background: linear-gradient(145deg, #e8fff2, #d1fae5);
    box-shadow: 0 10px 30px rgba(22, 163, 74, 0.12);
}

.order-success-page .order-success-icon i {
    font-size: 58px;
    color: #16a34a;
    line-height: 1;
}

.order-success-page h2 {
    color: #172554;
    font-size: 30px;
    font-weight: 800;
    letter-spacing: -0.6px;
}

.order-success-page .success-description {
    color: #64748b;
    font-size: 15px;
    line-height: 1.7;
}

.order-success-page .order-success-card {
    overflow: hidden;
    border: 1px solid #e8edf5 !important;
    border-radius: 18px;
    background: #fff;
    box-shadow: 0 12px 35px rgba(15, 23, 42, 0.07) !important;
}

.order-success-page .order-success-card .card-body {
    padding: 28px !important;
}

.order-success-page .order-success-card h5 {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 22px !important;
    color: #172554;
    font-size: 19px;
    font-weight: 750;
}

.order-success-page .order-success-card h5::before {
    content: "\f290";
    font-family: "bootstrap-icons";
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    border-radius: 10px;
    color: #2563eb;
    background: #eff6ff;
    font-size: 17px;
}

.order-success-page .order-success-card p {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    margin-bottom: 15px;
    color: #475569;
    font-size: 14px;
    line-height: 1.65;
    overflow-wrap: anywhere;
}

.order-success-page .order-success-card p strong {
    min-width: 145px;
    color: #334155;
    font-weight: 650;
}

.order-success-page .order-success-card .badge {
    padding: 7px 12px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 650;
    background: #fff7e6 !important;
    color: #b45309 !important;
}

.order-success-page .order-success-card hr {
    margin: 22px 0;
    border-color: #e9eef5;
    opacity: 1;
}

.order-success-page .order-success-card .d-flex strong:first-child {
    color: #334155;
    font-size: 15px;
}

.order-success-page .order-success-card .d-flex strong.text-danger {
    color: #dc2626 !important;
    font-size: 22px;
    font-weight: 800;
}

.order-success-page .btn {
    min-height: 46px;
    padding: 11px 22px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 650;
    transition: all 0.25s ease;
}

.order-success-page .btn-primary {
    border-color: #2563eb;
    background: linear-gradient(135deg, #2563eb, #1d4ed8);
    box-shadow: 0 5px 14px rgba(37, 99, 235, 0.2);
}

.order-success-page .btn-primary:hover {
    transform: translateY(-2px);
    background: linear-gradient(135deg, #1d4ed8, #1e40af);
    box-shadow: 0 8px 18px rgba(37, 99, 235, 0.25);
}

.order-success-page .btn-outline-secondary {
    border-color: #cbd5e1;
    color: #475569;
    background: #fff;
}

.order-success-page .btn-outline-secondary:hover {
    transform: translateY(-2px);
    border-color: #2563eb;
    color: #2563eb;
    background: #eff6ff;
}

/* Responsive */
@media (max-width: 575.98px) {
    .order-success-page {
        padding: 40px 0;
    }

    .order-success-page .order-success-icon {
        width: 88px;
        height: 88px;
    }

    .order-success-page .order-success-icon i {
        font-size: 48px;
    }

    .order-success-page h2 {
        font-size: 24px;
    }

    .order-success-page .order-success-card .card-body {
        padding: 20px !important;
    }

    .order-success-page .order-success-card p {
        flex-direction: column;
        gap: 3px;
        margin-bottom: 16px;
    }

    .order-success-page .order-success-card p strong {
        min-width: auto;
    }

    .order-success-page .order-success-card .d-flex strong.text-danger {
        font-size: 19px;
    }

    .order-success-page .btn {
        width: 100%;
        margin: 0 0 10px !important;
    }
}
</style>

<div class="container py-5 order-success-page">
    <div class="text-center mx-auto" style="max-width: 650px;">

        {{-- Icon thành công --}}
        <div class="order-success-icon">
            <i class="bi bi-check-circle-fill"></i>
        </div>

        <h2 class="fw-bold mb-3">
            Đặt hàng thành công!
        </h2>

        <p class="success-description mb-4">
            Cảm ơn bạn đã mua sắm tại ElectroTech.
            Đơn hàng COD của bạn đã được ghi nhận.
        </p>

        {{-- Thông tin đơn hàng --}}
        <div class="card shadow-sm border-0 text-start mb-4 order-success-card">
            <div class="card-body p-4">

                <h5 class="fw-bold mb-3">
                    Thông tin đơn hàng
                </h5>

                <p>
                    <strong>Mã đơn hàng:</strong>
                    {{ $order->order_code }}
                </p>

                <p>
                    <strong>Người nhận:</strong>
                    {{ $order->name }}
                </p>

                <p>
                    <strong>Số điện thoại:</strong>
                    {{ $order->phone }}
                </p>

                <p>
                    <strong>Địa chỉ:</strong>
                    {{ $order->address }}
                </p>

                <p>
                    <strong>Phương thức:</strong>
                    Thanh toán khi nhận hàng (COD)
                </p>

                <p>
                    <strong>Trạng thái đơn hàng:</strong>
                    <span class="badge bg-warning text-dark">
                        Chờ xử lý
                    </span>
                </p>

                <hr>

                <div class="d-flex justify-content-between align-items-center">
                    <strong>Tổng thanh toán:</strong>

                    <strong class="text-danger">
                        {{ number_format($order->total_amount, 0, ',', '.') }}₫
                    </strong>
                </div>

            </div>
        </div>

        {{-- Nút thao tác --}}
        <div class="order-success-actions">
            <a href="{{ route('products.index') }}"
               class="btn btn-primary me-2">
                <i class="bi bi-cart-plus me-1"></i>
                Tiếp tục mua sắm
            </a>

            <a href="{{ url('/orders/' . $order->order_code) }}"
               class="btn btn-outline-secondary">
                <i class="bi bi-receipt me-1"></i>
                Xem đơn hàng
            </a>
        </div>

    </div>
</div>

@endsection
