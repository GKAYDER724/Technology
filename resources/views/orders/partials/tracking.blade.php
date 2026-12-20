{{--
    Hành trình đơn hàng dành cho KHÁCH.
    Cần biến: $order (object từ DB::table('orders')) và $tracking (từ OrderTrackingService::build()).
    Nhúng vào resources/views/orders/show.blade.php bằng:
        @include('orders.partials.tracking', ['order' => $order, 'tracking' => $tracking])
--}}
@php
    $fmt = fn ($date, $format = 'H:i d/m/Y') => $date ? $date->format($format) : null;
    $confirmRoute = \Illuminate\Support\Facades\Route::has('orders.confirmReceived')
        ? route('orders.confirmReceived', $order->order_id)
        : null;
    $warrantyRoute = \Illuminate\Support\Facades\Route::has('warranty.create')
        ? route('warranty.create')
        : null;
@endphp

@once
    <style>
        .ott {
            --ott-ink: #12202f;
            --ott-muted: #5b6b7c;
            --ott-line: #d9e0e8;
            --ott-surface: #f5f7fa;
            --ott-done: #0b7a75;
            --ott-now: #1d4ed8;
            --ott-warn: #b45309;
            --ott-bad: #b42318;
            color: var(--ott-ink);
            background: #fff;
            border: 1px solid var(--ott-line);
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 24px;
            line-height: 1.5;
        }

        .ott *, .ott *::before, .ott *::after { box-sizing: border-box; }

        .ott-head {
            padding: 20px 24px;
            background: var(--ott-surface);
            border-bottom: 1px solid var(--ott-line);
            border-left: 4px solid var(--ott-muted);
        }
        .ott-head[data-tone="success"] { border-left-color: var(--ott-done); }
        .ott-head[data-tone="active"]  { border-left-color: var(--ott-now); }
        .ott-head[data-tone="warning"] { border-left-color: var(--ott-warn); }
        .ott-head[data-tone="danger"]  { border-left-color: var(--ott-bad); }
        .ott-head h2 { margin: 0 0 4px; font-size: 1.25rem; line-height: 1.3; }
        .ott-head p  { margin: 0; color: var(--ott-muted); max-width: 62ch; }

        /* Nhãn vận chuyển */
        .ott-label {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 16px 24px;
            margin: 20px 24px 0;
            padding: 16px 18px;
            border: 1px dashed #b7c2cf;
            border-radius: 8px;
        }
        .ott-label dt { font-size: .85rem; color: var(--ott-muted); margin: 0 0 2px; }
        .ott-label dd { margin: 0; font-weight: 600; word-break: break-word; }
        .ott-label .ott-code {
            font-variant-numeric: tabular-nums;
            letter-spacing: .02em;
        }
        .ott-copy {
            margin-left: 8px;
            padding: 2px 10px;
            font: inherit;
            font-size: .8rem;
            font-weight: 500;
            color: var(--ott-now);
            background: transparent;
            border: 1px solid currentColor;
            border-radius: 999px;
            cursor: pointer;
        }

        /* Thanh tiến trình */
        .ott-steps {
            list-style: none;
            margin: 0;
            padding: 28px 24px 12px;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
        }
        .ott-step {
            position: relative;
            padding-top: 34px;
            text-align: center;
            font-size: .92rem;
        }
        .ott-step::before { /* đường nối tới bước trước */
            content: "";
            position: absolute;
            top: 11px;
            left: -50%;
            width: 100%;
            height: 2px;
            background: var(--ott-line);
            z-index: 0;
        }
        .ott-step:first-child::before { display: none; }
        .ott-step[data-state="done"]::before,
        .ott-step[data-state="current"]::before { background: var(--ott-done); }

        .ott-step::after { /* nút tròn */
            content: "";
            position: absolute;
            top: 0;
            left: 50%;
            width: 24px;
            height: 24px;
            transform: translateX(-50%);
            border: 2px solid var(--ott-line);
            border-radius: 50%;
            background: #fff no-repeat center / 14px;
            z-index: 1;
        }
        .ott-step[data-state="done"]::after {
            background-color: var(--ott-done);
            border-color: var(--ott-done);
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='3.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 12.5l4 4 8-9'/%3E%3C/svg%3E");
        }
        .ott-step[data-state="current"]::after {
            border-color: var(--ott-now);
            box-shadow: 0 0 0 5px rgba(29, 78, 216, .16);
        }
        .ott-step b { display: block; font-weight: 600; }
        .ott-step[data-state="upcoming"] b { color: var(--ott-muted); font-weight: 500; }
        .ott-step time { display: block; font-size: .8rem; color: var(--ott-muted); }
        .ott-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }

        /* Hộp xác nhận nhận hàng */
        .ott-confirm {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin: 12px 24px 0;
            padding: 18px 20px;
            border-radius: 8px;
            background: #eef4ff;
            border: 1px solid #c7d7fb;
        }
        .ott-confirm strong { display: block; font-size: 1.05rem; }
        .ott-confirm p { margin: 4px 0 0; color: var(--ott-muted); max-width: 56ch; font-size: .92rem; }
        .ott-confirm[data-kind="done"] { background: #eaf6f5; border-color: #b6dedb; }
        .ott-confirm[data-kind="blocked"] { background: #fff7ed; border-color: #f3d3a8; }

        .ott-btn {
            appearance: none;
            font: inherit;
            font-weight: 600;
            padding: 11px 22px;
            color: #fff;
            background: var(--ott-now);
            border: 0;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .ott-btn:hover { background: #1a43b9; }
        .ott-btn[disabled] { opacity: .6; cursor: wait; }
        .ott-btn--ghost { color: var(--ott-ink); background: #fff; border: 1px solid var(--ott-line); }
        .ott-btn--ghost:hover { background: var(--ott-surface); }
        .ott-btn--done { background: var(--ott-done); }
        .ott-btn--done:hover { background: #096661; }
        .ott :focus-visible, .ott-dialog :focus-visible { outline: 3px solid #93b4ff; outline-offset: 2px; }

        /* Hộp thoại */
        .ott-dialog {
            width: min(440px, calc(100vw - 32px));
            padding: 24px;
            border: 0;
            border-radius: 12px;
            color: #12202f;
            box-shadow: 0 20px 60px rgba(18, 32, 47, .3);
        }
        .ott-dialog::backdrop { background: rgba(18, 32, 47, .5); }
        .ott-dialog h3 { margin: 0 0 8px; font-size: 1.15rem; }
        .ott-dialog p  { margin: 0 0 8px; color: #5b6b7c; }
        .ott-dialog .ott-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }

        /* Nhật ký hành trình */
        .ott-log-wrap { padding: 20px 24px 24px; }
        .ott-log-wrap h3 { margin: 0 0 12px; font-size: 1rem; }
        .ott-log { list-style: none; margin: 0; padding: 0; }
        .ott-log li {
            position: relative;
            padding: 0 0 16px 22px;
            border-left: 2px solid var(--ott-line);
            margin-left: 5px;
        }
        .ott-log li:last-child { border-left-color: transparent; padding-bottom: 0; }
        .ott-log li::before {
            content: "";
            position: absolute;
            left: -6px;
            top: 5px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: var(--ott-line);
        }
        .ott-log li:first-child::before { background: var(--ott-now); }
        .ott-log li[data-tone="success"]:first-child::before { background: var(--ott-done); }
        .ott-log li[data-tone="danger"]:first-child::before  { background: var(--ott-bad); }
        .ott-log strong { display: block; font-weight: 600; }
        .ott-log span, .ott-log time { display: block; color: var(--ott-muted); font-size: .88rem; }

        /* Đơn đã hủy */
        .ott-cancelled { margin: 20px 24px 0; padding: 16px 18px; border-radius: 8px; background: #fef3f2; border: 1px solid #f7c9c4; }
        .ott-cancelled p { margin: 0; white-space: pre-line; }
        .ott-cancelled p + p { margin-top: 6px; color: var(--ott-muted); font-size: .9rem; }

        @media (max-width: 560px) {
            .ott-head, .ott-log-wrap { padding-left: 16px; padding-right: 16px; }
            .ott-label, .ott-confirm, .ott-cancelled { margin-left: 16px; margin-right: 16px; }
            .ott-steps { grid-template-columns: 1fr; padding: 24px 16px 4px; }
            .ott-step { text-align: left; padding: 0 0 22px 40px; min-height: 24px; }
            .ott-step::before { /* đường nối đi xuống bước kế tiếp */
                left: 11px; top: 24px; bottom: 0; width: 2px; height: auto;
            }
            .ott-step:first-child::before { display: block; }
            .ott-step:last-child::before { display: none; }
            .ott-step[data-state="current"]::before,
            .ott-step[data-state="upcoming"]::before { background: var(--ott-line); }
            .ott-step[data-state="done"]::before { background: var(--ott-done); }
            .ott-step::after { left: 0; transform: none; }
            .ott-confirm { align-items: stretch; }
            .ott-confirm .ott-btn { width: 100%; text-align: center; }
        }
    </style>
@endonce

<section class="ott" aria-labelledby="ott-title-{{ $order->order_id }}">
    <header class="ott-head" data-tone="{{ $tracking['tone'] }}">
        <h2 id="ott-title-{{ $order->order_id }}">{{ $tracking['headline'] }}</h2>
        @if ($tracking['hint'])
            <p>{{ $tracking['hint'] }}</p>
        @endif
    </header>

    {{-- Nhãn vận chuyển: chỉ hiện khi đã bàn giao cho đơn vị vận chuyển --}}
    @if ($tracking['shipping'])
        <dl class="ott-label">
            <div>
                <dt>Đơn vị vận chuyển</dt>
                <dd>{{ $tracking['shipping']['carrier'] }}</dd>
            </div>
            <div>
                <dt>Mã vận đơn</dt>
                <dd>
                    @if ($tracking['shipping']['tracking_code'])
                        <span class="ott-code" id="ott-code-{{ $order->order_id }}">{{ $tracking['shipping']['tracking_code'] }}</span>
                        <button type="button" class="ott-copy" data-ott-copy="ott-code-{{ $order->order_id }}">Sao chép</button>
                    @else
                        Cửa hàng giao trực tiếp
                    @endif
                </dd>
            </div>
            @if ($tracking['shipping']['eta'] && !$tracking['is_completed'])
                <div>
                    <dt>Dự kiến giao</dt>
                    <dd>{{ $fmt($tracking['shipping']['eta'], 'd/m/Y') }}</dd>
                </div>
            @endif
        </dl>
    @endif

    @if ($tracking['is_cancelled'])
        <div class="ott-cancelled">
            <p><strong>Đơn hàng đã hủy.</strong></p>
            @if ($tracking['cancel_reason'])
                <p>Lý do: {{ $tracking['cancel_reason'] }}</p>
            @endif
        </div>
    @else
        <ol class="ott-steps">
            @foreach ($tracking['steps'] as $step)
                <li class="ott-step" data-state="{{ $step['state'] }}" @if ($step['state'] === 'current') aria-current="step" @endif>
                    <b>{{ $step['label'] }}</b>
                    <span class="ott-sr">
                        {{ $step['state'] === 'done' ? 'Đã hoàn thành' : ($step['state'] === 'current' ? 'Đang diễn ra' : 'Chưa tới') }}
                    </span>
                    @if ($step['at'] && $step['state'] !== 'upcoming')
                        <time datetime="{{ $step['at']->toIso8601String() }}">{{ $fmt($step['at']) }}</time>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif

    {{-- Khách xác nhận đã nhận hàng --}}
    @if ($tracking['can_confirm'] && $confirmRoute)
        <div class="ott-confirm">
            <div>
                <strong>Bạn đã nhận được hàng?</strong>
                <p>
                    Hãy kiểm tra sản phẩm rồi bấm xác nhận để hoàn tất đơn. Nếu chưa nhận được hàng
                    hoặc sản phẩm có vấn đề, vui lòng chưa xác nhận và liên hệ cửa hàng.
                </p>
                @if ($tracking['auto_complete_at'])
                    <p>Nếu không phản hồi, đơn sẽ tự hoàn tất vào {{ $fmt($tracking['auto_complete_at'], 'd/m/Y') }}.</p>
                @endif
            </div>
            <button type="button" class="ott-btn" data-ott-open="ott-dialog-{{ $order->order_id }}">Đã nhận hàng</button>
        </div>

        <dialog class="ott-dialog" id="ott-dialog-{{ $order->order_id }}" aria-labelledby="ott-dialog-title-{{ $order->order_id }}">
            <form method="POST" action="{{ $confirmRoute }}" data-ott-form>
                @csrf
                <h3 id="ott-dialog-title-{{ $order->order_id }}">Xác nhận đã nhận hàng</h3>
                <p>
                    Đơn <strong>{{ $order->order_code }}</strong> sẽ chuyển sang
                    “Giao hàng thành công”. Sau bước này bạn không thể hủy đơn nữa.
                </p>
                <div class="ott-actions">
                    <button type="button" class="ott-btn ott-btn--ghost" data-ott-close>Quay lại</button>
                    <button type="submit" class="ott-btn ott-btn--done">Xác nhận đã nhận hàng</button>
                </div>
            </form>
        </dialog>
    @elseif ($tracking['status'] === \App\Enums\OrderStatus::Shipping && $tracking['open_cancellation'])
        <div class="ott-confirm" data-kind="blocked">
            <div>
                <strong>Đang chờ xử lý yêu cầu hủy</strong>
                <p>
                    Bạn đã gửi yêu cầu hủy đơn này. Sau khi ElectroTech phản hồi, nếu đơn không bị hủy
                    bạn sẽ xác nhận nhận hàng được tại đây.
                </p>
            </div>
        </div>
    @elseif ($tracking['is_completed'])
        <div class="ott-confirm" data-kind="done">
            <div>
                <strong>Giao hàng thành công</strong>
                <p>
                    @if ($tracking['completed_at'])
                        Hoàn tất lúc {{ $fmt($tracking['completed_at']) }}.
                    @endif
                    Sản phẩm gặp sự cố? Bạn có thể gửi yêu cầu bảo hành ngay.
                </p>
            </div>
            @if ($warrantyRoute)
                <a class="ott-btn ott-btn--ghost" href="{{ $warrantyRoute }}">Gửi yêu cầu bảo hành</a>
            @endif
        </div>
    @endif

    {{-- Nhật ký hành trình --}}
    @if (count($tracking['events']))
        <div class="ott-log-wrap">
            <h3>Nhật ký hành trình</h3>
            <ol class="ott-log">
                @foreach ($tracking['events'] as $event)
                    <li data-tone="{{ $event['tone'] }}">
                        <strong>{{ $event['title'] }}</strong>
                        @if ($event['detail'])
                            <span>{{ $event['detail'] }}</span>
                        @endif
                        <time datetime="{{ $event['at']->toIso8601String() }}">{{ $fmt($event['at']) }}</time>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif
</section>

@once
    <script>
        (function () {
            document.addEventListener('click', function (e) {
                var open = e.target.closest('[data-ott-open]');
                if (open) {
                    var dialog = document.getElementById(open.getAttribute('data-ott-open'));
                    if (dialog && typeof dialog.showModal === 'function') dialog.showModal();
                    return;
                }

                if (e.target.closest('[data-ott-close]')) {
                    var d = e.target.closest('dialog');
                    if (d) d.close();
                    return;
                }

                var copy = e.target.closest('[data-ott-copy]');
                if (copy) {
                    var node = document.getElementById(copy.getAttribute('data-ott-copy'));
                    if (node && navigator.clipboard) {
                        navigator.clipboard.writeText(node.textContent.trim()).then(function () {
                            var old = copy.textContent;
                            copy.textContent = 'Đã sao chép';
                            setTimeout(function () { copy.textContent = old; }, 1800);
                        });
                    }
                    return;
                }

                // Bấm ra ngoài hộp thoại thì đóng.
                if (e.target.tagName === 'DIALOG' && e.target.classList.contains('ott-dialog')) {
                    e.target.close();
                }
            });

            // Chặn bấm đúp khi gửi xác nhận.
            document.addEventListener('submit', function (e) {
                if (!e.target.matches('[data-ott-form]')) return;
                var btn = e.target.querySelector('button[type="submit"]');
                if (btn) { btn.disabled = true; btn.textContent = 'Đang xác nhận...'; }
            });
        })();
    </script>
@endonce
