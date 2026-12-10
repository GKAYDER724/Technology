
@extends('layouts.app')

@section('title', 'Lịch sử đơn hàng | ElectroTech Vietnam')

@section('content')
@php
    $statusTabs = [
        'all' => 'Tất cả đơn',
        'pending' => 'Chờ xác nhận',
        'processing' => 'Đang xử lý',
        'shipping' => 'Đang giao hàng',
        'completed' => 'Đã giao thành công',
        'cancelled' => 'Đã hủy',
    ];

    $statusLabels = [
        'pending' => 'Chờ xác nhận',
        'processing' => 'Đang xử lý',
        'confirmed' => 'Đã xác nhận',
        'shipping' => 'Đang giao hàng',
        'delivered' => 'Đã giao thành công',
        'completed' => 'Đã giao thành công',
        'cancelled' => 'Đã hủy',
    ];

    $formatPrice = fn($price) => number_format((float) $price, 0, ',', '.') . '₫';

    $statusClass = [
        'pending' => 'status-pending',
        'processing' => 'status-processing',
        'confirmed' => 'status-processing',
        'shipping' => 'status-shipping',
        'delivered' => 'status-completed',
        'completed' => 'status-completed',
        'cancelled' => 'status-cancelled',
    ];

    $statusIcons = [
        'pending' => 'bi-clock',
        'processing' => 'bi-arrow-repeat',
        'confirmed' => 'bi-check-circle',
        'shipping' => 'bi-truck',
        'delivered' => 'bi-check-circle',
        'completed' => 'bi-check-circle',
        'cancelled' => 'bi-x-circle',
    ];
@endphp

<div class="orders-page">

    <nav class="orders-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ url('/') }}">Trang chủ</a>
        <i class="bi bi-chevron-right"></i>
        <span>Lịch sử đơn hàng</span>
    </nav>

    <section class="orders-heading">
        <div class="orders-heading-top">
            <div class="orders-heading-content">
                <h1>Quản Lý &amp; Lịch Sử Đơn Hàng</h1>
                <p>
                    Theo dõi tình trạng đơn, tra cứu đơn hàng
                    và quản lý các giao dịch của bạn.
                </p>
            </div>

            <form
                action="{{ route('orders.index') }}"
                method="GET"
                class="orders-search"
            >
                <input
                    type="hidden"
                    name="status"
                    value="{{ $currentStatus }}"
                >

                <i class="bi bi-search"></i>

                <input
                    type="text"
                    name="keyword"
                    value="{{ $keyword }}"
                    placeholder="Tìm theo mã đơn (ORD-...)"
                    aria-label="Tìm theo mã đơn hàng"
                >

                <button type="submit" aria-label="Tìm kiếm">
                    <i class="bi bi-arrow-right"></i>
                </button>
            </form>
        </div>

        <div class="orders-tabs">
            @foreach($statusTabs as $key => $label)
                <a
                    href="{{ route('orders.index', array_filter([
                        'status' => $key,
                        'keyword' => $keyword,
                    ], fn($value) => $value !== '' && $value !== null)) }}"
                    class="orders-tab {{ $currentStatus === $key ? 'active' : '' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </section>

    <section class="orders-list">

        @forelse($orders as $order)
            @php
                $status = strtolower((string) $order->status);

                $statusText = $statusLabels[$status]
                    ?? ucfirst($status);

                $statusCss = $statusClass[$status] ?? '';
                $statusIcon = $statusIcons[$status] ?? 'bi-circle';

                $orderDate = !empty($order->created_at)
                    ? \Illuminate\Support\Carbon::parse($order->created_at)->format('d/m/Y H:i')
                    : 'Không có thông tin ngày đặt';

                $paymentLabels = [
                    'cod' => 'Thanh toán khi nhận hàng (COD)',
                    'vnpay' => 'VNPay',
                    'vietqr' => 'VietQR',
                ];

                $paymentText = $paymentLabels[strtolower((string) $order->payment_method)]
                    ?? ($order->payment_method ?: 'Chưa xác định');
            @endphp

            <article class="order-card">

                <header class="order-card-header">
                    <div class="order-header-info">
                        <a
                            href="{{ route('orders.show', $order->order_id) }}"
                            class="order-code"
                        >
                            #{{ $order->order_code }}
                        </a>

                        <span class="order-date">
                            Đặt lúc: {{ $orderDate }}
                        </span>
                    </div>

                    <span class="order-status {{ $statusCss }}">
                        <i class="bi {{ $statusIcon }}"></i>
                        {{ $statusText }}
                    </span>
                </header>

                <div class="order-items">
                    @forelse($order->items as $item)
                        @php
                            $image = $item->image ?? null;

                            if ($image && !\Illuminate\Support\Str::startsWith($image, ['http://', 'https://'])) {
                                $image = asset('storage/' . ltrim($image, '/'));
                            }

                            $itemTotal = (float) $item->unit_price * (int) $item->quantity;
                        @endphp

                        <div class="order-item">
                            <div class="order-item-main">
                                <div class="order-item-image">
                                    <img
                                        src="{{ $image ?: asset('images/no-image.png') }}"
                                        alt="{{ $item->product_name }}"
                                        loading="lazy"
                                    >
                                </div>

                                <div class="order-item-info">
                                    <a
                                        href="{{ route('orders.show', $order->order_id) }}"
                                        class="order-item-name"
                                    >
                                        {{ $item->product_name }}
                                    </a>

                                    <p class="order-item-variant">
                                        @if($item->variant_name)
                                            {{ $item->variant_name }} ·
                                        @endif
                                        Số lượng: {{ $item->quantity }}
                                    </p>
                                </div>
                            </div>

                            <div class="order-item-price">
                                {{ $formatPrice($itemTotal) }}
                            </div>
                        </div>
                    @empty
                        <p>Đơn hàng chưa có thông tin sản phẩm.</p>
                    @endforelse
                </div>

                <footer class="order-card-footer">
                    <div class="order-total">
                        <span>Tổng thanh toán:</span>
                        <strong>{{ $formatPrice($order->total_amount) }}</strong>
                        <small>({{ $paymentText }})</small>
                    </div>

                    <div class="order-actions">
                        <a
                            href="{{ route('orders.show', $order->order_id) }}"
                            class="order-detail-btn"
                        >
                            <i class="bi bi-eye"></i>
                            Xem chi tiết
                        </a>
                    </div>
                </footer>

            </article>
        @empty
            <div class="orders-empty">
                <div class="orders-empty-icon">
                    <i class="bi bi-receipt"></i>
                </div>

                <h2>Không tìm thấy đơn hàng</h2>

                <p>
                    Bạn chưa có đơn hàng hoặc không có đơn hàng
                    phù hợp với thông tin tìm kiếm.
                </p>

                <a href="{{ route('orders.index') }}">
                    Xem tất cả đơn hàng
                </a>
            </div>
        @endforelse

    </section>

    @if($orders->hasPages())
        <div class="orders-pagination">
            {{ $orders->links('pagination::bootstrap-5') }}
        </div>
    @endif

</div>
@endsection
