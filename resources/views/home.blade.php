@extends('layouts.app')

@section('title', 'ElectroTech | Siêu thị công nghệ chính hãng')

@section('content')
    <div class="tech-home">


        {{-- HERO BANNER SLIDER --}}
        <section class="tech-hero-slider" id="techHeroSlider">

            <div class="hero-slider-track">

                {{-- BANNER 1: IPHONE --}}
                <article class="hero-slide active">

                    <div class="hero-copy">

                        <span class="hero-tag">
                            <i class="bi bi-lightning-charge-fill"></i>
                            SIÊU PHẨM CÔNG NGHỆ 2026
                        </span>

                        <h1>
                            iPhone 16 Pro Max
                            <span>Titan Siêu Nhẹ. Chip A18 Pro.</span>
                        </h1>

                        <p>
                            Camera Control hoàn toàn mới, màn hình Super Retina XDR
                            6.9 inch, hiệu năng mạnh mẽ và thời lượng pin bền bỉ.
                            Hàng chính hãng VN/A sẵn sàng giao ngay.
                        </p>

                        <div class="hero-price">
                            <strong>33.490.000₫</strong>
                            <del>35.990.000₫</del>
                            <span>Tiết kiệm 2.500.000₫</span>
                        </div>

                        <div class="hero-actions">
                            <a href="{{ url('/products/1') }}" class="tech-btn">
                                Xem chi tiết & Mua ngay
                                <i class="bi bi-arrow-right"></i>
                            </a>

                            <a href="{{ url('/products') }}" class="tech-btn tech-btn-dark">
                                Khám phá sản phẩm
                            </a>
                        </div>

                        <div class="hero-promises">
                            <span><i class="bi bi-check-circle"></i> Bảo hành 12 tháng</span>
                            <span><i class="bi bi-check-circle"></i> Trả góp 0%</span>
                            <span><i class="bi bi-check-circle"></i> Đổi mới 30 ngày</span>
                        </div>

                    </div>

                    <div class="hero-visual">

                        <div class="hero-image-glow"></div>

                        <img src="https://cafefcdn.com/203337114487263232/2025/1/14/80748-17259326900132100735053-1725938287511-17259382879351658737108-17368272452601764557341-1736834356092-1736834356310504471930-1736841214032-1736841214696956797441.jpeg"
                            alt="iPhone 16 Pro Max" loading="eager"
                            onerror="this.onerror=null;this.src='{{ asset('images/no-image.png') }}';">

                        <div class="hero-product-label">
                            <div>
                                <strong>Titan Sa Mạc</strong>
                                <small>Đẳng cấp trong từng chi tiết</small>
                            </div>
                            <span>HOT DEAL</span>
                        </div>

                    </div>

                </article>


                {{-- BANNER 2: MACBOOK --}}
                <article class="hero-slide">

                    <div class="hero-copy">

                        <span class="hero-tag hero-tag-purple">
                            <i class="bi bi-stars"></i>
                            HIỆU NĂNG VƯỢT TRỘI
                        </span>

                        <h1>
                            MacBook Pro
                            <span>Sức mạnh M3 Pro. Sáng tạo không giới hạn.</span>
                        </h1>

                        <p>
                            Trải nghiệm hiệu năng chuyên nghiệp với chip Apple Silicon,
                            màn hình Liquid Retina XDR và thời lượng pin ấn tượng.
                            Lựa chọn hoàn hảo cho công việc và sáng tạo.
                        </p>

                        <div class="hero-price">
                            <strong>Ưu đãi hấp dẫn</strong>
                            <span>Quà tặng dành riêng cho bạn</span>
                        </div>

                        <div class="hero-actions">
                            <a href="{{ url('/products?search=MacBook') }}" class="tech-btn">
                                Khám phá MacBook
                                <i class="bi bi-arrow-right"></i>
                            </a>

                            <a href="{{ url('/products') }}" class="tech-btn tech-btn-dark">
                                Xem tất cả sản phẩm
                            </a>
                        </div>

                        <div class="hero-promises">
                            <span><i class="bi bi-check-circle"></i> Chính hãng Apple</span>
                            <span><i class="bi bi-check-circle"></i> Trả góp 0%</span>
                            <span><i class="bi bi-check-circle"></i> Hỗ trợ kỹ thuật</span>
                        </div>

                    </div>

                    <div class="hero-visual">

                        <div class="hero-image-glow"></div>

                        <img src="https://images.unsplash.com/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&w=1200&q=90"
                            alt="MacBook Pro" loading="lazy"
                            onerror="this.onerror=null;this.src='{{ asset('images/no-image.png') }}';">

                        <div class="hero-product-label">
                            <div>
                                <strong>MacBook Pro</strong>
                                <small>Hiệu năng dành cho chuyên gia</small>
                            </div>
                            <span>BEST CHOICE</span>
                        </div>

                    </div>

                </article>


                {{-- BANNER 3: GAMING --}}
                <article class="hero-slide">

                    <div class="hero-copy">

                        <span class="hero-tag hero-tag-orange">
                            <i class="bi bi-fire"></i>
                            GAMING COLLECTION
                        </span>

                        <h1>
                            ASUS ROG Gaming
                            <span>Bứt Phá Tốc Độ. Chinh Phục Mọi Trận Đấu.</span>
                        </h1>

                        <p>
                            Khám phá thế giới gaming với cấu hình mạnh mẽ,
                            card đồ họa thế hệ mới và màn hình tốc độ cao.
                            Sẵn sàng cho mọi thử thách.
                        </p>

                        <div class="hero-price">
                            <strong>Deal Gaming cực chất</strong>
                            <span>Nhiều ưu đãi đang chờ bạn</span>
                        </div>

                        <div class="hero-actions">
                            <a href="{{ url('/products?search=ASUS%20ROG') }}" class="tech-btn">
                                Khám phá Gaming
                                <i class="bi bi-arrow-right"></i>
                            </a>

                            <a href="{{ url('/products') }}" class="tech-btn tech-btn-dark">
                                Mua sắm ngay
                            </a>
                        </div>

                        <div class="hero-promises">
                            <span><i class="bi bi-check-circle"></i> Hiệu năng mạnh mẽ</span>
                            <span><i class="bi bi-check-circle"></i> Bảo hành chính hãng</span>
                            <span><i class="bi bi-check-circle"></i> Giao hàng toàn quốc</span>
                        </div>

                    </div>

                    <div class="hero-visual">

                        <div class="hero-image-glow"></div>

                        <img src="https://images.unsplash.com/photo-1593642702821-c8da6771f0c6?auto=format&fit=crop&w=1200&q=90"
                            alt="Laptop Gaming" loading="lazy"
                            onerror="this.onerror=null;this.src='{{ asset('images/no-image.png') }}';">

                        <div class="hero-product-label">
                            <div>
                                <strong>Gaming Collection</strong>
                                <small>Sẵn sàng chiến mọi tựa game</small>
                            </div>
                            <span>NEW ARRIVAL</span>
                        </div>

                    </div>

                </article>

            </div>


            {{-- NÚT ĐIỀU HƯỚNG --}}
            <button type="button" class="hero-slider-arrow hero-slider-prev" id="heroSliderPrev" aria-label="Banner trước">
                <i class="bi bi-chevron-left"></i>
            </button>

            <button type="button" class="hero-slider-arrow hero-slider-next" id="heroSliderNext"
                aria-label="Banner tiếp theo">
                <i class="bi bi-chevron-right"></i>
            </button>


            {{-- CHẤM CHỌN BANNER --}}
            <div class="hero-slider-dots" id="heroSliderDots">
                <button type="button" class="active" data-slide="0" aria-label="Banner 1"></button>
                <button type="button" data-slide="1" aria-label="Banner 2"></button>
                <button type="button" data-slide="2" aria-label="Banner 3"></button>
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
                    <a href="{{ url('/products?category=' . $category->category_id) }}"
                        class="category-item {{ $loop->iteration > 6 ? 'category-hidden' : '' }}">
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
                    <button type="button" id="toggleHomeCategories" class="category-toggle">
                        Xem thêm
                        <i class="bi bi-chevron-down"></i>
                    </button>
                </div>
            @endif
        </section>


        {{-- FLASH SALE --}}
        @if ($flashSaleProducts->count() > 0)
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

                                $discount = $basePrice > 0 ? round((($basePrice - $salePrice) / $basePrice) * 100) : 0;
                            @endphp

                            <article class="sale-card">
                                <div class="sale-image">

                                    @if ($discount > 0)
                                        <span class="discount-badge">
                                            -{{ $discount }}%
                                        </span>
                                    @endif

                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy"
                                        onerror="this.onerror=null;this.src='{{ asset('images/no-image.png') }}';">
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

                                        <a href="{{ url('/cart') }}" aria-label="Xem giỏ hàng">
                                            <i class="bi bi-cart3"></i>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        @endforeach

                    </div>
                </div>
                <div class="sale-carousel-controls">
                    <button type="button" class="sale-carousel-btn" id="salePrev" aria-label="Sản phẩm trước">
                        <i class="bi bi-chevron-left"></i>
                    </button>

                    <button type="button" class="sale-carousel-btn" id="saleNext" aria-label="Sản phẩm tiếp theo">
                        <i class="bi bi-chevron-right"></i>
                    </button>
                </div>
            </section>
        @endif


        {{-- ALL PRODUCTS --}}
        <section class="tech-section">
            <div class="section-heading">
                <div>
                    <h2>
                        Tất Cả Sản Phẩm
                        <span class="top-label">Bán chạy ưu tiên</span>
                    </h2>

                    <p>
                        Khám phá toàn bộ sản phẩm công nghệ đang kinh doanh tại ElectroTech
                    </p>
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

                        $sellingPrice =
                            $salePrice > 0 && $basePrice > 0 && $salePrice < $basePrice ? $salePrice : $basePrice;
                    @endphp

                    <article class="best-card">
                        <div class="best-image">
                            <a href="{{ url('/products/' . $product->product_id) }}">
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy"
                                    onerror="this.onerror=null;this.src='{{ asset('images/no-image.png') }}';">
                            </a>
                        </div>

                        <div class="best-content">
                            <h3>
                                <a href="{{ url('/products/' . $product->product_id) }}">
                                    {{ $product->name }}
                                </a>
                            </h3>

                            <div class="best-price">
                                {{ number_format($sellingPrice, 0, ',', '.') }}₫
                            </div>

                            @if ($salePrice > 0 && $basePrice > $salePrice)
                                <del class="product-old-price">
                                    {{ number_format($basePrice, 0, ',', '.') }}₫
                                </del>
                            @endif


                            <div class="best-bottom">
                                @if ($product->stock > 0 || $product->active_variants_count > 0)
                                    <span class="stock-status in-stock">
                                        <i class="bi bi-check-circle-fill"></i>
                                        Còn hàng
                                    </span>
                                @else
                                    <span class="stock-status out-stock">
                                        <i class="bi bi-x-circle-fill"></i>
                                        Hết hàng
                                    </span>
                                @endif

                                @if ((int) $product->active_variants_count > 0)
                                    {{-- Sản phẩm có biến thể: phải chọn phiên bản trước --}}
                                    <a href="{{ url('/products/' . $product->product_id) }}" class="btn-buy-now">
                                        <i class="bi bi-lightning-charge-fill"></i>
                                        Chọn phiên bản
                                    </a>
                                @else
                                    {{-- Sản phẩm không có biến thể: mua ngay trực tiếp --}}
                                    <form action="{{ route('cart.add', $product->product_id) }}" method="POST">
                                        @csrf

                                        <input type="hidden" name="quantity" value="1">
                                        <input type="hidden" name="buy_now" value="1">

                                        <button type="submit" class="btn-buy-now"
                                            {{ $product->stock <= 0 ? 'disabled' : '' }}>
                                            <i class="bi bi-lightning-charge-fill"></i>
                                            Mua ngay
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <p>Hiện chưa có sản phẩm đang kinh doanh.</p>
                @endforelse
            </div>
        </section>


        {{-- PROMOTIONAL BANNERS --}}
        <section class="promo-grid">
            <a href="{{ url('/products?category=laptop') }}" class="promo-card promo-laptop">
                <div>
                    <small>CẤU HÌNH ĐỈNH CAO</small>
                    <h2>MacBook M3 Pro &amp; ASUS ROG RTX 4070</h2>
                    <p>
                        Trải nghiệm hiệu năng đỉnh cao,
                        thiết kế không giới hạn.
                    </p>
                    <span>
                        Xem các dòng Laptop
                        <i class="bi bi-arrow-right"></i>
                    </span>
                </div>

                <img src="https://images.unsplash.com/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&w=500&q=85"
                    alt="Laptop cao cấp" loading="lazy"
                    onerror="this.onerror=null;this.src='{{ asset('images/no-image.png') }}';">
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

                <img src="https://images.unsplash.com/photo-1546435770-a3e426bf472b?auto=format&fit=crop&w=500&q=85"
                    alt="Tai nghe cao cấp" loading="lazy"
                    onerror="this.onerror=null;this.src='{{ asset('images/no-image.png') }}';">
            </a>

            {{-- BANNER 3: SMARTPHONE --}}
            <a href="{{ url('/products?category=phone') }}" class="promo-card promo-phone">
                <div>
                    <small>CÔNG NGHỆ TRONG TẦM TAY</small>
                    <h2>iPhone 16 Pro Max &amp; Samsung Galaxy S25 Ultra</h2>
                    <p>
                        Camera chuyên nghiệp, hiệu năng mạnh mẽ,
                        trải nghiệm vượt mọi giới hạn.
                    </p>
                    <span>
                        Khám phá Smartphone
                        <i class="bi bi-arrow-right"></i>
                    </span>
                </div>

                <img src="https://images.unsplash.com/photo-1592750475338-74b7b21085ab?auto=format&fit=crop&w=500&q=85"
                    alt="Điện thoại thông minh cao cấp" loading="lazy"
                    onerror="this.onerror=null;this.src='{{ asset('images/no-image.png') }}';">
            </a>

            {{-- BANNER 4: GAMING GEAR --}}
            <a href="{{ url('/products?category=gaming') }}" class="promo-card promo-gaming">
                <div>
                    <small>CHINH PHỤC MỌI TRẬN ĐẤU</small>
                    <h2>Gaming Gear – Bứt Phá Mọi Giới Hạn</h2>
                    <p>
                        Chuột gaming, bàn phím cơ và phụ kiện
                        dành riêng cho game thủ.
                    </p>
                    <span>
                        Khám phá Gaming Gear
                        <i class="bi bi-arrow-right"></i>
                    </span>
                </div>

                <img src="https://images.unsplash.com/photo-1593305841991-05c297ba4575?auto=format&fit=crop&w=500&q=85"
                    alt="Thiết bị gaming" loading="lazy"
                    onerror="this.onerror=null;this.src='{{ asset('images/no-image.png') }}';">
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
        document.addEventListener('DOMContentLoaded', function() {

            /* =====================================================
               0. HERO BANNER SLIDER
            ===================================================== */

            const heroSlider = document.getElementById('techHeroSlider');

            if (heroSlider) {
                const slides = heroSlider.querySelectorAll('.hero-slide');
                const dots = heroSlider.querySelectorAll('.hero-slider-dots button');

                const prevButton = document.getElementById('heroSliderPrev');
                const nextButton = document.getElementById('heroSliderNext');

                let currentSlide = 0;
                let heroInterval = null;

                const slideDuration = 5000;

                function showHeroSlide(index) {
                    if (!slides.length) return;

                    currentSlide = (index + slides.length) % slides.length;

                    slides.forEach((slide, i) => {
                        slide.classList.toggle('active', i === currentSlide);
                    });

                    dots.forEach((dot, i) => {
                        dot.classList.toggle('active', i === currentSlide);
                        dot.setAttribute(
                            'aria-current',
                            i === currentSlide ? 'true' : 'false'
                        );
                    });
                }

                function nextHeroSlide() {
                    showHeroSlide(currentSlide + 1);
                }

                function prevHeroSlide() {
                    showHeroSlide(currentSlide - 1);
                }

                function stopHeroAutoPlay() {
                    if (heroInterval) {
                        clearInterval(heroInterval);
                        heroInterval = null;
                    }
                }

                function startHeroAutoPlay() {
                    stopHeroAutoPlay();

                    if (slides.length > 1) {
                        heroInterval = setInterval(
                            nextHeroSlide,
                            slideDuration
                        );
                    }
                }

                if (nextButton) {
                    nextButton.addEventListener('click', function() {
                        nextHeroSlide();
                        startHeroAutoPlay();
                    });
                }

                if (prevButton) {
                    prevButton.addEventListener('click', function() {
                        prevHeroSlide();
                        startHeroAutoPlay();
                    });
                }

                dots.forEach((dot, index) => {
                    dot.addEventListener('click', function() {
                        showHeroSlide(index);
                        startHeroAutoPlay();
                    });
                });

                // Dừng tự động khi rê chuột vào banner
                heroSlider.addEventListener('mouseenter', stopHeroAutoPlay);

                // Tiếp tục khi rời chuột
                heroSlider.addEventListener('mouseleave', startHeroAutoPlay);

                // Vuốt banner trên điện thoại
                let heroTouchStartX = 0;

                heroSlider.addEventListener('touchstart', function(event) {
                    heroTouchStartX = event.changedTouches[0].clientX;
                    stopHeroAutoPlay();
                }, {
                    passive: true
                });

                heroSlider.addEventListener('touchend', function(event) {
                    const heroTouchEndX = event.changedTouches[0].clientX;
                    const distance = heroTouchStartX - heroTouchEndX;

                    if (Math.abs(distance) > 50) {
                        if (distance > 0) {
                            nextHeroSlide();
                        } else {
                            prevHeroSlide();
                        }
                    }

                    startHeroAutoPlay();
                }, {
                    passive: true
                });

                // Tạm dừng khi chuyển sang tab khác
                document.addEventListener('visibilitychange', function() {
                    if (document.hidden) {
                        stopHeroAutoPlay();
                    } else {
                        startHeroAutoPlay();
                    }
                });

                showHeroSlide(0);
                startHeroAutoPlay();
            }


            /*
            |--------------------------------------------------------------------------
            | 1. DANH MỤC: XEM THÊM / THU GỌN
            |--------------------------------------------------------------------------
            */

            const categoryGrid = document.getElementById('homeCategoryGrid');
            const toggleButton = document.getElementById('toggleHomeCategories');

            if (categoryGrid && toggleButton) {
                categoryGrid.classList.remove('categories-expanded');

                toggleButton.innerHTML =
                    'Xem thêm <i class="bi bi-chevron-down"></i>';

                toggleButton.addEventListener('click', function() {
                    const expanded = categoryGrid.classList.toggle('categories-expanded');

                    toggleButton.innerHTML = expanded ?
                        'Thu gọn <i class="bi bi-chevron-up"></i>' :
                        'Xem thêm <i class="bi bi-chevron-down"></i>';
                });
            }



            /*
            |--------------------------------------------------------------------------
            | 2. FLASH SALE CAROUSEL
            |--------------------------------------------------------------------------
            */

            const grid = document.getElementById('saleGrid');

            if (grid) {
                const carousel = grid.closest('.sale-carousel');
                const cards = grid.querySelectorAll('.sale-card');
                const prevBtn = document.getElementById('salePrev');
                const nextBtn = document.getElementById('saleNext');

                if (carousel && cards.length > 0) {
                    let currentIndex = 0;
                    let interval = null;
                    let startX = 0;

                    function getVisibleCards() {
                        if (window.innerWidth <= 576) return 1;
                        if (window.innerWidth <= 992) return 2;
                        return 4;
                    }

                    function getMaxIndex() {
                        return Math.max(0, cards.length - getVisibleCards());
                    }

                    function getCardStep() {
                        const cardWidth = cards[0].getBoundingClientRect().width;
                        const gridStyle = window.getComputedStyle(grid);
                        const gap = parseFloat(gridStyle.columnGap) || 0;

                        return cardWidth + gap;
                    }

                    // Cập nhật vị trí
                    function updateSlide() {
                        const maxIndex = getMaxIndex();

                        currentIndex = Math.min(currentIndex, maxIndex);

                        grid.style.transform =
                            `translateX(-${currentIndex * getCardStep()}px)`;

                        // Ẩn nút nếu không cần chuyển động
                        if (prevBtn) {
                            prevBtn.style.display = maxIndex === 0 ? 'none' : 'flex';
                        }

                        if (nextBtn) {
                            nextBtn.style.display = maxIndex === 0 ? 'none' : 'flex';
                        }
                    }

                    // Chuyển tiếp
                    function nextSlide() {
                        const maxIndex = getMaxIndex();

                        if (maxIndex === 0) return;

                        currentIndex++;

                        if (currentIndex > maxIndex) {
                            currentIndex = 0;
                        }

                        updateSlide();
                    }

                    // Quay lại
                    function prevSlide() {
                        const maxIndex = getMaxIndex();

                        if (maxIndex === 0) return;

                        currentIndex--;

                        if (currentIndex < 0) {
                            currentIndex = maxIndex;
                        }

                        updateSlide();
                    }

                    // Dừng tự động
                    function stopSlide() {
                        if (interval) {
                            clearInterval(interval);
                            interval = null;
                        }
                    }

                    // Bắt đầu tự động
                    function startSlide() {
                        stopSlide();

                        if (cards.length > getVisibleCards()) {
                            interval = setInterval(nextSlide, 3000);
                        }

                        updateSlide();
                    }

                    // Nút điều khiển
                    if (nextBtn) {
                        nextBtn.addEventListener('click', function() {
                            nextSlide();
                            startSlide();
                        });
                    }

                    if (prevBtn) {
                        prevBtn.addEventListener('click', function() {
                            prevSlide();
                            startSlide();
                        });
                    }

                    // Tạm dừng khi rê chuột
                    carousel.addEventListener('mouseenter', stopSlide);
                    carousel.addEventListener('mouseleave', startSlide);

                    // Vuốt trên điện thoại
                    carousel.addEventListener('touchstart', function(e) {
                        startX = e.touches[0].clientX;
                        stopSlide();
                    }, {
                        passive: true
                    });

                    carousel.addEventListener('touchend', function(e) {
                        const endX = e.changedTouches[0].clientX;
                        const distance = startX - endX;

                        if (Math.abs(distance) > 50) {
                            if (distance > 0) {
                                nextSlide();
                            } else {
                                prevSlide();
                            }
                        }

                        startSlide();
                    }, {
                        passive: true
                    });

                    // Khi thay đổi kích thước màn hình
                    window.addEventListener('resize', function() {
                        currentIndex = 0;
                        updateSlide();
                        startSlide();
                    });

                    // Khởi chạy
                    startSlide();
                }
            }

        });
    </script>
@endpush
