
@extends('layouts.app')

@section('title', 'Chi tiết đơn hàng | ElectroTech')

@section('content')
    @php
        $statusLabels = [
            'pending' => 'Chờ xác nhận',
            'processing' => 'Đang xử lý',
            'confirmed' => 'Đã xác nhận',
            'shipping' => 'Đang giao hàng',
            'delivered' => 'Đã giao thành công',
            'completed' => 'Đã giao thành công',
            'cancelled' => 'Đã hủy',
        ];

        $statusClasses = [
            'pending' => 'status-pending',
            'processing' => 'status-processing',
            'confirmed' => 'status-processing',
            'shipping' => 'status-shipping',
            'delivered' => 'status-completed',
            'completed' => 'status-completed',
            'cancelled' => 'status-cancelled',
        ];

        $status = strtolower(trim((string) $order->status));
        $statusText = $statusLabels[$status] ?? ucfirst($status);
        $statusClass = $statusClasses[$status] ?? '';

        $paymentLabels = [
            'cod' => 'Thanh toán khi nhận hàng (COD)',
            'vnpay' => 'VNPay',
            'vietqr' => 'VietQR',
        ];

        $paymentText = $paymentLabels[
            strtolower((string) $order->payment_method)
        ] ?? ($order->payment_method ?: 'Chưa xác định');

        $orderDate = !empty($order->created_at)
            ? \Illuminate\Support\Carbon::parse($order->created_at)->format('d/m/Y H:i')
            : 'Không có thông tin ngày đặt';

        $formatPrice = fn($price) => number_format((float) $price, 0, ',', '.') . '₫';

        $subtotal = $items->sum(function ($item) {
            return (float) $item->unit_price * (int) $item->quantity;
        });
    @endphp

    <div class="order-detail-page">
        <div class="order-container">

            {{-- Breadcrumb --}}
            <nav class="breadcrumb-custom" aria-label="breadcrumb">
                <a href="{{ url('/') }}">Trang chủ</a>
                <span>›</span>
                <a href="{{ route('orders.index') }}">Lịch sử đặt hàng</a>
                <span>›</span>
                <span class="current">
                    Đơn hàng #{{ $order->order_code }}
                </span>
            </nav>

            {{-- Thông tin đơn hàng --}}
            <section class="order-card order-heading">
                <div>
                    <h1 class="order-title">
                        Chi Tiết Đơn Hàng #{{ $order->order_code }}

                        <span class="order-status {{ $statusClass }}">
                            {{ $statusText }}
                        </span>
                    </h1>

                    <div class="order-date">
                        Thời gian đặt hàng:
                        <strong>{{ $orderDate }}</strong>
                    </div>
                </div>

                <div class="d-flex align-items-center flex-wrap gap-2">

                    {{-- Nút xác nhận đã nhận hàng --}}
                    @if ($status === 'shipping')
                        <form
                            action="{{ route('orders.confirmReceived', $order->order_id) }}"
                            method="POST"
                            onsubmit="return confirm('Bạn xác nhận đã nhận đầy đủ sản phẩm của đơn hàng này?');"
                        >
                            @csrf

                            <button
                                type="submit"
                                class="btn btn-success rounded-3 px-3"
                            >
                                <i class="bi bi-check-circle me-2"></i>
                                Xác nhận đã nhận hàng
                            </button>
                        </form>
                    @endif

                    {{-- Nút yêu cầu hủy đơn --}}
                    @if (
                        !in_array(
                            $status,
                            ['delivered', 'completed', 'cancelled', 'canceled', 'returned'],
                            true
                        )
                    )
                        <a
                            href="{{ route('orders.cancel', $order->order_id) }}"
                            class="btn btn-outline-danger rounded-3 px-3"
                        >
                            <i class="bi bi-x-circle me-2"></i>
                            Yêu cầu hủy đơn hàng
                        </a>
                    @endif

                    {{-- Nút quay lại --}}
                    <a href="{{ route('orders.index') }}" class="btn-order-back">
                        <i class="bi bi-arrow-left me-1"></i>
                        Danh sách đơn hàng
                    </a>
                </div>
            </section>

            {{-- Trạng thái đơn hàng --}}
            <section class="order-card tracking-card">
                <div class="tracking-title">
                    <h2 class="section-title">
                        <i class="bi bi-truck"></i>
                        Trạng thái đơn hàng
                    </h2>
                </div>

                <div class="tracking-list">
                    <div class="tracking-step">
                        <span class="tracking-dot"></span>
                        <div>
                            <strong>{{ $statusText }}</strong>
                            <span class="tracking-description">
                                Trạng thái hiện tại của đơn hàng.
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <div class="bottom-grid">

                {{-- Sản phẩm và tổng tiền --}}
                <section class="order-card products-card">
                    <div class="card-heading">
                        <h2 class="section-title">
                            Sản phẩm trong đơn hàng ({{ $items->count() }})
                        </h2>
                    </div>

                    @forelse($items as $item)
                        @php
                            $image = $item->image ?? null;

                            if (
                                $image &&
                                !\Illuminate\Support\Str::startsWith(
                                    $image,
                                    ['http://', 'https://']
                                )
                            ) {
                                $image = asset('storage/' . ltrim($image, '/'));
                            }

                            $lineTotal = (float) $item->unit_price * (int) $item->quantity;
                        @endphp

                        <div class="product-row">
                            <img
                                src="{{ $image ?: asset('images/no-image.png') }}"
                                alt="{{ $item->product_name }}"
                                class="product-image"
                                loading="lazy"
                            >

                            <div class="product-information">
                                <span class="product-name">
                                    {{ $item->product_name }}
                                </span>

                                @if ($item->variant_name)
                                    <div class="product-meta">
                                        Phân loại: {{ $item->variant_name }}
                                    </div>
                                @endif

                                <div class="product-meta">
                                    Đơn giá:
                                    {{ $formatPrice($item->unit_price) }}
                                    × {{ $item->quantity }}
                                </div>
                            </div>

                            <div class="product-price">
                                {{ $formatPrice($lineTotal) }}
                            </div>
                        </div>
                    @empty
                        <p>Đơn hàng chưa có thông tin sản phẩm.</p>
                    @endforelse

                    <div class="order-costs">
                        <div class="cost-line">
                            <span>Tạm tính tiền hàng:</span>
                            <strong>{{ $formatPrice($subtotal) }}</strong>
                        </div>
                    </div>

                    <div class="total-line">
                        <span class="total-label">Tổng thanh toán:</span>
                        <span class="total-price">
                            {{ $formatPrice($order->total_amount) }}
                        </span>
                    </div>
                </section>

                {{-- Thông tin giao hàng và thanh toán --}}
                <aside class="right-column">

                    <section class="order-card side-card">
                        <div class="card-heading">
                            <h2 class="section-title">
                                <i class="bi bi-geo-alt"></i>
                                Địa chỉ giao hàng
                            </h2>
                        </div>

                        <div class="receiver-name">
                            {{ $order->name }}
                        </div>

                        <div class="receiver-phone">
                            <i class="bi bi-telephone"></i>
                            {{ $order->phone }}
                        </div>

                        <div class="receiver-address">
                            {{ $order->address }}
                        </div>
                    </section>

                    <section class="order-card side-card">
                        <div class="card-heading">
                            <h2 class="section-title">
                                <i class="bi bi-credit-card"></i>
                                Phương thức thanh toán
                            </h2>
                        </div>

                        <div class="payment-line">
                            <span class="payment-label">Hình thức:</span>
                            <span class="payment-value">
                                {{ $paymentText }}
                            </span>
                        </div>

                        <div class="payment-line">
                            <span class="payment-label">Trạng thái đơn:</span>
                            <span class="payment-value">
                                {{ $statusText }}
                            </span>
                        </div>
                    </section>

                </aside>
            </div>

        </div>
    </div>
@endsection
