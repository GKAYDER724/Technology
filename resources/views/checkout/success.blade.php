
@extends('layouts.app')

@section('title', 'Đặt hàng thành công - ElectroTech')

@section('content')
<div class="container py-5">
    <div class="text-center mx-auto" style="max-width: 650px;">

        <div class="mb-4">
            <i class="bi bi-check-circle-fill text-success"
               style="font-size: 75px;"></i>
        </div>

        <h2 class="fw-bold mb-3">
            Đặt hàng thành công!
        </h2>

        <p class="text-muted mb-4">
            Cảm ơn bạn đã mua sắm tại ElectroTech.
            Đơn hàng COD của bạn đã được ghi nhận.
        </p>

        <div class="card shadow-sm border-0 text-start mb-4">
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

                <div class="d-flex justify-content-between">
                    <strong>Tổng thanh toán:</strong>

                    <strong class="text-danger">
                        {{ number_format($order->total_amount, 0, ',', '.') }}₫
                    </strong>
                </div>

            </div>
        </div>

        <a href="{{ route('products.index') }}"
           class="btn btn-primary me-2">
            Tiếp tục mua sắm
        </a>

        <a href="{{ url('/orders/' . $order->order_code) }}"
           class="btn btn-outline-secondary">
            Xem đơn hàng
        </a>

    </div>
</div>
@endsection
