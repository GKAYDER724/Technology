<!DOCTYPE html>
<html lang="vi" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'ElectroTech - Siêu Thị Thiết Bị Điện Tử & Công Nghệ Chính Hãng')</title>

    <meta name="description"
        content="Hệ thống bán lẻ thiết bị điện tử, máy tính xách tay, điện thoại thông minh, màn hình gaming chính hãng uy tín số 1 Việt Nam.">

    <meta name="theme-color" content="#f5f7fb" id="themeColorMeta">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Khởi tạo giao diện trước khi hiển thị trang -->
    <script>
        (function() {
            try {
                const savedTheme = localStorage.getItem('electrotech-theme');
                const theme = savedTheme === 'dark' ? 'dark' : 'light';

                document.documentElement.setAttribute('data-theme', theme);

                const themeColor = theme === 'dark' ? '#111827' : '#f5f7fb';
                const meta = document.querySelector('meta[name="theme-color"]');

                if (meta) {
                    meta.setAttribute('content', themeColor);
                }
            } catch (error) {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>

    <!-- Custom Tech E-commerce CSS -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">

    @yield('styles')
</head>

<body class="bg-light">

    {{-- Main Header --}}
    @include('layouts.header')

    {{-- Nút chuyển đổi giao diện sáng / tối --}}
    <button type="button" class="et-theme-toggle" id="etThemeToggle" aria-label="Chuyển sang giao diện tối"
        title="Chuyển giao diện">

        <i class="bi bi-moon-stars-fill" id="etThemeIcon"></i>

        <span id="etThemeText">Giao diện tối</span>
    </button>

    {{-- Main Content Section --}}
    <main class="py-4">
        @yield('content')
    </main>

    {{-- Main Footer --}}
    @include('layouts.footer')


    {{-- Floating Chat --}}
    <style>
        /* =====================================================
   ELECTROTECH - LIGHT / DARK MODE
   ===================================================== */

        :root,
        [data-theme="light"] {
            color-scheme: light;

            --et-bg: #f5f7fb;
            --et-surface: #ffffff;
            --et-surface-secondary: #f8fafc;
            --et-text: #1f2937;
            --et-text-secondary: #64748b;
            --et-border: #e5e7eb;
            --et-shadow: 0 4px 16px rgba(15, 23, 42, .06);
            --et-primary: #2563eb;
        }

        [data-theme="dark"] {
            color-scheme: dark;

            --et-bg: #111827;
            --et-surface: #1f2937;
            --et-surface-secondary: #273449;
            --et-text: #f3f4f6;
            --et-text-secondary: #aab5c5;
            --et-border: #374151;
            --et-shadow: 0 4px 18px rgba(0, 0, 0, .25);
            --et-primary: #60a5fa;
        }

        html[data-theme="light"] body,
        html[data-theme="dark"] body {
            background: var(--et-bg) !important;
            color: var(--et-text);
        }

        [data-theme="dark"] .bg-light {
            background-color: var(--et-bg) !important;
        }

        [data-theme="dark"] .bg-white {
            background-color: var(--et-surface) !important;
        }

        [data-theme="dark"] .text-dark {
            color: var(--et-text) !important;
        }

        [data-theme="dark"] .text-muted {
            color: var(--et-text-secondary) !important;
        }

        [data-theme="dark"] .card,
        [data-theme="dark"] .modal-content,
        [data-theme="dark"] .dropdown-menu,
        [data-theme="dark"] .list-group-item {
            background-color: var(--et-surface);
            color: var(--et-text);
            border-color: var(--et-border);
        }

        [data-theme="dark"] .form-control,
        [data-theme="dark"] .form-select,
        [data-theme="dark"] .input-group-text {
            background-color: var(--et-surface-secondary);
            color: var(--et-text);
            border-color: var(--et-border);
        }

        [data-theme="dark"] .form-control::placeholder {
            color: #9ca3af;
        }

        [data-theme="dark"] .table {
            --bs-table-bg: var(--et-surface);
            --bs-table-color: var(--et-text);
            --bs-table-border-color: var(--et-border);
        }

        [data-theme="dark"] .border {
            border-color: var(--et-border) !important;
        }

        /* Nút chuyển đổi */
        .et-theme-toggle {
            position: fixed;
            left: 22px;
            bottom: 24px;
            z-index: 10050;

            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;

            min-height: 46px;
            padding: 0 16px;

            border: 1px solid var(--et-border);
            border-radius: 999px;

            background: var(--et-surface);
            color: var(--et-text);

            box-shadow: var(--et-shadow);

            font-size: 13px;
            font-weight: 600;

            cursor: pointer;
            transition: all .25s ease;
        }

        .et-theme-toggle i {
            font-size: 17px;
        }

        .et-theme-toggle:hover {
            transform: translateY(-3px);
            border-color: var(--et-primary);
            color: var(--et-primary);
        }

        [data-theme="dark"] .et-theme-toggle {
            background: #273449;
            color: #facc15;
            border-color: #475569;
        }

        @media (max-width: 576px) {
            .et-theme-toggle {
                left: 14px;
                bottom: 16px;
                width: 48px;
                height: 48px;
                min-height: 48px;
                padding: 0;
            }

            .et-theme-toggle span {
                display: none;
            }
        }

        .floating-chat {
            position: fixed;
            right: 25px;
            bottom: 25px;
            background: #0d6efd;
            color: #fff;
            text-decoration: none;
            border-radius: 999px;
            padding: 12px 18px;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, .25);
            z-index: 9999;
            transition: all .3s ease;
            font-weight: 600;
        }

        .floating-chat:hover {
            color: #fff;
            background: #0b5ed7;
            transform: translateY(-3px);
        }

        .chat-icon {
            font-size: 28px;
            line-height: 1;
        }

        .chat-text {
            white-space: nowrap;
        }

        /* Điện thoại */
        @media (max-width: 768px) {
            .floating-chat {
                width: 60px;
                height: 60px;
                padding: 0;
                border-radius: 50%;
                justify-content: center;
            }

            .chat-text {
                display: none;
            }
        }
    </style>


    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Custom Tech E-commerce JS -->
    <script src="{{ asset('js/app.js') }}"></script>


    {{-- Light / Dark Mode --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const toggle = document.getElementById('etThemeToggle');
            const icon = document.getElementById('etThemeIcon');
            const text = document.getElementById('etThemeText');
            const themeColorMeta = document.getElementById('themeColorMeta');

            if (!toggle || !icon || !text) {
                return;
            }

            /**
             * Áp dụng giao diện
             */
            function applyTheme(theme, save = true) {

                theme = theme === 'dark' ? 'dark' : 'light';

                document.documentElement.setAttribute('data-theme', theme);

                if (save) {
                    try {
                        localStorage.setItem('electrotech-theme', theme);
                    } catch (error) {
                        console.warn('Không thể lưu giao diện:', error);
                    }
                }

                if (theme === 'dark') {

                    icon.className = 'bi bi-sun-fill';

                    text.textContent = 'Giao diện sáng';

                    toggle.setAttribute(
                        'aria-label',
                        'Chuyển sang giao diện sáng'
                    );

                    toggle.setAttribute(
                        'title',
                        'Chuyển sang giao diện sáng'
                    );

                    if (themeColorMeta) {
                        themeColorMeta.setAttribute('content', '#111827');
                    }

                } else {

                    icon.className = 'bi bi-moon-stars-fill';

                    text.textContent = 'Giao diện tối';

                    toggle.setAttribute(
                        'aria-label',
                        'Chuyển sang giao diện tối'
                    );

                    toggle.setAttribute(
                        'title',
                        'Chuyển sang giao diện tối'
                    );

                    if (themeColorMeta) {
                        themeColorMeta.setAttribute('content', '#f5f7fb');
                    }
                }
            }

            /**
             * Lấy giao diện hiện tại
             */
            const currentTheme =
                document.documentElement.getAttribute('data-theme') || 'light';

            applyTheme(currentTheme, false);

            /**
             * Sự kiện chuyển đổi giao diện
             */
            toggle.addEventListener('click', function() {

                const current =
                    document.documentElement.getAttribute('data-theme');

                const nextTheme = current === 'dark' ? 'light' : 'dark';

                applyTheme(nextTheme, true);
            });

            /**
             * Đồng bộ giao diện khi thay đổi ở tab khác
             */
            window.addEventListener('storage', function(event) {

                if (event.key === 'electrotech-theme') {
                    applyTheme(event.newValue || 'light', false);
                }

            });

        });
    </script>

    @yield('scripts')
    @stack('scripts')

</body>

</html>
