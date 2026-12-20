{{--
    Huy hiệu trạng thái đơn hàng cho khách.
    Dùng:  @include('orders.partials.status-badge', ['status' => $order->status])
--}}
@php
    $enum = \App\Enums\OrderStatus::fromValue($status);
    $tone = $enum?->tone() ?? 'muted';
    $label = $enum?->customerLabel() ?? ($status ?: 'Không xác định');
@endphp

@once
    <style>
        .ot-badge {
            display: inline-block;
            padding: 3px 12px;
            font-size: .82rem;
            font-weight: 600;
            line-height: 1.5;
            border-radius: 999px;
            white-space: nowrap;
            color: #3b4856;
            background: #eceff3;
        }
        .ot-badge[data-tone="success"] { color: #08595a; background: #dff3f1; }
        .ot-badge[data-tone="active"]  { color: #1a3fa8; background: #e3ecff; }
        .ot-badge[data-tone="warning"] { color: #8a4a06; background: #fdecd3; }
        .ot-badge[data-tone="danger"]  { color: #912018; background: #fde4e1; }
    </style>
@endonce

<span class="ot-badge" data-tone="{{ $tone }}">{{ $label }}</span>
