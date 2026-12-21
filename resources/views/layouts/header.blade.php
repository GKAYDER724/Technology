<header class="et-header">
    {{-- Thanh thông tin trên cùng --}}
    <div class="et-topbar">
        <div class="et-container et-topbar-inner">
            <div class="et-topbar-left">
                <span><i class="bi bi-shield-check"></i> 100% Thiết Bị Chính Hãng VN/A</span>
                <span class="et-top-divider">|</span>
                <span><i class="bi bi-truck"></i> Giao Hỏa Tốc 2 giờ nội thành</span>
            </div>

            <div class="et-topbar-right">
                <span><i class="bi bi-telephone"></i> Hotline: 1800.6868 (Miễn phí)</span>
            </div>
        </div>
    </div>

    {{-- Header chính --}}
    <div class="et-main-header">
        <div class="et-container et-main-header-inner">
            {{-- Nút mở menu mobile --}}
            <button type="button" class="et-mobile-menu-toggle" id="etMobileMenuToggle" aria-label="Mở menu"
                aria-expanded="false" aria-controls="etMobileDrawer">
                <i class="bi bi-list"></i>
            </button>
            <a href="{{ url('/') }}" class="et-logo">
                <span class="et-logo-icon">
                    <i class="bi bi-cpu"></i>
                </span>
                <span class="et-logo-text">
                    <strong>Electro<span>Tech</span></strong>
                    <small>ELECTRONICS STORE</small>
                </span>
            </a>
            <span class="et-mobile-placeholder" id="etSearchPlaceholder"></span>
            <div class="et-search-wrapper">
                <form action="{{ url('/products') }}" method="GET" class="et-search" id="etSearchForm">
                    <i class="bi bi-search"></i>

                    <input type="search" name="search" id="etSearchInput" placeholder="Tìm iPhone, MacBook, Sony..."
                        aria-label="Tìm kiếm sản phẩm" autocomplete="off">

                    <button type="submit">Tìm kiếm</button>
                </form>

                <div class="et-search-suggestions" id="etSearchSuggestions">
                    <div class="et-search-message">
                        Nhập ít nhất 2 ký tự để tìm sản phẩm.
                    </div>
                </div>
            </div>

            @php
                $headerNotifications = collect();
                $headerUnreadCount = 0;

                if (Auth::check()) {
                    $headerNotifications = \Illuminate\Support\Facades\DB::table('notifications')
                        ->where('user_id', Auth::id())
                        ->orderByDesc('created_at')
                        ->orderByDesc('notification_id')
                        ->limit(5)
                        ->get();

                    $headerUnreadCount = \Illuminate\Support\Facades\DB::table('notifications')
                        ->where('user_id', Auth::id())
                        ->where('is_read', 0)
                        ->count();
                }
            @endphp
            <span class="et-mobile-placeholder" id="etNotificationPlaceholder"></span>
            <div class="et-notification-wrapper" id="etNotificationWrapper">

                <button type="button" class="et-header-icon et-notification-toggle" id="etNotificationToggle"
                    aria-label="Thông báo" aria-expanded="false" aria-controls="etNotificationDropdown">
                    <i class="bi bi-bell"></i>

                    @if ($headerUnreadCount > 0)
                        <span class="et-notification-dot" id="etNotificationCount">
                            {{ $headerUnreadCount > 99 ? '99+' : $headerUnreadCount }}
                        </span>
                    @endif
                </button>

                <div class="et-notification-dropdown" id="etNotificationDropdown">

                    <div class="et-notification-header">
                        <div>
                            <strong>Thông báo</strong>
                            <span>
                                {{ $headerUnreadCount > 0 ? $headerUnreadCount . ' thông báo chưa đọc' : 'Bạn đã xem tất cả thông báo' }}
                            </span>
                        </div>

                        <i class="bi bi-bell-fill"></i>
                    </div>

                    <div class="et-notification-list">

                        @forelse ($headerNotifications as $notification)
                            @php
                                $notificationType = strtolower((string) $notification->type);

                                $notificationIcons = [
                                    'order_delivered' => ['bi-check-circle-fill', 'success'],
                                    'order_processing' => ['bi-box-seam', 'primary'],
                                    'order_cancelled' => ['bi-x-circle-fill', 'danger'],
                                    'promotion' => ['bi-gift-fill', 'warning'],
                                ];

                                $notificationIcon = $notificationIcons[$notificationType] ?? [
                                    'bi-bell-fill',
                                    'primary',
                                ];

                                $notificationUrl = $notification->order_id
                                    ? route('orders.show', $notification->order_id)
                                    : url('/notifications');

                                $notificationTime = !empty($notification->created_at)
                                    ? \Illuminate\Support\Carbon::parse($notification->created_at)->diffForHumans()
                                    : 'Thông báo ElectroTech';
                            @endphp

                            <div class="et-notification-item {{ !$notification->is_read ? 'is-unread' : '' }}">

                                <a href="{{ $notificationUrl }}" class="et-notification-item-link">
                                    <span class="et-notification-item-icon {{ $notificationIcon[1] }}">
                                        <i class="bi {{ $notificationIcon[0] }}"></i>
                                    </span>

                                    <span class="et-notification-item-content">
                                        <strong>
                                            {{ $notification->content }}
                                        </strong>

                                        <small>
                                            <i class="bi bi-clock"></i>
                                            {{ $notificationTime }}
                                        </small>
                                    </span>

                                    @if (!$notification->is_read)
                                        <span class="et-notification-unread-dot"></span>
                                    @endif
                                </a>

                                @if (!$notification->is_read)
                                    <form action="{{ route('notifications.read', $notification->notification_id) }}"
                                        method="POST" class="et-notification-read-form">
                                        @csrf
                                        <button type="submit" title="Đánh dấu đã đọc">
                                            <i class="bi bi-check2"></i>
                                        </button>
                                    </form>
                                @endif

                            </div>
                        @empty
                            <div class="et-notification-empty">
                                <span>
                                    <i class="bi bi-bell-slash"></i>
                                </span>
                                <strong>Chưa có thông báo</strong>
                                <small>Các thông báo mới sẽ xuất hiện tại đây.</small>
                            </div>
                        @endforelse

                    </div>

                    <div class="et-notification-footer">

                        @if ($headerUnreadCount > 0)
                            <form action="{{ route('notifications.readAll') }}" method="POST">
                                @csrf
                                <button type="submit" class="et-notification-read-all">
                                    <i class="bi bi-check2-all"></i>
                                    Đánh dấu tất cả đã đọc
                                </button>
                            </form>
                        @endif

                        <a href="{{ url('/notifications') }}" class="et-notification-view-all">
                            Xem tất cả thông báo
                            <i class="bi bi-arrow-right"></i>
                        </a>

                    </div>

                </div>
            </div>

            @php
                $headerCartCount = 0;

                if (Auth::check()) {
                    $headerCartCount = (int) \Illuminate\Support\Facades\DB::table('carts as c')
                        ->leftJoin('cart_items as ci', 'ci.cart_id', '=', 'c.cart_id')
                        ->where('c.user_id', Auth::id())
                        ->sum('ci.quantity');
                }
            @endphp

            <a href="{{ url('/cart') }}" class="et-cart">
                <i class="bi bi-cart3"></i>
                <span>Giỏ hàng</span>

                <b class="et-cart-count" id="etCartCount"
                    @if ($headerCartCount <= 0) style="display: none;" @endif>
                    {{ $headerCartCount > 99 ? '99+' : $headerCartCount }}
                </b>
            </a>

            <span class="et-mobile-placeholder" id="etAccountPlaceholder"></span>
            <div class="et-account-wrapper">
                @auth
                    {{-- ĐÃ ĐĂNG NHẬP --}}
                    @php
                        $user = Auth::user();

                        $nameParts = preg_split('/\s+/u', trim($user->fullname ?? 'User'));

                        $firstName = $nameParts[0] ?? 'U';
                        $lastName = count($nameParts) > 1 ? end($nameParts) : '';

                        $avatarInitials = mb_strtoupper(
                            mb_substr($firstName, 0, 1) . ($lastName ? mb_substr($lastName, 0, 1) : ''),
                        );

                        $avatarColors = [
                            ['#DBEAFE', '#1D4ED8'],
                            ['#FCE7F3', '#BE185D'],
                            ['#DCFCE7', '#15803D'],
                            ['#EDE9FE', '#6D28D9'],
                            ['#FEF3C7', '#B45309'],
                            ['#CFFAFE', '#0E7490'],
                            ['#FFE4E6', '#BE123C'],
                        ];

                        $avatarColorIndex =
                            crc32(mb_strtolower(trim($user->fullname ?? 'User'))) % count($avatarColors);

                        $avatarBackground = $avatarColors[$avatarColorIndex][0];
                        $avatarForeground = $avatarColors[$avatarColorIndex][1];
                    @endphp

                    <button type="button" class="et-account" id="etAccountToggle" aria-expanded="false"
                        aria-controls="etAccountDropdown">

                        <span class="et-avatar et-avatar-generated"
                            style="--avatar-bg: {{ $avatarBackground }};
                                    --avatar-color: {{ $avatarForeground }};">

                            {{ $avatarInitials }}

                            <span class="et-avatar-status"></span>
                        </span>

                        <span class="et-account-text">
                            <strong>{{ $user->fullname }}</strong>
                            <small>Tech VIP</small>
                        </span>

                        <i class="bi bi-chevron-down et-account-chevron"></i>
                    </button>

                    <div class="et-account-dropdown" id="etAccountDropdown">

                        <div class="et-dropdown-profile">
                            <strong>{{ $user->fullname }}</strong>
                            <span>{{ $user->email }}</span>

                            <div class="et-vip-info">
                                <span>Tech VIP</span>
                                <strong>1.250 điểm</strong>
                            </div>
                        </div>

                        <div class="et-dropdown-links">

                            {{-- Thông tin tài khoản --}}
                            <a href="{{ url('/account/profile') }}">
                                <i class="bi bi-person"></i>
                                <span>Thông tin tài khoản</span>
                            </a>

                            {{-- Quản lý đơn hàng --}}
                            <a href="{{ url('/orders') }}">
                                <i class="bi bi-box-seam"></i>
                                <span>Quản lý đơn hàng</span>
                            </a>

                            {{-- Quản lý bảo hành --}}
                            <a href="{{ route('warranty.index') }}">
                                <i class="bi bi-shield-check"></i>
                                <span>Quản lý bảo hành</span>
                            </a>

                            {{-- Thông báo --}}
                            <a href="{{ url('/notifications') }}">
                                <i class="bi bi-bell"></i>
                                <span>Thông báo</span>
                            </a>

                        </div>

                        {{-- Đăng xuất --}}
                        <div class="et-dropdown-logout">
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf

                                <button type="submit" class="et-logout-btn">
                                    <i class="bi bi-box-arrow-right"></i>
                                    <span>Đăng xuất</span>
                                </button>
                            </form>
                        </div>


                    </div>
                @else
                    {{-- CHƯA ĐĂNG NHẬP --}}
                    <div class="et-account">
                        <span class="et-avatar">
                            <i class="bi bi-person-fill"></i>
                        </span>

                        <span class="et-account-text">
                            <a href="{{ url('/login') }}">
                                <strong>Đăng nhập</strong>
                            </a>
                            <small>
                                <a href="{{ url('/register') }}">Đăng ký tài khoản</a>
                            </small>
                        </span>
                    </div>

                @endauth

            </div>
        </div>
    </div>

    {{-- MOBILE DRAWER --}}
    <div class="et-mobile-overlay" id="etMobileOverlay"></div>

    <aside class="et-mobile-drawer" id="etMobileDrawer" aria-hidden="true">

        <div class="et-mobile-drawer-header">
            <a href="{{ url('/') }}" class="et-logo">
                <span class="et-logo-icon">
                    <i class="bi bi-cpu"></i>
                </span>

                <span class="et-logo-text">
                    <strong>Electro<span>Tech</span></strong>
                    <small>ELECTRONICS STORE</small>
                </span>
            </a>

            <button type="button" class="et-mobile-drawer-close" id="etMobileDrawerClose" aria-label="Đóng menu">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="et-mobile-drawer-body">

            {{-- Khu vực tìm kiếm --}}
            <div class="et-mobile-drawer-section">
                <div id="etMobileSearchSlot"></div>
            </div>

            {{-- Thông báo --}}
            <div class="et-mobile-drawer-section">
                <div class="et-mobile-section-heading">
                    <i class="bi bi-bell"></i>
                    <span>Thông báo</span>
                </div>

                <div id="etMobileNotificationSlot"></div>
            </div>

            {{-- Tài khoản --}}
            <div class="et-mobile-drawer-section">
                <div class="et-mobile-section-heading">
                    <i class="bi bi-person-circle"></i>
                    <span>Tài khoản</span>
                </div>

                <div id="etMobileAccountSlot"></div>
            </div>

            {{-- Danh mục --}}
            <div class="et-mobile-drawer-section et-mobile-category-section">
                <div class="et-mobile-section-heading">
                    <i class="bi bi-grid"></i>
                    <span>Danh mục sản phẩm</span>
                </div>

                <div id="etMobileCategorySlot"></div>
            </div>

            {{-- Liên kết nhanh --}}
            <div class="et-mobile-drawer-section et-mobile-quick-links">

                <a href="{{ url('/products') }}">
                    <i class="bi bi-grid-3x3-gap"></i>
                    <span>Tất cả sản phẩm</span>
                    <i class="bi bi-chevron-right"></i>
                </a>

                <a href="{{ url('/orders') }}">
                    <i class="bi bi-box-seam"></i>
                    <span>Đơn hàng của tôi</span>
                    <i class="bi bi-chevron-right"></i>
                </a>

                <a href="{{ url('/cart') }}">
                    <i class="bi bi-cart3"></i>
                    <span>Giỏ hàng</span>
                    <i class="bi bi-chevron-right"></i>
                </a>

            </div>

            <div class="et-mobile-drawer-footer">
                <i class="bi bi-shield-check"></i>
                ElectroTech - Thiết bị công nghệ chính hãng
            </div>

        </div>
    </aside>
    {{-- Thanh danh mục --}}
    <nav class="et-category-nav">
        <div class="et-container et-category-inner" id="categoryMenu">

            <a href="/products">Tất cả sản phẩm</a>

            {{-- Danh sách danh mục --}}
            @foreach ($categories as $category)
                <a href="{{ url('/products?category=' . $category->category_id) }}"
                    class="category-nav-item {{ $loop->iteration > 6 ? 'category-hidden' : '' }}">
                    {{ $category->name }}
                </a>
            @endforeach

            {{-- Nút xem thêm / thu gọn --}}
            @if ($categories->count() > 6)
                <button type="button" id="toggleCategories" class="et-nav-category-toggle">
                    Xem thêm <i class="bi bi-chevron-down"></i>
                </button>
            @endif

            <div class="et-nav-spacer"></div>

            <a href="/products" class="et-nav-active">Tất cả sản phẩm</a>
            <a href="/orders">Đơn hàng của tôi</a>

        </div>
    </nav>

    {{-- JavaScript mở rộng danh mục --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            /* =====================================================
               1. MOBILE DRAWER - DI CHUYỂN PHẦN TỬ, KHÔNG NHÂN BẢN
            ===================================================== */

            const drawer = document.getElementById('etMobileDrawer');
            const overlay = document.getElementById('etMobileOverlay');
            const openButton = document.getElementById('etMobileMenuToggle');
            const closeButton = document.getElementById('etMobileDrawerClose');

            const mobileMedia = window.matchMedia('(max-width: 767.98px)');

            const movableElements = [{
                    element: document.querySelector('.et-search-wrapper'),
                    placeholder: document.getElementById('etSearchPlaceholder'),
                    slot: document.getElementById('etMobileSearchSlot')
                },
                {
                    element: document.getElementById('etNotificationWrapper'),
                    placeholder: document.getElementById('etNotificationPlaceholder'),
                    slot: document.getElementById('etMobileNotificationSlot')
                },
                {
                    element: document.querySelector('.et-account-wrapper'),
                    placeholder: document.getElementById('etAccountPlaceholder'),
                    slot: document.getElementById('etMobileAccountSlot')
                },
                {
                    element: document.querySelector('.et-category-nav'),
                    placeholder: document.getElementById('etCategoryPlaceholder'),
                    slot: document.getElementById('etMobileCategorySlot')
                }
            ];

            // Ghi nhớ vị trí gốc của từng phần tử.
            movableElements.forEach(function(item) {
                if (item.element && item.placeholder && item.slot) {
                    item.element.parentNode.insertBefore(
                        item.placeholder,
                        item.element
                    );
                }
            });

            function moveElementsToDrawer() {
                movableElements.forEach(function(item) {
                    if (item.element && item.slot && item.element.parentNode !== item.slot) {
                        item.slot.appendChild(item.element);
                    }
                });
            }

            function restoreElementsToDesktop() {
                movableElements.forEach(function(item) {
                    if (
                        item.element &&
                        item.placeholder &&
                        item.placeholder.parentNode
                    ) {
                        item.placeholder.parentNode.insertBefore(
                            item.element,
                            item.placeholder.nextSibling
                        );
                    }
                });
            }

            function closeMobileDrawer() {
                if (!drawer || !overlay) return;

                drawer.classList.remove('is-open');
                overlay.classList.remove('is-visible');

                drawer.setAttribute('aria-hidden', 'true');

                if (openButton) {
                    openButton.setAttribute('aria-expanded', 'false');
                }

                document.body.classList.remove('et-mobile-menu-open');

                if (openButton && mobileMedia.matches) {
                    openButton.focus();
                }
            }

            function openMobileDrawer() {
                if (!drawer || !overlay || !mobileMedia.matches) return;

                drawer.classList.add('is-open');
                overlay.classList.add('is-visible');

                drawer.setAttribute('aria-hidden', 'false');

                if (openButton) {
                    openButton.setAttribute('aria-expanded', 'true');
                }

                document.body.classList.add('et-mobile-menu-open');
            }

            function updateHeaderLayout() {
                if (mobileMedia.matches) {
                    moveElementsToDrawer();
                } else {
                    closeMobileDrawer();
                    restoreElementsToDesktop();
                }
            }

            updateHeaderLayout();

            if (mobileMedia.addEventListener) {
                mobileMedia.addEventListener('change', updateHeaderLayout);
            } else {
                mobileMedia.addListener(updateHeaderLayout);
            }

            if (openButton) {
                openButton.addEventListener('click', openMobileDrawer);
            }

            if (closeButton) {
                closeButton.addEventListener('click', closeMobileDrawer);
            }

            if (overlay) {
                overlay.addEventListener('click', closeMobileDrawer);
            }

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    closeMobileDrawer();
                    closeNotificationDropdown();
                    closeAccountDropdown();
                }
            });


            /* =====================================================
               2. MỞ RỘNG DANH MỤC
            ===================================================== */

            const categoryMenu = document.getElementById('categoryMenu');
            const toggleCategories = document.getElementById('toggleCategories');

            if (categoryMenu && toggleCategories) {
                toggleCategories.addEventListener('click', function() {
                    const expanded = categoryMenu.classList.toggle('categories-expanded');

                    toggleCategories.innerHTML = expanded ?
                        'Thu gọn <i class="bi bi-chevron-up"></i>' :
                        'Xem thêm <i class="bi bi-chevron-down"></i>';
                });
            }


            /* =====================================================
               3. DROPDOWN THÔNG BÁO
            ===================================================== */

            const notificationWrapper = document.getElementById('etNotificationWrapper');
            const notificationToggle = document.getElementById('etNotificationToggle');

            function closeNotificationDropdown() {
                if (!notificationWrapper || !notificationToggle) return;

                notificationWrapper.classList.remove('is-open');
                notificationToggle.setAttribute('aria-expanded', 'false');
            }

            if (notificationWrapper && notificationToggle) {
                notificationToggle.addEventListener('click', function(event) {
                    event.stopPropagation();

                    const isOpen = notificationWrapper.classList.toggle('is-open');

                    notificationToggle.setAttribute('aria-expanded', String(isOpen));
                });

                document.addEventListener('click', function(event) {
                    if (!notificationWrapper.contains(event.target)) {
                        closeNotificationDropdown();
                    }
                });
            }


            /* =====================================================
               4. DROPDOWN TÀI KHOẢN
            ===================================================== */

            const accountWrapper = document.querySelector('.et-account-wrapper');
            const accountToggle = document.getElementById('etAccountToggle');

            function closeAccountDropdown() {
                if (!accountWrapper || !accountToggle) return;

                accountWrapper.classList.remove('is-open');
                accountToggle.setAttribute('aria-expanded', 'false');
            }

            if (accountWrapper && accountToggle) {
                accountToggle.addEventListener('click', function(event) {
                    event.stopPropagation();

                    const isOpen = accountWrapper.classList.toggle('is-open');

                    accountToggle.setAttribute('aria-expanded', String(isOpen));
                });

                document.addEventListener('click', function(event) {
                    if (!accountWrapper.contains(event.target)) {
                        closeAccountDropdown();
                    }
                });
            }


            /* =====================================================
               5. TÌM KIẾM GỢI Ý
            ===================================================== */

            const input = document.getElementById('etSearchInput');
            const suggestions = document.getElementById('etSearchSuggestions');
            const form = document.getElementById('etSearchForm');

            if (input && suggestions && form) {
                const searchUrl = @json(route('products.search-suggestions'));
                const noImageUrl = @json(asset('images/no-image.png'));

                let timer = null;
                let controller = null;

                function escapeHtml(value) {
                    return String(value ?? '').replace(/[&<>"']/g, function(char) {
                        return {
                            '&': '&amp;',
                            '<': '&lt;',
                            '>': '&gt;',
                            '"': '&quot;',
                            "'": '&#039;'
                        } [char];
                    });
                }

                function formatPrice(price) {
                    return new Intl.NumberFormat('vi-VN').format(
                        Number(price) || 0
                    ) + '₫';
                }

                function showMessage(message) {
                    suggestions.innerHTML = `
                <div class="et-search-message">
                    ${escapeHtml(message)}
                </div>
            `;

                    suggestions.classList.add('show');
                }

                function renderProducts(products, keyword) {
                    if (!products.length) {
                        showMessage('Không tìm thấy sản phẩm phù hợp.');
                        return;
                    }

                    const itemsHtml = products.map(function(product) {
                        const oldPrice = product.has_discount ?
                            `
                        <del class="et-search-item-old-price">
                            ${formatPrice(product.base_price)}
                        </del>
                    ` :
                            '';

                        return `
                    <a href="${escapeHtml(product.url)}"
                        class="et-search-item">

                        <img
                            src="${escapeHtml(product.image)}"
                            alt="${escapeHtml(product.name)}"
                            onerror="this.onerror=null;this.src='${noImageUrl}'"
                        >

                        <div class="et-search-item-info">
                            <div class="et-search-item-name">
                                ${escapeHtml(product.name)}
                            </div>

                            <div class="et-search-item-price">
                                ${formatPrice(product.price)}
                                ${oldPrice}
                            </div>
                        </div>
                    </a>
                `;
                    }).join('');

                    suggestions.innerHTML = itemsHtml + `
                <a href="/products?search=${encodeURIComponent(keyword)}"
                    class="et-search-footer">
                    Xem tất cả kết quả tìm kiếm
                </a>
            `;

                    suggestions.classList.add('show');
                }

                input.addEventListener('input', function() {
                    const keyword = input.value.trim();

                    clearTimeout(timer);

                    if (controller) {
                        controller.abort();
                    }

                    if (keyword.length < 1) {
                        showMessage('Nhập ký tự để tìm sản phẩm.');
                        return;
                    }

                    timer = setTimeout(async function() {
                        controller = new AbortController();

                        showMessage('Đang tìm sản phẩm...');

                        try {
                            const response = await fetch(
                                `${searchUrl}?keyword=${encodeURIComponent(keyword)}`, {
                                    headers: {
                                        'Accept': 'application/json',
                                        'X-Requested-With': 'XMLHttpRequest'
                                    },
                                    signal: controller.signal
                                }
                            );

                            if (!response.ok) {
                                throw new Error('Không thể tìm kiếm sản phẩm.');
                            }

                            const data = await response.json();

                            if (input.value.trim() !== keyword) return;

                            renderProducts(data.products || [], keyword);

                        } catch (error) {
                            if (error.name === 'AbortError') return;

                            showMessage(
                                'Có lỗi xảy ra khi tìm kiếm. Vui lòng thử lại.'
                            );
                        }
                    }, 300);
                });

                input.addEventListener('focus', function() {
                    if (input.value.trim().length >= 2) {
                        suggestions.classList.add('show');
                    }
                });

                document.addEventListener('click', function(event) {
                    if (!event.target.closest('.et-search-wrapper')) {
                        suggestions.classList.remove('show');
                    }
                });

                form.addEventListener('submit', function(event) {
                    if (!input.value.trim()) {
                        event.preventDefault();
                        input.focus();
                    }
                });
            }


            /* =====================================================
               6. CẬP NHẬT SỐ LƯỢNG GIỎ HÀNG
               Đặt ngoài điều kiện tìm kiếm để luôn được đăng ký.
            ===================================================== */

            window.updateEtCartCount = function(count) {
                const cartBadge = document.getElementById('etCartCount');

                if (!cartBadge) return;

                count = Math.max(0, Number(count) || 0);

                cartBadge.textContent = count > 99 ? '99+' : count;
                cartBadge.style.display = count > 0 ? 'inline-flex' : 'none';
            };

            document.addEventListener('et:cart-updated', function(event) {
                window.updateEtCartCount(event.detail?.count);
            });

        });
    </script>

</header>
