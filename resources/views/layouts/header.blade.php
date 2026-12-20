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

            <a href="{{ url('/') }}" class="et-logo">
                <span class="et-logo-icon">
                    <i class="bi bi-cpu"></i>
                </span>
                <span class="et-logo-text">
                    <strong>Electro<span>Tech</span></strong>
                    <small>ELECTRONICS STORE</small>
                </span>
            </a>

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
                $headerUnreadCount = 0;

                if (Auth::check()) {
                    $headerUnreadCount = \Illuminate\Support\Facades\DB::table('notifications')
                        ->where('user_id', Auth::id())
                        ->where('is_read', 0)
                        ->count();
                }
            @endphp

            <a href="{{ url('/notifications') }}" class="et-header-icon" aria-label="Thông báo">
                <i class="bi bi-bell"></i>

                @if ($headerUnreadCount > 0)
                    <span class="et-notification-dot" id="etNotificationCount">
                        {{ $headerUnreadCount > 99 ? '99+' : $headerUnreadCount }}
                    </span>
                @endif
            </a>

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
            const menu = document.getElementById('categoryMenu');
            const toggleButton = document.getElementById('toggleCategories');

            if (!menu || !toggleButton) return;

            toggleButton.addEventListener('click', function() {
                const expanded = menu.classList.toggle('categories-expanded');

                toggleButton.innerHTML = expanded ?
                    'Thu gọn <i class="bi bi-chevron-up"></i>' :
                    'Xem thêm <i class="bi bi-chevron-down"></i>';
            });

            const input = document.getElementById('etSearchInput');
            const suggestions = document.getElementById('etSearchSuggestions');
            const form = document.getElementById('etSearchForm');

            if (!input || !suggestions || !form) return;

            const searchUrl = @json(route('products.search-suggestions'));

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
                return new Intl.NumberFormat('vi-VN').format(Number(price) || 0) + '₫';
            }

            function showMessage(message) {
                suggestions.innerHTML = `
            <div class="et-search-message">${escapeHtml(message)}</div>
        `;
                suggestions.classList.add('show');
            }

            function renderProducts(products, keyword) {
                if (!products.length) {
                    showMessage('Không tìm thấy sản phẩm phù hợp.');
                    return;
                }

                const itemsHtml = products.map(product => {
                    const oldPrice = product.has_discount ?
                        `<del class="et-search-item-old-price">
                    ${formatPrice(product.base_price)}
                   </del>` :
                        '';

                    return `
                <a href="${escapeHtml(product.url)}" class="et-search-item">
                    <img
                        src="${escapeHtml(product.image)}"
                        alt="${escapeHtml(product.name)}"
                        onerror="this.onerror=null;this.src='${@json(asset('images/no-image.png'))}'"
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

                        showMessage('Có lỗi xảy ra khi tìm kiếm. Vui lòng thử lại.');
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
            // ========================================
            // CẬP NHẬT SỐ LƯỢNG GIỎ HÀNG TỨC THỜI
            // ========================================
            window.updateEtCartCount = function(count) {
                const cartBadge = document.getElementById('etCartCount');

                if (!cartBadge) return;

                count = Math.max(0, Number(count) || 0);

                cartBadge.textContent = count > 99 ? '99+' : count;
                cartBadge.style.display = count > 0 ? 'inline-flex' : 'none';
            };

            // Nhận sự kiện cập nhật giỏ hàng từ các trang khác
            document.addEventListener('et:cart-updated', function(event) {
                window.updateEtCartCount(event.detail?.count);
            });
        });
    </script>

</header>
