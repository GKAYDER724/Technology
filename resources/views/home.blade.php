
@extends('layouts.app')

@section('title', 'ElectroTech | Siêu thị công nghệ chính hãng')

@section('content')
    <div class="tech-home">

        {{-- HERO --}}
        <section class="tech-hero">
            <div class="hero-copy">
                <span class="hero-tag">
                    <i class="bi bi-lightning-charge-fill"></i>
                    Sản phẩm tiên phong công nghệ 2026
                </span>

                <h1>
                    iPhone 16 Pro Max
                    <span>Titan Siêu Nhẹ. Chip A18 Pro.</span>
                </h1>

                <p>
                    Nút Camera Control hoàn toàn mới, màn hình Super Retina XDR
                    6.9 inch viền siêu mỏng, thời lượng pin bền bỉ đến 33 giờ.
                    Hàng chính hãng VN/A sẵn sàng giao ngay.
                </p>

                <div class="hero-price">
                    <strong>33.490.000₫</strong>
                    <del>35.990.000₫</del>
                    <span>Tiết kiệm 2.500.000₫</span>
                </div>

                <div class="hero-actions">
                    <a href="{{ url('/products/1') }}" class="tech-btn">
                        Xem chi tiết &amp; Mua ngay
                        <i class="bi bi-arrow-right"></i>
                    </a>

                    <a href="{{ url('/products') }}" class="tech-btn tech-btn-dark">
                        Khám phá toàn bộ thiết bị
                    </a>
                </div>

                <div class="hero-promises">
                    <span><i class="bi bi-check-circle"></i> Bảo hành 12 tháng</span>
                    <span><i class="bi bi-check-circle"></i> Trả góp 0% lãi suất</span>
                    <span><i class="bi bi-check-circle"></i> Đổi mới 30 ngày</span>
                </div>
            </div>

            <div class="hero-visual">
                <img
                    src="https://images.unsplash.com/photo-1695048133142-1a20484d2569?auto=format&fit=crop&w=900&q=85"
                    alt="iPhone 16 Pro Max"
                    loading="eager"
                    onerror="this.onerror=null;this.src='{{ asset('images/no-image.png') }}';"
                >

                <div class="hero-product-label">
                    <div>
                        <strong>Titan Sa Mạc (Desert Titanium)</strong>
                        <small>Cao cấp hơn. Nhẹ hơn. Thời thượng.</small>
                    </div>
                    <span>Còn 24 máy</span>
                </div>
            </div>
        </section>

        {{-- CATEGORIES --}}
        <section class="tech-section">
            <div class="section-heading">
                <div>
                    <h2>Danh Mục Thiết Bị Nổi Bật</h2>
                    <p>Khám phá các dòng sản phẩm công nghệ cao cấp chính hãng</p>
                </div>

                <a href="{{ url('/products') }}">
                    Tất cả danh mục
                    <i class="bi bi-chevron-right"></i>
                </a>
            </div>

            <div class="category-grid" id="homeCategoryGrid">
                @forelse ($categories as $category)
                    <a
                        href="{{ url('/products?category=' . $category->category_id) }}"
                        class="category-item {{ $loop->iteration > 6 ? 'category-hidden' : '' }}"
                    >
                        <span class="category-icon">
                            <i class="bi bi-cpu"></i>
                        </span>

                        <strong>{{ $category->name }}</strong>
                        <small>Khám phá sản phẩm</small>
                    </a>
                @empty
                    <p>Hiện chưa có danh mục sản phẩm.</p>
                @endforelse
            </div>

            @if ($categories->count() > 6)
                <div class="category-more-wrapper">
                    <button
                        type="button"
                        id="toggleHomeCategories"
                        class="category-toggle"
                    >
                        Xem thêm
                        <i class="bi bi-chevron-down"></i>
                    </button>
                </div>
            @endif
        </section>

        {{-- FLASH SALE --}}
        @if (isset($flashSaleProducts) && $flashSaleProducts->count() > 0)
            <section class="flashsale-section">

                <div class="flashsale-heading">
                    <div class="flashsale-title">
                        <span class="flashsale-icon">
                            <i class="bi bi-fire"></i>
                        </span>

                        <div>
                            <h2>FLASH SALE GIÁ SỐC</h2>
                            <p>Cơ hội săn deal công nghệ giảm tới 30%!</p>
                        </div>

                        <span class="flashsale-today">ƯU ĐÃI ĐẶC BIỆT</span>
                    </div>

                    <div class="flashsale-count">
                        <i class="bi bi-lightning-charge-fill"></i>
                        SẢN PHẨM ĐANG GIẢM GIÁ
                    </div>
                </div>

                <div class="sale-carousel">
                    <div class="sale-grid" id="saleGrid">

                        @foreach ($flashSaleProducts as $product)
                            @php
                                $basePrice = (float) $product->base_price;
                                $salePrice = (float) $product->sale_price;

                                $discount = $basePrice > 0
                                    ? round((($basePrice - $salePrice) / $basePrice) * 100)
                                    : 0;

                                // Ưu tiên URL đã được Controller xử lý.
                                $rawImage = $product->image_url
                                    ?? $product->product_image
                                    ?? null;

                                if ($rawImage && filter_var($rawImage, FILTER_VALIDATE_URL)) {
                                    $imageUrl = $rawImage;
                                } elseif ($rawImage) {
                                    $rawImage = ltrim(str_replace('\\', '/', $rawImage), '/');

                                    if (str_starts_with($rawImage, 'storage/')) {
                                        $imageUrl = asset($rawImage);
                                    } elseif (str_starts_with($rawImage, 'images/')) {
                                        $imageUrl = asset($rawImage);
                                    } else {
                                        $imageUrl = asset('storage/' . $rawImage);
                                    }
                                } else {
                                    $imageUrl = asset('images/no-image.png');
                                }
                            @endphp

                            <article class="sale-card">
                                <div class="sale-image">

                                    @if ($discount > 0)
                                        <span class="discount-badge">
                                            -{{ $discount }}%
                                        </span>
                                    @endif

                                    <img
                                        src="{{ $imageUrl }}"
                                        alt="{{ $product->name }}"
                                        loading="lazy"
                                        onerror="this.onerror=null;this.src='{{ asset('images/no-image.png') }}';"
                                    >
                                </div>

                                <div class="sale-content">
                                    <small>FLASH SALE</small>

                                    <h3>{{ $product->name }}</h3>

                                    <div class="sale-price">
                                        {{ number_format($salePrice, 0, ',', '.') }}₫

                                        <del>
                                            {{ number_format($basePrice, 0, ',', '.') }}₫
                                        </del>
                                    </div>

                                    <div class="sale-actions">
                                        <a href="{{ url('/products/' . $product->product_id) }}">
                                            Chi tiết
                                        </a>

                                        <a
                                            href="{{ url('/cart') }}"
                                            aria-label="Xem giỏ hàng"
                                        >
                                            <i class="bi bi-cart3"></i>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        @endforeach

                    </div>
                </div>
            </section>
        @endif

        {{-- BEST SELLERS --}}
        <section class="tech-section">
            <div class="section-heading">
                <div>
                    <h2>
                        Sản Phẩm Bán Chạy Nhất
                        <span class="top-label">Top Đánh Giá</span>
                    </h2>

                    <p>Những công nghệ được khách hàng tin tưởng lựa chọn</p>
                </div>

                <a href="{{ url('/products') }}">
                    Xem tất cả
                    <i class="bi bi-chevron-right"></i>
                </a>
            </div>

            <div class="best-grid">
                @forelse ($products as $product)
                    @php
                        $basePrice = (float) $product->base_price;
                        $salePrice = (float) ($product->sale_price ?? 0);

                        // Chỉ sử dụng sale_price khi giá khuyến mãi hợp lệ.
                        $sellingPrice = $salePrice > 0 && $salePrice < $basePrice
                            ? $salePrice
                            : $basePrice;

                        $rawImage = $product->image_url
                            ?? $product->product_image
                            ?? null;

                        if ($rawImage && filter_var($rawImage, FILTER_VALIDATE_URL)) {
                            $imageUrl = $rawImage;
                        } elseif ($rawImage) {
                            $rawImage = ltrim(str_replace('\\', '/', $rawImage), '/');

                            if (str_starts_with($rawImage, 'storage/')) {
                                $imageUrl = asset($rawImage);
                            } elseif (str_starts_with($rawImage, 'images/')) {
                                $imageUrl = asset($rawImage);
                            } else {
                                $imageUrl = asset('storage/' . $rawImage);
                            }
                        } else {
                            $imageUrl = asset('images/no-image.png');
                        }
                    @endphp

                    <article class="best-card">
                        <div class="best-image">
                            <img
                                src="{{ $imageUrl }}"
                                alt="{{ $product->name }}"
                                loading="lazy"
                                onerror="this.onerror=null;this.src='{{ asset('images/no-image.png') }}';"
                            >
                        </div>

                        <div class="best-content">
                            <h3>{{ $product->name }}</h3>

                            <div class="best-price">
                                {{ number_format($sellingPrice, 0, ',', '.') }}₫
                            </div>

                            <div class="best-bottom">
                                <span>
                                    Còn {{ $product->stock }} trong kho
                                </span>

                                <a href="{{ url('/products/' . $product->product_id) }}">
                                    🛒 Mua ngay
                                </a>
                            </div>
                        </div>
                    </article>
                @empty
                    <p>Chưa có sản phẩm nào.</p>
                @endforelse
            </div>

            {{-- PAGINATION --}}
            @if (method_exists($products, 'links') && $products->hasPages())
                <div class="home-pagination">
                    {{ $products->withQueryString()->links() }}
                </div>
            @endif
        </section>

        {{-- PROMOTIONAL BANNERS --}}
        <section class="promo-grid">
            <a href="{{ url('/products?category=laptop') }}" class="promo-card promo-laptop">
                <div>
                    <small>CẤU HÌNH ĐỈNH CAO</small>
                    <h2>MacBook M3 Pro &amp; ASUS ROG RTX 4070</h2>
                    <p>
                        Trải nghiệm hiệu năng đỉnh cao,
                        thiết kế không dây giới hạn.
                    </p>
                    <span>
                        Xem các dòng Laptop
                        <i class="bi bi-arrow-right"></i>
                    </span>
                </div>

                <img
                    src="https://images.unsplash.com/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&w=500&q=85"
                    alt="Laptop cao cấp"
                    loading="lazy"
                    onerror="this.onerror=null;this.src='{{ asset('images/no-image.png') }}';"
                >
            </a>

            <a href="{{ url('/products?category=audio') }}" class="promo-card promo-audio">
                <div>
                    <small>TRẢI NGHIỆM ÂM THANH CHUẨN</small>
                    <h2>Sony WH-1000XM5 &amp; Marshall Stanmore III</h2>
                    <p>Nhập mã TECH500 giảm ngay 500.000₫.</p>
                    <span>
                        Khám phá Loa &amp; Tai nghe
                        <i class="bi bi-arrow-right"></i>
                    </span>
                </div>

                <img
                    src="https://images.unsplash.com/photo-1546435770-a3e426bf472b?auto=format&fit=crop&w=500&q=85"
                    alt="Tai nghe cao cấp"
                    loading="lazy"
                    onerror="this.onerror=null;this.src='{{ asset('images/no-image.png') }}';"
                >
            </a>
        </section>

        {{-- TRUST --}}
        <section class="trust-section">
            <div class="trust-heading">
                <h2>Cam Kết Chất Lượng Tại ElectroTech</h2>
                <p>
                    Trải nghiệm mua sắm an tâm với chính sách
                    bảo hành và hỗ trợ số 1
                </p>
            </div>

            <div class="trust-grid">
                <div class="trust-item">
                    <span class="trust-icon blue">
                        <i class="bi bi-shield-check"></i>
                    </span>
                    <strong>Chính Hãng 100%</strong>
                    <small>Đầy đủ VAT &amp; CO/CQ</small>
                </div>

                <div class="trust-item">
                    <span class="trust-icon green">
                        <i class="bi bi-truck"></i>
                    </span>
                    <strong>Giao Tốc Hành 2H</strong>
                    <small>Nội thành HN &amp; TP.HCM</small>
                </div>

                <div class="trust-item">
                    <span class="trust-icon orange">
                        <i class="bi bi-arrow-repeat"></i>
                    </span>
                    <strong>Đổi Mới 30 Ngày</strong>
                    <small>Lỗi phần cứng đổi ngay</small>
                </div>

                <div class="trust-item">
                    <span class="trust-icon purple">
                        <i class="bi bi-lightning-charge"></i>
                    </span>
                    <strong>Tích Điểm Tech VIP</strong>
                    <small>Quy đổi voucher tri ân</small>
                </div>
            </div>
        </section>

    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            // ==========================================
            // DANH MỤC: XEM THÊM / THU GỌN
            // ==========================================

            const categoryGrid = document.getElementById('homeCategoryGrid');
            const toggleButton = document.getElementById('toggleHomeCategories');

            if (categoryGrid && toggleButton) {
                categoryGrid.classList.remove('categories-expanded');

                toggleButton.innerHTML =
                    'Xem thêm <i class="bi bi-chevron-down"></i>';

                toggleButton.addEventListener('click', function () {
                    const expanded = categoryGrid.classList.toggle('categories-expanded');

                    toggleButton.innerHTML = expanded
                        ? 'Thu gọn <i class="bi bi-chevron-up"></i>'
                        : 'Xem thêm <i class="bi bi-chevron-down"></i>';
                });
            }

            // ==========================================
            // FLASH SALE: CAROUSEL
            // ==========================================

            const grid = document.getElementById('saleGrid');

            if (!grid) {
                return;
            }

            const carousel = grid.closest('.sale-carousel');
            const cards = grid.querySelectorAll('.sale-card');

            if (!carousel || cards.length === 0) {
                return;
            }

            let currentIndex = 0;
            let interval = null;

            function getVisibleCards() {
                if (window.innerWidth <= 576) return 1;
                if (window.innerWidth <= 992) return 2;
                return 4;
            }

            function getCardStep() {
                if (!cards[0]) return 0;

                const cardWidth = cards[0].getBoundingClientRect().width;
                const gridStyle = window.getComputedStyle(grid);
                const gap = parseFloat(gridStyle.columnGap) || 0;

                return cardWidth + gap;
            }

            function moveSlide() {
                const visibleCards = getVisibleCards();
                const maxIndex = Math.max(0, cards.length - visibleCards);

                if (maxIndex === 0) {
                    currentIndex = 0;
                    grid.style.transform = 'translateX(0)';
                    return;
                }

                currentIndex++;

                if (currentIndex > maxIndex) {
                    currentIndex = 0;
                }

                grid.style.transform =
                    `translateX(-${currentIndex * getCardStep()}px)`;
            }

            function stopSlide() {
                if (interval) {
                    clearInterval(interval);
                    interval = null;
                }
            }

            function startSlide() {
                stopSlide();

                const visibleCards = getVisibleCards();

                if (cards.length > visibleCards) {
                    interval = setInterval(moveSlide, 3000);
                } else {
                    currentIndex = 0;
                    grid.style.transform = 'translateX(0)';
                }
            }

            // Tạm dừng khi người dùng rê chuột vào Flash Sale.
            carousel.addEventListener('mouseenter', stopSlide);
            carousel.addEventListener('mouseleave', startSlide);

            // Tính lại vị trí khi thay đổi kích thước màn hình.
            window.addEventListener('resize', function () {
                currentIndex = 0;
                grid.style.transform = 'translateX(0)';
                startSlide();
            });

            startSlide();
        });
    </script>
@endpush
