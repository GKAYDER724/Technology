@extends('layouts.app')

@section('title', ($product->name ?? 'Chi tiết sản phẩm') . ' | ElectroTech')

@section('content')

    @php
        $activeVariants = collect($variants ?? [])->values();

        // Chuẩn hóa tên thuộc tính và giá trị.
        $normalizeAttribute = function ($value) {
            return mb_strtolower(\Illuminate\Support\Str::ascii(trim((string) $value)));
        };

        // Nhận diện dung lượng, RAM, ROM.
        $isVersionValue = function ($value) use ($normalizeAttribute) {
            $value = $normalizeAttribute($value);

            return preg_match('/\b\d+(?:[.,]\d+)?\s*(gb|tb|mb|ram|rom)\b/i', $value) === 1;
        };

        // Nhận diện màu sắc phổ biến.
        $isColorValue = function ($value) use ($normalizeAttribute) {
            $value = $normalizeAttribute($value);

            $colors = [
                'den',
                'trang',
                'xanh',
                'do',
                'vang',
                'tim',
                'hong',
                'bac',
                'xam',
                'nau',
                'kem',
                'cam',
                'luc',
                'natural',
                'black',
                'white',
                'blue',
                'red',
                'green',
                'purple',
                'pink',
                'gold',
                'silver',
                'gray',
                'grey',
                'titan',
            ];

            foreach ($colors as $color) {
                if (preg_match('/(^|[\s\/_-])' . preg_quote($color, '/') . '($|[\s\/_-])/u', $value)) {
                    return true;
                }
            }

            return false;
        };

        // Phân tích từng biến thể.
        $parsedVariants = $activeVariants->map(function ($variant) use (
            $normalizeAttribute,
            $isVersionValue,
            $isColorValue,
        ) {
            $version = '';
            $color = '';

            $attributes = $variant->attribute_values ?? null;

            if (is_string($attributes)) {
                $attributes = json_decode($attributes, true);
            }

            if (is_object($attributes)) {
                $attributes = (array) $attributes;
            }

            // Ưu tiên dữ liệu JSON attribute_values.
            if (is_array($attributes)) {
                foreach ($attributes as $key => $value) {
                    if (is_array($value) || is_object($value)) {
                        continue;
                    }

                    $keyNormalized = $normalizeAttribute($key);
                    $value = trim((string) $value);

                    if ($value === '') {
                        continue;
                    }

                    if (str_contains($keyNormalized, 'mau') || str_contains($keyNormalized, 'color')) {
                        $color = $value;
                        continue;
                    }

                    if (
                        str_contains($keyNormalized, 'dung luong') ||
                        str_contains($keyNormalized, 'bo nho') ||
                        str_contains($keyNormalized, 'ram') ||
                        str_contains($keyNormalized, 'rom') ||
                        str_contains($keyNormalized, 'storage') ||
                        str_contains($keyNormalized, 'capacity')
                    ) {
                        $version = $value;
                        continue;
                    }

                    if (str_contains($keyNormalized, 'phien ban')) {
                        if ($isVersionValue($value)) {
                            $version = $value;
                        } elseif ($isColorValue($value)) {
                            $color = $value;
                        } else {
                            $version = $value;
                        }
                    }
                }
            }

            // Dự phòng cho dữ liệu cũ chưa có attribute_values.
            $variantName = trim((string) ($variant->variant_name ?? ''));

            if ($version === '' && $color === '' && $variantName !== '') {
                if (preg_match('/\b\d+(?:[.,]\d+)?\s*(?:GB|TB|MB)\b/iu', $variantName, $matches)) {
                    $version = trim($matches[0]);
                }

                $colorNames = [
                    'Titan Tự Nhiên',
                    'Titan Đen',
                    'Đen',
                    'Trắng',
                    'Xanh',
                    'Đỏ',
                    'Vàng',
                    'Tím',
                    'Hồng',
                    'Bạc',
                    'Xám',
                    'Nâu',
                    'Kem',
                    'Cam',
                    'Black',
                    'White',
                    'Blue',
                    'Red',
                    'Green',
                    'Purple',
                    'Pink',
                    'Gold',
                    'Silver',
                ];

                foreach ($colorNames as $colorName) {
                    if (preg_match('/(^|[\s\/-])' . preg_quote($colorName, '/') . '($|[\s\/-])/iu', $variantName)) {
                        $color = $colorName;
                        break;
                    }
                }

                // Chỉ có tên biến thể nhưng không phân loại được.
                if ($version === '' && $color === '') {
                    $version = $variantName;
                }
            }

            return [
                'variant' => $variant,
                'version' => $version,
                'color' => $color,
            ];
        });

        // Danh sách lựa chọn thực tế.
        $versions = $parsedVariants->pluck('version')->filter()->unique()->values();

        $colors = $parsedVariants->pluck('color')->filter()->unique()->values();

        // Ưu tiên biến thể còn hàng.
        $selectedParsedVariant =
            $parsedVariants->first(fn($item) => (int) ($item['variant']->stock ?? 0) > 0) ?? $parsedVariants->first();

        $selectedVariant = $selectedParsedVariant['variant'] ?? null;
        $selectedVersion = $selectedParsedVariant['version'] ?? '';
        $selectedColor = $selectedParsedVariant['color'] ?? '';

        // Giá mặc định từ sản phẩm độc lập.
        $basePrice = (float) ($product->base_price ?? 0);
        $salePrice = $product->sale_price ?? null;

        $sellingPrice = $salePrice !== null && $salePrice > 0 && $salePrice < $basePrice ? $salePrice : $basePrice;

        // Nếu có biến thể, sử dụng giá của biến thể được chọn.
        if ($selectedVariant) {
            $variantPrice = (float) ($selectedVariant->price ?? $basePrice);
            $variantSalePrice = $selectedVariant->sale_price ?? null;

            $sellingPrice =
                $variantSalePrice !== null && $variantSalePrice > 0 && $variantSalePrice < $variantPrice
                    ? $variantSalePrice
                    : $variantPrice;

            $basePrice = $variantPrice;
            $salePrice = $variantSalePrice;
        }

        // Tính phần trăm giảm giá.
        $discount =
            $salePrice !== null && $salePrice > 0 && $salePrice < $basePrice && $basePrice > 0
                ? round((($basePrice - $salePrice) / $basePrice) * 100)
                : 0;

        // Tồn kho.
        $stock = $selectedVariant ? (int) $selectedVariant->stock : (int) ($product->stock ?? 0);

        // SKU.
        $sku = $selectedVariant->sku ?? null;

        // Định dạng giá.
        $formatPrice = fn($price) => number_format((float) $price, 0, ',', '.') . '₫';

        // Xử lý URL ảnh Cloudinary và storage.
        $imageUrl = function ($image) {
            $image = trim((string) $image);

            if ($image === '') {
                return asset('images/no-image.png');
            }

            if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
                return $image;
            }

            return asset('storage/' . ltrim($image, '/'));
        };

        // =============================================
        // GALLERY: ẢNH SẢN PHẨM + ẢNH TẤT CẢ BIẾN THỂ
        // =============================================

        $gallery = collect($productImages ?? []);

        $mainImage = $gallery->firstWhere('is_primary', 1) ?? $gallery->first();

        $mainImageUrl = $mainImage ? $imageUrl($mainImage->image) : asset('images/no-image.png');

        // Ưu tiên ảnh riêng của biến thể đang được chọn.
        if ($selectedVariant && !empty($selectedVariant->image)) {
            $mainImageUrl = $imageUrl($selectedVariant->image);
        }

        // Danh sách tất cả ảnh gallery.
        $galleryItems = collect();

        // 1. Thêm ảnh của tất cả biến thể.
        // Kể cả biến thể hết hàng vẫn hiển thị ảnh.
        foreach ($parsedVariants as $item) {
            $variant = $item['variant'];

            $variantImage = trim((string) ($variant->image ?? ''));

            if ($variantImage === '') {
                continue;
            }

            $galleryItems->push([
                'url' => $imageUrl($variantImage),
                'variant_id' => (string) $variant->variant_id,
                'name' => $variant->variant_name,
                'type' => 'variant',
            ]);
        }

        // 2. Thêm ảnh gallery sản phẩm.
        foreach ($gallery as $image) {
            $productImage = trim((string) ($image->image ?? ''));

            if ($productImage === '') {
                continue;
            }

            $galleryItems->push([
                'url' => $imageUrl($productImage),
                'variant_id' => null,
                'name' => $product->name,
                'type' => 'product',
            ]);
        }

        // 3. Loại bỏ ảnh trùng URL.
        $galleryItems = $galleryItems->filter(fn($item) => !empty($item['url']))->unique('url')->values();

        // 4. Nếu không có ảnh nào thì dùng ảnh mặc định.
        if ($galleryItems->isEmpty()) {
            $galleryItems->push([
                'url' => asset('images/no-image.png'),
                'variant_id' => null,
                'name' => $product->name,
                'type' => 'product',
            ]);
        }

        $selectedVariantName = $selectedVariant ? $selectedVariant->variant_name : 'Mặc định';
    @endphp

    <div class="product-detail-page" data-product-name="{{ $product->name }}" data-product-id="{{ $product->product_id }}"
        data-product-stock="{{ $stock }}">

        {{-- BREADCRUMB --}}
        <nav class="pd-breadcrumb">
            <a href="{{ url('/') }}">Trang chủ</a>
            <i class="bi bi-chevron-right"></i>

            <a href="{{ url('/products') }}">Sản phẩm</a>
            <i class="bi bi-chevron-right"></i>

            @if (!empty($product->category_name))
                <a href="{{ url('/products?category=' . $product->category_id) }}">
                    {{ $product->category_name }}
                </a>
                <i class="bi bi-chevron-right"></i>
            @endif

            <span>{{ $product->name }}</span>
        </nav>

        {{-- PRODUCT OVERVIEW --}}
        <section class="pd-main-card">

            {{-- PRODUCT GALLERY --}}
            <div class="pd-gallery">

                <div class="pd-main-image">
                    @if ($discount > 0)
                        <span class="pd-discount">
                            Giảm {{ $discount }}%
                        </span>
                    @endif

                    <img id="pdMainImage" src="{{ $mainImageUrl }}" alt="{{ $product->name }}"
                        onerror="this.onerror=null;this.src='{{ asset('images/no-image.png') }}';">
                </div>

                {{-- THUMBNAILS: ẢNH SẢN PHẨM VÀ TẤT CẢ ẢNH BIẾN THỂ --}}
                <div class="pd-thumbnails" id="pdThumbnails">

                    @foreach ($galleryItems as $index => $item)
                        <button type="button" class="pd-thumbnail {{ $item['url'] === $mainImageUrl ? 'active' : '' }}"
                            data-image="{{ $item['url'] }}" data-variant-id="{{ $item['variant_id'] ?? '' }}"
                            data-image-type="{{ $item['type'] }}" title="{{ $item['name'] }}"
                            aria-label="Xem ảnh {{ $index + 1 }}">

                            <img src="{{ $item['url'] }}" alt="{{ $product->name }} - {{ $item['name'] }}"
                                loading="{{ $index < 4 ? 'eager' : 'lazy' }}"
                                onerror="this.onerror=null;this.src='{{ asset('images/no-image.png') }}';">

                        </button>
                    @endforeach

                </div>

                <div class="pd-gallery-bottom">
                    <button type="button" id="pdShare">
                        <i class="bi bi-share"></i>
                        Chia sẻ sản phẩm
                    </button>

                    <button type="button" id="pdFavorite">
                        <i class="bi bi-heart"></i>
                        Yêu thích
                    </button>
                </div>

            </div>

            {{-- PRODUCT INFORMATION --}}
            <div class="pd-information">

                {{-- BRAND / SKU --}}
                <div class="pd-product-meta">
                    <span class="pd-brand">
                        {{ $product->category_name ?? 'ELECTROTECH' }}
                    </span>

                    <span class="pd-meta-divider">|</span>

                    <span>
                        Mã SP:
                        <span id="pdSku">
                            {{ $sku ?? 'Đang cập nhật' }}
                        </span>
                    </span>
                </div>

                {{-- PRODUCT NAME --}}
                <h1 class="pd-product-title">
                    {{ $product->name }}
                </h1>

                {{-- RATING --}}
                <div class="pd-rating-row">
                    <span class="pd-rating">
                        <i class="bi bi-star-fill"></i>
                        {{ $reviewCount > 0 ? number_format($averageRating, 1) . '/5' : 'Chưa có đánh giá' }}
                    </span>

                    <a href="#pd-reviews" class="pd-review-count">
                        {{ $reviewCount }} đánh giá
                    </a>
                </div>

                {{-- PRICE --}}
                <div class="pd-price-box">

                    <strong id="pdPrice">
                        {{ $formatPrice($sellingPrice) }}
                    </strong>

                    <del id="pdOldPrice" style="{{ $discount > 0 ? '' : 'display:none;' }}">
                        {{ $discount > 0 ? $formatPrice($basePrice) : '' }}
                    </del>

                    <span class="pd-saving" style="{{ $discount > 0 ? '' : 'display:none;' }}">
                        {{ $discount > 0 ? 'Tiết kiệm ' . $formatPrice($basePrice - $sellingPrice) : '' }}
                    </span>

                </div>

                {{-- VARIANT SELECTOR --}}
                @if ($activeVariants->isNotEmpty())

                    <div class="pd-variant-heading">
                        <span>Chọn phiên bản / Màu sắc:</span>

                        <strong id="pdSelectedVariant">
                            {{ $selectedVariantName }}
                        </strong>
                    </div>

                    <div class="pd-variant-selector" id="pdVariantSelector"
                        data-has-version="{{ $versions->isNotEmpty() ? '1' : '0' }}"
                        data-has-color="{{ $colors->isNotEmpty() ? '1' : '0' }}">

                        {{-- VERSION --}}
                        @if ($versions->isNotEmpty())
                            <div class="pd-option-group" id="pdVersionGroup">

                                <div class="pd-option-title">
                                    Phiên bản
                                </div>

                                <div class="pd-option-list">
                                    @foreach ($versions as $version)
                                        <button type="button"
                                            class="pd-option pd-version-option {{ $selectedVersion === $version ? 'active' : '' }}"
                                            data-value="{{ $version }}">

                                            {{ $version }}

                                        </button>
                                    @endforeach
                                </div>

                            </div>
                        @endif

                        {{-- COLOR --}}
                        @if ($colors->isNotEmpty())
                            <div class="pd-option-group" id="pdColorGroup">

                                <div class="pd-option-title">
                                    Màu sắc
                                </div>

                                <div class="pd-option-list">
                                    @foreach ($colors as $color)
                                        <button type="button"
                                            class="pd-option pd-color-option {{ $selectedColor === $color ? 'active' : '' }}"
                                            data-value="{{ $color }}">

                                            <span class="pd-color-dot"></span>
                                            {{ $color }}

                                        </button>
                                    @endforeach
                                </div>

                            </div>
                        @endif

                        {{-- FALLBACK --}}
                        @if ($versions->isEmpty() && $colors->isEmpty())
                            <div class="pd-option-group">

                                <div class="pd-option-title">
                                    Phiên bản sản phẩm
                                </div>

                                <div class="pd-option-list">
                                    @foreach ($parsedVariants as $item)
                                        <button type="button"
                                            class="pd-option pd-fallback-option {{ $selectedVariant && $selectedVariant->variant_id == $item['variant']->variant_id ? 'active' : '' }}"
                                            data-variant-id="{{ $item['variant']->variant_id }}">

                                            {{ $item['variant']->variant_name }}

                                        </button>
                                    @endforeach
                                </div>

                            </div>
                        @endif

                    </div>

                    {{-- VARIANT DATA FOR JAVASCRIPT --}}
                    <div class="pd-variants" id="pdVariantData" hidden>

                        @foreach ($parsedVariants as $item)
                            @php
                                $variant = $item['variant'];

                                $variantBasePrice = (float) ($variant->price ?? 0);
                                $variantSalePrice = $variant->sale_price ?? null;

                                $variantSellingPrice =
                                    $variantSalePrice !== null &&
                                    $variantSalePrice > 0 &&
                                    $variantSalePrice < $variantBasePrice
                                        ? $variantSalePrice
                                        : $variantBasePrice;

                                $variantDiscount =
                                    $variantSalePrice !== null &&
                                    $variantSalePrice > 0 &&
                                    $variantSalePrice < $variantBasePrice
                                        ? round((($variantBasePrice - $variantSalePrice) / $variantBasePrice) * 100)
                                        : 0;

                                $variantImage = !empty($variant->image) ? $imageUrl($variant->image) : $mainImageUrl;
                            @endphp

                            <button type="button"
                                class="pd-variant {{ $selectedVariant && $selectedVariant->variant_id == $variant->variant_id ? 'active' : '' }}"
                                data-variant-id="{{ $variant->variant_id }}" data-name="{{ $variant->variant_name }}"
                                data-version="{{ $item['version'] }}" data-color="{{ $item['color'] }}"
                                data-price="{{ $variantSellingPrice }}"
                                data-old-price="{{ $variantDiscount > 0 ? $variantBasePrice : '' }}"
                                data-discount="{{ $variantDiscount }}" data-stock="{{ $variant->stock }}"
                                data-sku="{{ $variant->sku }}" data-image="{{ $variantImage }}">
                            </button>
                        @endforeach

                    </div>

                @endif

                {{-- STOCK --}}
                <div class="pd-stock-row">

                    <span>Tình trạng tồn kho:</span>

                    <span class="pd-stock-badge" id="pdStock">

                        @if ($stock > 0)
                            <i class="bi bi-box-seam"></i>
                            Còn hàng ({{ $stock }} sản phẩm sẵn sàng giao ngay)
                        @else
                            <i class="bi bi-x-circle"></i>
                            Hết hàng
                        @endif

                    </span>

                </div>

                {{-- PROMOTION --}}
                <div class="pd-promotion">

                    <div class="pd-promotion-title">
                        <i class="bi bi-stars"></i>
                        Thông tin ưu đãi:
                    </div>

                    <ul>
                        <li>
                            Sản phẩm chính hãng, có nguồn gốc rõ ràng.
                        </li>

                        <li>
                            Hỗ trợ tư vấn và hướng dẫn sử dụng sản phẩm.
                        </li>

                        <li>
                            Chính sách bảo hành theo quy định của cửa hàng.
                        </li>
                    </ul>

                </div>

                {{-- QUANTITY --}}
                <div class="pd-quantity-row">

                    <span>Số lượng:</span>

                    <div class="pd-quantity-control">

                        <button type="button" id="pdDecrease" aria-label="Giảm số lượng">
                            -
                        </button>

                        <input type="number" id="pdQuantity" value="1" min="1" max="{{ max(1, $stock) }}"
                            readonly>

                        <button type="button" id="pdIncrease" aria-label="Tăng số lượng">
                            +
                        </button>

                    </div>

                </div>

                {{-- CART FORM --}}
                <form id="pdCartForm" action="{{ route('cart.add', $product->product_id) }}" method="POST" hidden>

                    @csrf

                    <input type="hidden" name="variant_id" id="pdCartVariantId"
                        value="{{ $selectedVariant->variant_id ?? '' }}">

                    <input type="hidden" name="quantity" id="pdCartQuantity" value="1">

                    <input type="hidden" name="buy_now" id="pdCartBuyNow" value="0">

                </form>

                {{-- ACTIONS --}}
                <div class="pd-action-buttons">

                    <button type="button" class="pd-add-cart" id="pdAddCart" {{ $stock <= 0 ? 'disabled' : '' }}>

                        <i class="bi bi-cart3"></i>
                        Thêm Vào Giỏ Hàng

                    </button>

                    <button type="button" class="pd-buy-now" id="pdBuyNow" {{ $stock <= 0 ? 'disabled' : '' }}>

                        <i class="bi bi-lightning-charge"></i>
                        Mua Ngay Giao Tận Nơi

                    </button>

                </div>

                {{-- POLICIES --}}
                <div class="pd-policies">

                    <div>
                        <i class="bi bi-shield-check"></i>
                        <span>Bảo hành theo chính sách sản phẩm</span>
                    </div>

                    <div>
                        <i class="bi bi-arrow-repeat"></i>
                        <span>Hỗ trợ đổi trả theo quy định</span>
                    </div>

                    <div>
                        <i class="bi bi-truck"></i>
                        <span>Hỗ trợ giao hàng</span>
                    </div>

                </div>

            </div>

        </section>

        {{-- SPECIFICATIONS / DESCRIPTION / REVIEWS --}}
        <section class="pd-details-card" id="pd-details">

            <div class="pd-detail-tabs" role="tablist">

                <button type="button" class="pd-detail-tab active" data-tab="specifications">
                    Thông Tin Sản Phẩm
                </button>

                <button type="button" class="pd-detail-tab" data-tab="description">
                    Mô Tả Chi Tiết
                </button>

                <button type="button" class="pd-detail-tab" data-tab="reviews" id="pd-reviews">

                    Đánh Giá &amp; Nhận Xét
                    <span class="pd-review-number">{{ $reviewCount }}</span>

                </button>

            </div>

            {{-- SPECIFICATIONS --}}
            <div class="pd-tab-content active" id="pdTabSpecifications">

                <h2 class="pd-spec-title">
                    <i class="bi bi-cpu"></i>
                    Thông tin sản phẩm
                </h2>

                <div class="pd-spec-table">

                    <div class="pd-spec-row">
                        <div>Tên sản phẩm</div>
                        <div>{{ $product->name }}</div>
                    </div>

                    <div class="pd-spec-row">
                        <div>Danh mục</div>
                        <div>{{ $product->category_name ?? 'Chưa phân loại' }}</div>
                    </div>

                    <div class="pd-spec-row">
                        <div>Mã sản phẩm</div>
                        <div>{{ $product->product_id }}</div>
                    </div>

                    <div class="pd-spec-row">
                        <div>Giá niêm yết</div>
                        <div>{{ $formatPrice($product->base_price) }}</div>
                    </div>

                    <div class="pd-spec-row">
                        <div>Giá khuyến mãi</div>
                        <div>
                            @if ($product->sale_price && $product->sale_price > 0)
                                {{ $formatPrice($product->sale_price) }}
                            @else
                                Không có
                            @endif
                        </div>
                    </div>

                    <div class="pd-spec-row">
                        <div>Tồn kho sản phẩm</div>
                        <div>{{ $product->stock }}</div>
                    </div>

                    <div class="pd-spec-row">
                        <div>Trạng thái</div>
                        <div>
                            {{ $product->status === 'active' ? 'Đang kinh doanh' : 'Ngừng kinh doanh' }}
                        </div>
                    </div>

                    @if ($selectedVariant)
                        <div class="pd-spec-row">
                            <div>Phiên bản</div>
                            <div id="pdSpecVariantName">
                                {{ $selectedVariant->variant_name }}
                            </div>
                        </div>

                        <div class="pd-spec-row">
                            <div>SKU</div>
                            <div id="pdSpecSku">
                                {{ $selectedVariant->sku }}
                            </div>
                        </div>
                    @endif

                </div>

            </div>

            {{-- DESCRIPTION --}}
            <div class="pd-tab-content" id="pdTabDescription">

                <h2 class="pd-spec-title">
                    <i class="bi bi-file-text"></i>
                    Mô tả chi tiết sản phẩm
                </h2>

                <div class="pd-description">

                    @if (!empty($product->description))
                        {!! $product->description !!}
                    @else
                        <p>Sản phẩm chưa có mô tả chi tiết.</p>
                    @endif

                </div>

            </div>


            {{-- REVIEWS --}}
            <div class="pd-tab-content" id="pdTabReviews">

                <h2 class="pd-spec-title">
                    <i class="bi bi-star"></i>
                    Đánh giá từ khách hàng
                </h2>

                {{-- TỔNG QUAN ĐÁNH GIÁ --}}
                <div class="pd-review-summary">

                    <div class="pd-review-summary-score">
                        <strong>
                            {{ $averageRating > 0 ? number_format($averageRating, 1) : '0' }}
                        </strong>
                        <span>/ 5</span>
                    </div>

                    <div class="pd-review-summary-info">

                        <div class="pd-review-stars">
                            @for ($star = 1; $star <= 5; $star++)
                                {{ $star <= round($averageRating) ? '★' : '☆' }}
                            @endfor
                        </div>

                        <p>
                            {{ $reviewCount > 0 ? $reviewCount . ' đánh giá đã được duyệt' : 'Chưa có đánh giá nào cho sản phẩm này.' }}
                        </p>

                    </div>

                    {{-- GIỮ NGUYÊN ĐIỀU KIỆN ĐĂNG NHẬP --}}
                    @auth
                        <button type="button" class="pd-open-review-modal" id="pdOpenReviewModal">

                            <i class="bi bi-chat-square-text"></i>
                            Viết đánh giá sản phẩm

                        </button>
                    @else
                        <button type="button" class="pd-open-review-modal" onclick="requireLoginToReview()">

                            <i class="bi bi-chat-square-text"></i>
                            Viết đánh giá sản phẩm

                        </button>
                    @endauth

                </div>

                {{-- DANH SÁCH BÌNH LUẬN --}}
                <div class="pd-comment-list">

                    @if ($reviews->isNotEmpty())

                        @foreach ($reviews as $review)
                            <div class="pd-comment">

                                {{-- AVATAR --}}
                                <div class="pd-comment-avatar">
                                    {{ mb_strtoupper(mb_substr($review->fullname ?? 'K', 0, 1)) }}
                                </div>

                                <div class="pd-comment-content">

                                    {{-- NỘI DUNG BÌNH LUẬN --}}
                                    <div class="pd-comment-bubble">

                                        <strong>
                                            {{ $review->fullname }}
                                        </strong>

                                        {{-- SỐ SAO --}}
                                        <div class="pd-comment-stars">
                                            @for ($star = 1; $star <= 5; $star++)
                                                {{ $star <= (int) $review->rating ? '★' : '☆' }}
                                            @endfor
                                        </div>

                                        {{-- TIÊU ĐỀ --}}
                                        @if (!empty($review->title))
                                            <h4>{{ $review->title }}</h4>
                                        @endif

                                        {{-- NỘI DUNG --}}
                                        <p>{{ $review->comment }}</p>

                                        {{-- ẢNH ĐÁNH GIÁ --}}
                                        @if ($review->images->isNotEmpty())
                                            <div class="pd-comment-images">

                                                @foreach ($review->images as $image)
                                                    <img src="{{ $imageUrl($image) }}" alt="Ảnh đánh giá"
                                                        loading="lazy">
                                                @endforeach

                                            </div>
                                        @endif

                                    </div>

                                    {{-- THỜI GIAN VÀ THÔNG TIN --}}
                                    <div class="pd-comment-actions">

                                        <span>
                                            {{ \Carbon\Carbon::parse($review->created_at)->format('d/m/Y H:i') }}
                                        </span>

                                        <span class="pd-comment-verified">
                                            <i class="bi bi-patch-check-fill"></i>
                                            Đã xác thực mua hàng
                                        </span>

                                    </div>

                                    {{-- PHẢN HỒI CỦA CỬA HÀNG --}}
                                    @foreach ($review->replies as $reply)
                                        <div class="pd-comment-reply">

                                            <div class="pd-comment-reply-avatar">
                                                <i class="bi bi-shop"></i>
                                            </div>

                                            <div class="pd-comment-reply-content">

                                                <div class="pd-comment-bubble">

                                                    <strong>
                                                        <i class="bi bi-patch-check-fill"></i>
                                                        {{ $reply->fullname }}
                                                        <span class="pd-store-label">Cửa hàng</span>
                                                    </strong>

                                                    <p>{{ $reply->content }}</p>

                                                </div>

                                            </div>

                                        </div>
                                    @endforeach

                                </div>

                            </div>
                        @endforeach
                    @else
                        {{-- CHƯA CÓ ĐÁNH GIÁ --}}
                        <div class="pd-comment-empty">

                            <div class="pd-comment-empty-icon">
                                <i class="bi bi-chat-square-text"></i>
                            </div>

                            <strong>Chưa có đánh giá</strong>

                            <p>
                                Hãy là người đầu tiên chia sẻ trải nghiệm
                                của bạn về sản phẩm này.
                            </p>

                        </div>

                    @endif

                </div>

            </div>


        </section>

        {{-- RELATED PRODUCTS --}}
        <section class="pd-related-section">

            <h2>Sản phẩm liên quan</h2>

            <div class="pd-related-grid">

                @forelse ($relatedProducts as $related)
                    @php
                        $relatedBasePrice = $related->base_price ?? 0;
                        $relatedSalePrice = $related->sale_price ?? null;

                        $relatedSellingPrice =
                            $relatedSalePrice !== null && $relatedSalePrice > 0 && $relatedSalePrice < $relatedBasePrice
                                ? $relatedSalePrice
                                : $relatedBasePrice;
                    @endphp

                    <a href="{{ route('products.show', $related->product_id) }}" class="pd-related-card">

                        <div class="pd-related-image">

                            <img src="{{ !empty($related->product_image) ? $imageUrl($related->product_image) : asset('images/no-image.png') }}"
                                alt="{{ $related->name }}">

                        </div>

                        <div class="pd-related-info">

                            <span>ElectroTech</span>

                            <h3>{{ $related->name }}</h3>

                            <strong>
                                {{ $formatPrice($relatedSellingPrice) }}
                            </strong>

                        </div>

                    </a>

                @empty

                    <p>Chưa có sản phẩm liên quan.</p>
                @endforelse

            </div>

        </section>
        {{-- REVIEW MODAL --}}
        <div class="pd-review-modal" id="pdReviewModal" aria-hidden="true">

            <div class="pd-review-overlay" data-close-review></div>

            <div class="pd-review-dialog" role="dialog" aria-modal="true" aria-labelledby="pdReviewModalTitle">

                <div class="pd-review-modal-header">

                    <div>

                        <span class="pd-review-modal-eyebrow">
                            ELECTROTECH CUSTOMER REVIEW
                        </span>

                        <h2 id="pdReviewModalTitle">
                            Viết đánh giá sản phẩm
                        </h2>

                        <p>
                            Chia sẻ trải nghiệm của bạn để giúp khách hàng khác.
                        </p>

                    </div>

                    <button type="button" class="pd-review-close" id="pdCloseReviewModal"
                        aria-label="Đóng cửa sổ đánh giá">

                        <i class="bi bi-x-lg"></i>

                    </button>

                </div>

                <form id="pdReviewForm" action="{{ route('products.reviews.store', $product->product_id) }}"
                    method="POST" enctype="multipart/form-data">

                    @csrf

                    {{-- PRODUCT --}}
                    <div class="pd-review-product">

                        <img id="pdReviewProductImage" src="{{ $mainImageUrl }}" alt="{{ $product->name }}">

                        <div class="pd-review-product-info">

                            <span class="pd-review-product-label">
                                SẢN PHẨM ĐANG ĐÁNH GIÁ
                            </span>

                            <h3>{{ $product->name }}</h3>

                            <p id="pdReviewVariant">
                                {{ $selectedVariantName }}
                            </p>

                            <strong id="pdReviewProductPrice">
                                {{ $formatPrice($sellingPrice) }}
                            </strong>

                        </div>

                        <i class="bi bi-patch-check-fill pd-review-verified-icon"></i>

                    </div>

                    {{-- STAR RATING --}}
                    <div class="pd-review-field">

                        <label class="pd-review-label">
                            Mức độ hài lòng <span>*</span>
                        </label>

                        <div class="pd-review-star-picker" id="pdReviewStarPicker" role="group"
                            aria-label="Chọn số sao đánh giá">

                            @for ($star = 1; $star <= 5; $star++)
                                <button type="button" class="pd-review-star {{ $star <= 5 ? 'active' : '' }}"
                                    data-star="{{ $star }}" aria-label="{{ $star }} sao"
                                    aria-pressed="{{ $star === 5 ? 'true' : 'false' }}">

                                    <i class="bi bi-star-fill"></i>

                                </button>
                            @endfor

                        </div>

                        <div class="pd-review-rating-caption" id="pdReviewRatingCaption">
                            Tuyệt vời - Rất hài lòng
                        </div>

                        <input type="hidden" name="rating" id="pdReviewRating" value="5">

                        <p class="pd-review-error" id="pdReviewRatingError"></p>

                    </div>

                    {{-- TITLE --}}
                    <div class="pd-review-field">

                        <label for="pdReviewTitle" class="pd-review-label">
                            Tiêu đề đánh giá <span>*</span>
                        </label>

                        <input type="text" name="title" id="pdReviewTitle" maxlength="100"
                            placeholder="Ví dụ: Sản phẩm tốt, đáng mua..." required>

                        <div class="pd-review-input-footer">

                            <span class="pd-review-error" id="pdReviewTitleError"></span>

                            <span>
                                <span id="pdReviewTitleCount">0</span>/100
                            </span>

                        </div>

                    </div>

                    {{-- CONTENT --}}
                    <div class="pd-review-field">

                        <label for="pdReviewContent" class="pd-review-label">
                            Nội dung nhận xét <span>*</span>
                        </label>

                        <textarea name="content" id="pdReviewContent" rows="4" minlength="10" maxlength="1500"
                            placeholder="Chia sẻ trải nghiệm sử dụng sản phẩm..." required></textarea>

                        <div class="pd-review-input-footer">

                            <span class="pd-review-error" id="pdReviewContentError"></span>

                            <span>
                                <span id="pdReviewContentCount">0</span>/1500
                            </span>

                        </div>

                    </div>

                    {{-- IMAGES --}}
                    <div class="pd-review-field">

                        <label class="pd-review-label">
                            Hình ảnh thực tế

                            <span class="pd-review-optional">
                                (Tùy chọn)
                            </span>
                        </label>

                        <label for="pdReviewImages" class="pd-review-upload">

                            <i class="bi bi-cloud-arrow-up"></i>

                            <strong>Nhấn để tải ảnh lên</strong>

                            <span>
                                PNG, JPG, WEBP · Tối đa 5 ảnh, mỗi ảnh 5MB
                            </span>

                        </label>

                        <input type="file" id="pdReviewImages" name="images[]"
                            accept="image/png,image/jpeg,image/webp" multiple hidden>

                        <div class="pd-review-image-preview" id="pdReviewImagePreview"></div>

                        <p class="pd-review-error" id="pdReviewImagesError"></p>

                    </div>

                    {{-- CONFIRM --}}
                    <label class="pd-review-confirm">

                        <input type="checkbox" name="confirmed_purchase" id="pdReviewConfirmed">

                        <span>
                            Tôi xác nhận đánh giá dựa trên trải nghiệm thực tế
                            với sản phẩm và đồng ý với

                            <a href="{{ url('/privacy-policy') }}" target="_blank">
                                chính sách đánh giá
                            </a>

                            của ElectroTech.
                        </span>

                    </label>

                    <p class="pd-review-error" id="pdReviewConfirmError"></p>

                    <div class="pd-review-modal-footer">

                        <button type="button" class="pd-review-cancel" data-close-review>
                            Hủy bỏ
                        </button>

                        <div id="pdReviewProductError" class="alert alert-danger d-none mt-3 mb-3" role="alert">
                        </div>

                        <button type="submit" class="pd-review-submit">

                            <i class="bi bi-send-fill"></i>
                            Gửi đánh giá

                        </button>

                    </div>

                </form>

            </div>

        </div>
        {{-- PRODUCT ERROR --}}
        <div id="pdReviewProductError" class="pd-review-product-error d-none" role="alert" aria-live="assertive">

            <i class="bi bi-exclamation-triangle-fill"></i>

            <div>
                <strong>Chưa đủ điều kiện đánh giá</strong>
                <p></p>
            </div>
        </div>
    </div>

    @guest
        <script>
            function requireLoginToReview() {
                const confirmLogin = confirm(
                    'Bạn cần đăng nhập tài khoản để viết đánh giá sản phẩm. Bạn có muốn đăng nhập ngay không?'
                );

                if (confirmLogin) {
                    window.location.href = "{{ route('login') }}";
                }
            }
        </script>
    @endguest

    {{-- PRODUCT DETAIL JAVASCRIPT --}}
    <script src="{{ asset('js/product-detail.js') }}" defer></script>

@endsection
