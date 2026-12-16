
@extends('layouts.app')

@section('title', 'Trung tâm thông báo - ElectroTech')

@section('content')
<main class="et-notification-page">
    <div class="et-notification-container">

        {{-- BREADCRUMB --}}
        <nav class="et-notification-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ url('/') }}">Trang chủ</a>
            <i class="bi bi-chevron-right"></i>
            <span>Trung tâm thông báo</span>
        </nav>

        {{-- PAGE HEADER --}}
        <section class="et-notification-header">
            <div class="et-notification-heading">
                <div class="et-notification-heading-icon">
                    <i class="bi bi-bell"></i>
                </div>

                <div>
                    <h1>Thông Báo Của Bạn</h1>
                    <p>
                        Cập nhật trạng thái đơn hàng, ưu đãi và hoạt động tài khoản
                    </p>
                    <p>
                        Bạn có
                        <strong>{{ $unreadCount ?? 0 }}</strong>
                        thông báo chưa đọc.
                    </p>
                </div>
            </div>

            {{-- MARK ALL AS READ --}}
            @if(($unreadCount ?? 0) > 0)
                <form
                    action="{{ route('notifications.readAll') }}"
                    method="POST"
                >
                    @csrf

                    <button
                        type="submit"
                        class="et-notification-read-all"
                    >
                        <i class="bi bi-check2-all"></i>
                        Đánh dấu tất cả đã đọc
                    </button>
                </form>
            @endif

            {{-- FILTER TABS --}}
            <div class="et-notification-tabs" role="tablist">

                <a
                    href="{{ route('notifications.index', ['filter' => 'all']) }}"
                    class="et-notification-tab {{ $filter === 'all' ? 'active' : '' }}"
                    role="tab"
                    aria-selected="{{ $filter === 'all' ? 'true' : 'false' }}"
                >
                    Tất cả
                    <span>{{ $filterCounts['all'] ?? 0 }}</span>
                </a>

                <a
                    href="{{ route('notifications.index', ['filter' => 'order']) }}"
                    class="et-notification-tab {{ $filter === 'order' ? 'active' : '' }}"
                    role="tab"
                    aria-selected="{{ $filter === 'order' ? 'true' : 'false' }}"
                >
                    Cập nhật đơn hàng
                    <span>{{ $filterCounts['order'] ?? 0 }}</span>
                </a>

                <a
                    href="{{ route('notifications.index', ['filter' => 'promotion']) }}"
                    class="et-notification-tab {{ $filter === 'promotion' ? 'active' : '' }}"
                    role="tab"
                    aria-selected="{{ $filter === 'promotion' ? 'true' : 'false' }}"
                >
                    Khuyến mãi &amp; Điểm thưởng
                    <span>{{ $filterCounts['promotion'] ?? 0 }}</span>
                </a>

                <a
                    href="{{ route('notifications.index', ['filter' => 'system']) }}"
                    class="et-notification-tab {{ $filter === 'system' ? 'active' : '' }}"
                    role="tab"
                    aria-selected="{{ $filter === 'system' ? 'true' : 'false' }}"
                >
                    Thông báo hệ thống
                    <span>{{ $filterCounts['system'] ?? 0 }}</span>
                </a>
            </div>
        </section>

        {{-- NOTIFICATION LIST --}}
        <section
            class="et-notification-list"
            id="etNotificationList"
            aria-label="Danh sách thông báo"
        >

            @forelse($notifications as $notification)

                @php
                    $type = $notification->type;

                    $title = match ($type) {
                        'order' => 'Cập nhật đơn hàng',
                        'promotion' => 'Khuyến mãi & Điểm thưởng',
                        'system' => 'Thông báo hệ thống',
                        default => 'Thông báo ElectroTech',
                    };

                    $iconClass = match ($type) {
                        'order' => 'bi-box-seam',
                        'promotion' => 'bi-tag',
                        'system' => 'bi-shield-check',
                        default => 'bi-bell',
                    };

                    $iconTypeClass = match ($type) {
                        'order' => 'order-icon',
                        'promotion' => 'promotion-icon',
                        'system' => 'system-icon',
                        default => '',
                    };

                    $createdAt = $notification->created_at
                        ? \Illuminate\Support\Carbon::parse($notification->created_at)
                        : null;
                @endphp

                <article
                    class="et-notification-item {{ !$notification->is_read ? 'unread' : '' }}"
                    data-category="{{ $type }}"
                >
                    {{-- ICON --}}
                    <div class="et-notification-icon {{ $iconTypeClass }}">
                        <i class="bi {{ $iconClass }}"></i>
                    </div>

                    {{-- CONTENT --}}
                    <div class="et-notification-content">

                        <div class="et-notification-title-row">
                            <h2>{{ $title }}</h2>

                            @if($createdAt)
                                <time datetime="{{ $createdAt->toIso8601String() }}">
                                    {{ $createdAt->format('d/m/Y H:i') }}
                                </time>
                            @endif
                        </div>

                        <p>{{ $notification->content }}</p>

                        {{-- ORDER DETAIL --}}
                        @if($type === 'order' && $notification->order_id)
                            <a
                                href="{{ url('/orders/' . $notification->order_id) }}"
                                class="et-notification-detail"
                            >
                                Xem chi tiết đơn hàng
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        @endif

                        {{-- MARK ONE AS READ --}}
                        @if(!$notification->is_read)
                            <form
                                action="{{ route('notifications.read', $notification->notification_id) }}"
                                method="POST"
                            >
                                @csrf

                                <button
                                    type="submit"
                                    class="et-notification-detail"
                                    style="border: 0; background: transparent; padding: 8px 0; cursor: pointer;"
                                >
                                    <i class="bi bi-check2"></i>
                                    Đánh dấu đã đọc
                                </button>
                            </form>
                        @endif

                    </div>

                    {{-- UNREAD DOT --}}
                    @if(!$notification->is_read)
                        <span
                            class="et-notification-unread-dot"
                            aria-label="Chưa đọc"
                        ></span>
                    @endif
                </article>

            @empty

                {{-- EMPTY STATE --}}
                <div class="et-notification-empty">
                    <div class="et-notification-empty-icon">
                        <i class="bi bi-bell-slash"></i>
                    </div>

                    <h2>Không có thông báo</h2>

                    <p>
                        @if($filter === 'all')
                            Hiện tại bạn chưa có thông báo nào.
                        @else
                            Hiện chưa có thông báo nào thuộc danh mục này.
                        @endif
                    </p>
                </div>

            @endforelse

        </section>

        {{-- PAGINATION --}}
        @if($notifications->hasPages())
            <div class="et-notification-pagination">
                {{ $notifications->links() }}
            </div>
        @endif

    </div>
</main>
@endsection
