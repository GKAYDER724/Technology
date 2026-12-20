
/**
 * ElectroTech - Product Detail Interactions
 * File: public/js/product-detail.js
 *
 * Chức năng:
 * - Gallery ảnh sản phẩm.
 * - Chọn biến thể theo 2 cấp: phiên bản -> màu sắc.
 * - Đồng bộ giá, tồn kho, SKU, ảnh và variant_id.
 * - Hiển thị ảnh tương ứng trong lựa chọn màu sắc.
 * - Tăng/giảm số lượng.
 * - Thêm giỏ hàng / mua ngay qua Laravel.
 * - Cập nhật số lượng giỏ hàng tức thời trên header.
 * - Tabs, yêu thích, chia sẻ.
 * - Modal đánh giá, chọn sao, xem trước ảnh và validate.
 */

document.addEventListener('DOMContentLoaded', function () {
    const page = document.querySelector('.product-detail-page');

    if (!page) return;

    const $ = (selector, root = page) => root.querySelector(selector);
    const $$ = (selector, root = page) => [...root.querySelectorAll(selector)];

    /* =====================================================
       1. COMMON HELPERS
    ===================================================== */

    const notify = (message, type = 'info') => {
        if (typeof window.showToast === 'function') {
            window.showToast(message, type);
            return;
        }

        window.alert(message);
    };

    const formatPrice = value => {
        const number = Number(value || 0);
        return new Intl.NumberFormat('vi-VN').format(number) + '₫';
    };

    const numberValue = value => {
        const number = Number(String(value ?? '').replace(/[^\d.-]/g, ''));
        return Number.isFinite(number) ? number : 0;
    };

    const normalize = value => String(value || '')
        .trim()
        .toLocaleLowerCase('vi-VN')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .replace(/\s+/g, ' ');

    /* =====================================================
       2. HEADER CART COUNT
    ===================================================== */

    /**
     * Cập nhật số lượng sản phẩm trên biểu tượng giỏ hàng.
     *
     * Header sử dụng:
     * <span id="etCartCount">...</span>
     *
     * Đồng thời hỗ trợ các phần tử:
     * [data-cart-count]
     */

    function updateHeaderCartCount(count) {
        count = Math.max(0, Number(count) || 0);

        const displayCount = count > 99 ? '99+' : String(count);

        // Badge giỏ hàng trên header.
        const cartBadge = document.getElementById('etCartCount');

        if (cartBadge) {
            cartBadge.textContent = displayCount;
            cartBadge.style.display = count > 0 ? 'inline-flex' : 'none';
        }

        // Đồng bộ những phần tử khác sử dụng data-cart-count.
        document.querySelectorAll('[data-cart-count]').forEach(element => {
            element.textContent = displayCount;

            if (count === 0) {
                element.style.display = 'none';
            } else {
                element.style.display = '';
            }
        });

        // Phát sự kiện cho các thành phần khác nếu cần.
        document.dispatchEvent(new CustomEvent('et:cart-updated', {
            detail: {
                count: count
            }
        }));
    }

    // Cho phép các file JavaScript khác gọi hàm cập nhật.
    window.updateEtCartCount = updateHeaderCartCount;

    /* =====================================================
       3. PRODUCT GALLERY
    ===================================================== */

    const mainImage = $('#pdMainImage');
    const thumbnails = $$('.pd-thumbnail');

    let imageRequestId = 0;

    function changeMainImage(imageUrl) {
        if (!mainImage || !imageUrl) return;

        const requestId = ++imageRequestId;
        const image = new Image();

        image.onload = function () {
            if (requestId !== imageRequestId) return;

            mainImage.src = imageUrl;

            const reviewImage = $('#pdReviewProductImage');

            if (reviewImage) {
                reviewImage.src = imageUrl;
            }
        };

        image.onerror = function () {
            if (requestId !== imageRequestId) return;

            console.error('Không tải được ảnh sản phẩm:', imageUrl);
        };

        image.src = imageUrl;
    }

    thumbnails.forEach(thumbnail => {
        thumbnail.addEventListener('click', function () {
            const imageUrl =
                this.dataset.image ||
                this.dataset.src ||
                this.querySelector('img')?.src;

            if (!imageUrl) return;

            thumbnails.forEach(item => item.classList.remove('active'));
            this.classList.add('active');

            changeMainImage(imageUrl);
        });
    });

    /* =====================================================
       4. VARIANT DATA
    ===================================================== */

    const variantButtons = $$('.pd-variant');

    const variantData = variantButtons.map((button, index) => ({
        element: button,
        index,
        id: String(button.dataset.variantId || ''),
        name: String(button.dataset.name || button.textContent.trim()),
        price: numberValue(button.dataset.price),
        oldPrice: numberValue(button.dataset.oldPrice),
        discount: numberValue(button.dataset.discount),
        stock: Math.max(0, numberValue(button.dataset.stock)),
        sku: String(button.dataset.sku || ''),
        image: String(button.dataset.image || ''),
        version: '',
        color: ''
    }));

    const hasVariants = variantData.length > 0;

    let selectedVariant = null;
    let selectedVersion = '';
    let selectedColor = '';

    function getVariantVersion(variant) {
        return String(
            variant.element.dataset.version ||
            variant.element.dataset.capacity ||
            ''
        ).trim();
    }

    function getVariantColor(variant) {
        return String(variant.element.dataset.color || '').trim();
    }

    function getVariantAttributes(variant) {
        const version = getVariantVersion(variant);
        const color = getVariantColor(variant);

        if (version || color) {
            return { version, color };
        }

        const name = variant.name.trim();
        const separator = name.match(/\s+[-/|]\s+/);

        if (separator) {
            const parts = name.split(/\s+[-/|]\s+/);

            if (parts.length >= 2) {
                const first = parts[0].trim();
                const second = parts.slice(1).join(' ').trim();

                const firstIsCapacity =
                    /\d+\s*(gb|tb|mb|ram)\b/i.test(first);

                const secondIsCapacity =
                    /\d+\s*(gb|tb|mb|ram)\b/i.test(second);

                if (firstIsCapacity && !secondIsCapacity) {
                    return { version: first, color: second };
                }

                if (secondIsCapacity && !firstIsCapacity) {
                    return { version: second, color: first };
                }
            }
        }

        if (/\d+\s*(gb|tb|mb|ram)\b/i.test(name)) {
            return { version: name, color: '' };
        }

        return { version: '', color: '' };
    }

    variantData.forEach(variant => {
        const attributes = getVariantAttributes(variant);

        variant.version = attributes.version;
        variant.color = attributes.color;
    });

    /* =====================================================
       5. VARIANT UI ELEMENTS
    ===================================================== */

    const versionOptions = $$(
        '.pd-version-option, [data-version-option]'
    );

    const colorOptions = $$(
        '.pd-color-option, [data-color-option]'
    );

    function getOptionValue(element, type) {
        if (type === 'version') {
            return String(
                element.dataset.version ||
                element.dataset.value ||
                element.dataset.versionOption ||
                element.textContent.trim()
            ).trim();
        }

        return String(
            element.dataset.color ||
            element.dataset.value ||
            element.dataset.colorOption ||
            element.textContent.trim()
        ).trim();
    }

    function setOptionActive(elements, value, type) {
        elements.forEach(element => {
            const optionValue = getOptionValue(element, type);
            const active = normalize(optionValue) === normalize(value);

            element.classList.toggle('active', active);
            element.classList.toggle('selected', active);

            element.setAttribute(
                'aria-pressed',
                active ? 'true' : 'false'
            );
        });
    }

    function getAvailableVersions() {
        const versions = [];

        variantData.forEach(variant => {
            if (!variant.version) return;

            const exists = versions.some(
                item => normalize(item) === normalize(variant.version)
            );

            if (!exists) versions.push(variant.version);
        });

        return versions;
    }

    function getAvailableColors(version) {
        const colors = [];

        variantData.forEach(variant => {
            if (
                version &&
                normalize(variant.version) !== normalize(version)
            ) {
                return;
            }

            if (!variant.color) return;

            const exists = colors.some(
                item => normalize(item) === normalize(variant.color)
            );

            if (!exists) colors.push(variant.color);
        });

        return colors;
    }

    function findVariant(version, color) {
        return variantData.find(variant => {
            const versionMatches = !version ||
                normalize(variant.version) === normalize(version);

            const colorMatches = !color ||
                normalize(variant.color) === normalize(color);

            return versionMatches && colorMatches;
        }) || null;
    }

    function findBestVariant(version, color) {
        const matches = variantData.filter(variant => {
            const versionMatches = !version ||
                normalize(variant.version) === normalize(version);

            const colorMatches = !color ||
                normalize(variant.color) === normalize(color);

            return versionMatches && colorMatches;
        });

        return matches.find(variant => variant.stock > 0) ||
            matches[0] ||
            null;
    }

    /*
     * Cập nhật trạng thái màu và ảnh minh họa màu.
     *
     * Blade cần có:
     * <img class="pd-color-image" ...>
     */

    function updateColorAvailability() {
        colorOptions.forEach(element => {
            const color = getOptionValue(element, 'color');

            const matchingVariants = variantData.filter(variant => {
                const versionMatches = !selectedVersion ||
                    normalize(variant.version) === normalize(selectedVersion);

                const colorMatches =
                    normalize(variant.color) === normalize(color);

                return versionMatches && colorMatches;
            });

            const available = matchingVariants.length > 0;

            element.disabled = !available;
            element.classList.toggle('disabled', !available);

            element.setAttribute(
                'aria-disabled',
                available ? 'false' : 'true'
            );

            const colorImage = element.querySelector('.pd-color-image');

            if (colorImage && available) {
                const matchingVariant =
                    matchingVariants.find(variant => variant.stock > 0) ||
                    matchingVariants[0];

                const imageUrl =
                    matchingVariant.image ||
                    mainImage?.src ||
                    '';

                if (imageUrl && colorImage.src !== imageUrl) {
                    colorImage.src = imageUrl;
                }

                colorImage.alt = `Màu ${color}`;
            }
        });
    }

    /* =====================================================
       6. UPDATE SELECTED VARIANT
    ===================================================== */

    const priceElement = $('#pdPrice');
    const oldPriceElement = $('#pdOldPrice');
    const selectedVariantElement = $('#pdSelectedVariant');
    const stockElement = $('#pdStock');
    const skuElement = $('#pdSku');
    const quantityInput = $('#pdQuantity');

    const cartVariantInput = $('#pdCartVariantId');
    const reviewVariantInput = $('#pdReviewVariant');
    const reviewPriceElement = $('#pdReviewProductPrice');

    function updateStockDisplay(variant) {
        if (!stockElement) return;

        stockElement.classList.remove(
            'text-danger',
            'text-warning'
        );

        if (!variant || variant.stock <= 0) {
            stockElement.textContent = 'Hết hàng';
            stockElement.classList.add('text-danger');
            return;
        }

        if (variant.stock <= 5) {
            stockElement.textContent =
                `Chỉ còn ${variant.stock} sản phẩm`;

            stockElement.classList.add('text-warning');
        } else {
            stockElement.textContent =
                `Còn ${variant.stock} sản phẩm`;
        }
    }

    function updatePriceDisplay(variant) {
        if (!variant) return;

        if (priceElement) {
            priceElement.textContent = formatPrice(variant.price);
        }

        if (oldPriceElement) {
            if (variant.oldPrice > variant.price && variant.price > 0) {
                oldPriceElement.textContent =
                    formatPrice(variant.oldPrice);

                oldPriceElement.style.display = '';
            } else {
                oldPriceElement.textContent = '';
                oldPriceElement.style.display = 'none';
            }
        }

        if (reviewPriceElement) {
            reviewPriceElement.textContent =
                formatPrice(variant.price);
        }
    }

    function updateSelectedVariant(variant, options = {}) {
        if (!variant) return;

        selectedVariant = variant;

        variantButtons.forEach(button => {
            button.classList.toggle(
                'active',
                button === variant.element
            );
        });

        if (cartVariantInput) {
            cartVariantInput.value = variant.id;
        }

        if (reviewVariantInput && 'value' in reviewVariantInput) {
            reviewVariantInput.value = variant.id;
        }

        if (selectedVariantElement) {
            const parts = [];

            if (variant.version) parts.push(variant.version);
            if (variant.color) parts.push(variant.color);

            selectedVariantElement.textContent =
                parts.length > 0
                    ? parts.join(' - ')
                    : variant.name;
        }

        if (skuElement) {
            skuElement.textContent = variant.sku || '';
        }

        updatePriceDisplay(variant);
        updateStockDisplay(variant);

        if (quantityInput) {
            quantityInput.max = Math.max(variant.stock, 1);

            const currentQuantity = Math.max(
                1,
                numberValue(quantityInput.value) || 1
            );

            quantityInput.value = Math.min(
                currentQuantity,
                Math.max(variant.stock, 1)
            );

            if (variant.stock <= 0) {
                quantityInput.value = 1;
            }
        }

        if (variant.image && options.changeImage !== false) {
            changeMainImage(variant.image);

            thumbnails.forEach(item => {
                const thumbnailImage =
                    item.dataset.image ||
                    item.dataset.src ||
                    item.querySelector('img')?.src;

                item.classList.toggle(
                    'active',
                    thumbnailImage === variant.image
                );
            });
        }

        setOptionActive(
            versionOptions,
            variant.version,
            'version'
        );

        setOptionActive(
            colorOptions,
            variant.color,
            'color'
        );

        selectedVersion = variant.version || '';
        selectedColor = variant.color || '';

        updateColorAvailability();

        page.dataset.selectedVariantId = variant.id;
    }

    /* =====================================================
       7. TWO-LEVEL VARIANT SELECTION
    ===================================================== */

    function selectVersion(version) {
        selectedVersion = version;
        selectedColor = '';

        const availableColors = getAvailableColors(version);

        if (availableColors.length > 0) {
            const availableVariant = variantData.find(variant =>
                normalize(variant.version) === normalize(version) &&
                variant.stock > 0
            );

            if (availableVariant?.color) {
                selectedColor = availableVariant.color;
            } else {
                selectedColor = availableColors[0];
            }
        }

        let variant = findVariant(version, selectedColor);

        if (!variant) {
            variant = findBestVariant(version, '');
            selectedColor = variant?.color || '';
        }

        if (variant) {
            updateSelectedVariant(variant);
        }

        setOptionActive(versionOptions, version, 'version');
        setOptionActive(colorOptions, selectedColor, 'color');

        updateColorAvailability();
    }

    function selectColor(color) {
        const variant = findVariant(selectedVersion, color) ||
            findBestVariant(selectedVersion, color);

        if (!variant) {
            notify(
                'Phiên bản và màu sắc này hiện không khả dụng.',
                'warning'
            );

            return;
        }

        selectedColor = variant.color || color;

        updateSelectedVariant(variant);

        setOptionActive(
            versionOptions,
            selectedVersion,
            'version'
        );

        setOptionActive(
            colorOptions,
            selectedColor,
            'color'
        );
    }

    versionOptions.forEach(element => {
        element.addEventListener('click', function () {
            if (this.disabled) return;

            const version = getOptionValue(this, 'version');

            if (!version) return;

            selectVersion(version);
        });
    });

    colorOptions.forEach(element => {
        element.addEventListener('click', function () {
            if (this.disabled) return;

            const color = getOptionValue(this, 'color');

            if (!color) return;

            selectColor(color);
        });
    });

    // Tương thích giao diện cũ dùng nút .pd-variant.
    variantButtons.forEach(button => {
        button.addEventListener('click', function () {
            const variant = variantData.find(
                item => item.element === this
            );

            if (!variant) return;

            updateSelectedVariant(variant);
        });
    });

    /* =====================================================
       8. INITIAL VARIANT
    ===================================================== */

    if (hasVariants) {
        const initialVariant =
            variantData.find(variant =>
                variant.element.classList.contains('active') &&
                variant.stock > 0
            ) ||
            variantData.find(variant => variant.stock > 0) ||
            variantData[0];

        if (initialVariant) {
            selectedVersion = initialVariant.version || '';
            selectedColor = initialVariant.color || '';

            updateSelectedVariant(initialVariant);
        }
    } else {
        selectedVariant = null;

        if (cartVariantInput) {
            cartVariantInput.value = '';
        }

        if (reviewVariantInput && 'value' in reviewVariantInput) {
            reviewVariantInput.value = '';
        }

        const productStock = Math.max(
            0,
            numberValue(page.dataset.productStock)
        );

        updateStockDisplay({
            stock: productStock
        });
    }

    /* =====================================================
       9. QUANTITY
    ===================================================== */

    const decreaseButton = $('#pdDecrease');
    const increaseButton = $('#pdIncrease');

    function getCurrentStock() {
        if (hasVariants) {
            return selectedVariant?.stock ?? 0;
        }

        return Math.max(
            0,
            numberValue(page.dataset.productStock)
        );
    }

    function updateQuantity(value) {
        if (!quantityInput) return;

        const stock = getCurrentStock();

        if (stock <= 0) {
            quantityInput.value = 1;
            return;
        }

        const quantity = Math.max(
            1,
            Math.min(stock, numberValue(value) || 1)
        );

        quantityInput.value = quantity;
    }

    decreaseButton?.addEventListener('click', function () {
        const current = numberValue(quantityInput?.value) || 1;

        updateQuantity(current - 1);
    });

    increaseButton?.addEventListener('click', function () {
        const current = numberValue(quantityInput?.value) || 1;

        updateQuantity(current + 1);
    });

    quantityInput?.addEventListener('change', function () {
        updateQuantity(this.value);
    });

    quantityInput?.addEventListener('input', function () {
        this.value = this.value.replace(/[^\d]/g, '');
    });

    /* =====================================================
       10. PRODUCT TABS
    ===================================================== */

    const tabButtons = $$(
        '.pd-detail-tab[data-tab], [data-pd-tab], .pd-tab-button'
    );

    const tabPanels = [
        $('#pdTabSpecifications'),
        $('#pdTabDescription'),
        $('#pdTabReviews'),
        ...$$('[data-pd-panel], .pd-tab-panel')
    ].filter((panel, index, array) =>
        panel && array.indexOf(panel) === index
    );

    const tabIdMap = {
        specifications: 'pdTabSpecifications',
        description: 'pdTabDescription',
        reviews: 'pdTabReviews'
    };

    tabButtons.forEach(button => {
        button.addEventListener('click', function (event) {
            const target =
                this.dataset.tab ||
                this.dataset.pdTab ||
                this.dataset.target ||
                this.getAttribute('href');

            if (!target) return;

            if (
                this.tagName === 'A' &&
                this.getAttribute('href')?.startsWith('#')
            ) {
                event.preventDefault();
            }

            tabButtons.forEach(item => {
                item.classList.remove('active');

                item.setAttribute(
                    'aria-selected',
                    'false'
                );
            });

            tabPanels.forEach(panel => {
                panel.classList.remove('active');
                panel.style.display = 'none';
            });

            this.classList.add('active');

            this.setAttribute(
                'aria-selected',
                'true'
            );

            const panelId =
                tabIdMap[target] ||
                target.replace(/^#/, '');

            const panel = document.getElementById(panelId);

            if (panel) {
                panel.classList.add('active');
                panel.style.display = '';
            }
        });
    });

    /* =====================================================
       11. FAVORITE
    ===================================================== */

    const favoriteButton = $('#pdFavorite');

    favoriteButton?.addEventListener('click', function () {
        this.classList.toggle('active');

        const icon = this.querySelector('i');
        const active = this.classList.contains('active');

        if (icon) {
            icon.classList.toggle('bi-heart', !active);
            icon.classList.toggle('bi-heart-fill', active);
        }

        notify(
            active
                ? 'Đã thêm sản phẩm vào danh sách yêu thích.'
                : 'Đã bỏ sản phẩm khỏi danh sách yêu thích.',
            'success'
        );
    });

    /* =====================================================
       12. SHARE
    ===================================================== */

    const shareButton = $('#pdShare');

    shareButton?.addEventListener('click', async function () {
        const shareData = {
            title: document.title,
            text: page.dataset.productName || document.title,
            url: window.location.href
        };

        try {
            if (navigator.share) {
                await navigator.share(shareData);
            } else if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(
                    window.location.href
                );

                notify(
                    'Đã sao chép liên kết sản phẩm.',
                    'success'
                );
            } else {
                notify(
                    'Trình duyệt không hỗ trợ chia sẻ liên kết.',
                    'warning'
                );
            }
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error('Lỗi chia sẻ sản phẩm:', error);

                notify(
                    'Không thể chia sẻ liên kết sản phẩm.',
                    'error'
                );
            }
        }
    });

    /* =====================================================
       13. ADD TO CART / BUY NOW
    ===================================================== */

    const cartForm = $('#pdCartForm');
    const addCartButton = $('#pdAddCart');
    const buyNowButton = $('#pdBuyNow');

    const cartQuantityInput = $('#pdCartQuantity');
    const cartBuyNowInput = $('#pdCartBuyNow');

    function setButtonLoading(
        button,
        loading,
        loadingText = 'Đang xử lý...'
    ) {
        if (!button) return;

        if (loading) {
            if (!button.dataset.originalText) {
                button.dataset.originalText = button.innerHTML;
            }

            button.disabled = true;
            button.innerHTML = loadingText;
        } else {
            button.disabled = false;

            if (button.dataset.originalText) {
                button.innerHTML = button.dataset.originalText;

                delete button.dataset.originalText;
            }
        }
    }

    function validateCart() {
        if (hasVariants && !selectedVariant) {
            notify(
                'Vui lòng chọn phiên bản sản phẩm.',
                'warning'
            );

            return false;
        }

        const stock = getCurrentStock();

        if (stock <= 0) {
            notify(
                'Sản phẩm hiện đã hết hàng.',
                'warning'
            );

            return false;
        }

        const quantity = Math.max(
            1,
            numberValue(quantityInput?.value) || 1
        );

        if (quantity > stock) {
            notify(
                `Số lượng vượt quá tồn kho (${stock} sản phẩm).`,
                'warning'
            );

            updateQuantity(stock);

            return false;
        }

        return true;
    }

    async function submitCart(isBuyNow = false) {
        if (!cartForm) {
            notify(
                'Không tìm thấy biểu mẫu giỏ hàng.',
                'error'
            );

            return;
        }

        if (!validateCart()) return;

        const quantity = Math.max(
            1,
            numberValue(quantityInput?.value) || 1
        );

        if (cartVariantInput) {
            cartVariantInput.value = selectedVariant?.id || '';
        }

        if (cartQuantityInput) {
            cartQuantityInput.value = quantity;
        }

        if (cartBuyNowInput) {
            cartBuyNowInput.value = isBuyNow ? '1' : '0';
        }

        const button = isBuyNow
            ? buyNowButton
            : addCartButton;

        setButtonLoading(
            button,
            true,
            isBuyNow
                ? 'Đang xử lý...'
                : 'Đang thêm...'
        );

        try {
            const formData = new FormData(cartForm);

            const response = await fetch(cartForm.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                credentials: 'same-origin'
            });

            let result = {};

            try {
                result = await response.json();
            } catch (error) {
                throw new Error(
                    'Máy chủ trả về dữ liệu không hợp lệ.'
                );
            }

            if (!response.ok || result.success === false) {
                throw new Error(
                    result.message ||
                    result.error ||
                    'Không thể thêm sản phẩm vào giỏ hàng.'
                );
            }

            /*
             * CẬP NHẬT GIỎ HÀNG TỨC THỜI
             *
             * Lấy cart_count từ Laravel.
             * Không tự cộng 1 vì số lượng có thể lớn hơn 1
             * hoặc sản phẩm đã tồn tại trong giỏ hàng.
             */

            if (
                result.cart_count !== undefined &&
                result.cart_count !== null
            ) {
                updateHeaderCartCount(result.cart_count);
            }

            // Mua ngay: chuyển đến trang checkout.
            if (isBuyNow) {
                if (result.redirect) {
                    window.location.href = result.redirect;
                } else {
                    window.location.href = '/checkout';
                }

                return;
            }

            notify(
                result.message ||
                'Đã thêm sản phẩm vào giỏ hàng.',
                'success'
            );

        } catch (error) {
            notify(
                error.message ||
                'Có lỗi xảy ra. Vui lòng thử lại.',
                'error'
            );
        } finally {
            setButtonLoading(button, false);
        }
    }

    addCartButton?.addEventListener('click', function (event) {
        event.preventDefault();

        submitCart(false);
    });

    buyNowButton?.addEventListener('click', function (event) {
        event.preventDefault();

        submitCart(true);
    });

    /* =====================================================
       14. REVIEW MODAL
    ===================================================== */

    const reviewModal = $('#pdReviewModal');
    const reviewForm = $('#pdReviewForm');

    const reviewOpenButtons = $$(
        '[data-bs-target="#pdReviewModal"], #pdOpenReview, #pdOpenReviewModal'
    );

    const reviewCloseButtons = $$(
        '[data-bs-dismiss="modal"], .pd-review-close, [data-close-review]',
        reviewModal || page
    );

    function removeReviewBackdrop() {
        document
            .querySelectorAll('[data-pd-review-backdrop]')
            .forEach(element => element.remove());
    }

    function openReviewModal() {
        if (!reviewModal) return;

        reviewModal.classList.add('show', 'is-open');

        reviewModal.style.display = 'block';

        reviewModal.setAttribute(
            'aria-hidden',
            'false'
        );

        document.body.classList.add(
            'modal-open',
            'pd-review-modal-open'
        );

        removeReviewBackdrop();

        const backdrop = document.createElement('div');

        backdrop.className = 'modal-backdrop fade show';

        backdrop.dataset.pdReviewBackdrop = 'true';

        document.body.appendChild(backdrop);

        backdrop.addEventListener(
            'click',
            closeReviewModal
        );

        const activeVariant = selectedVariant;

        if (activeVariant) {
            if (
                reviewVariantInput &&
                'value' in reviewVariantInput
            ) {
                reviewVariantInput.value = activeVariant.id;
            }

            if (reviewPriceElement) {
                reviewPriceElement.textContent =
                    formatPrice(activeVariant.price);
            }
        }

        const reviewImage = $('#pdReviewProductImage');

        if (reviewImage && mainImage) {
            reviewImage.src = mainImage.src;
        }

        window.setTimeout(() => {
            $('#pdReviewTitle')?.focus();
        }, 100);
    }

    function closeReviewModal() {
        if (!reviewModal) return;

        reviewModal.classList.remove(
            'show',
            'is-open'
        );

        reviewModal.style.display = 'none';

        reviewModal.setAttribute(
            'aria-hidden',
            'true'
        );

        document.body.classList.remove(
            'modal-open',
            'pd-review-modal-open'
        );

        removeReviewBackdrop();
    }

    reviewOpenButtons.forEach(button => {
        button.addEventListener('click', function (event) {
            event.preventDefault();

            openReviewModal();
        });
    });

    reviewCloseButtons.forEach(button => {
        button.addEventListener('click', function (event) {
            if (this.matches('a')) {
                event.preventDefault();
            }

            closeReviewModal();
        });
    });

    document.addEventListener('keydown', function (event) {
        if (
            event.key === 'Escape' &&
            reviewModal?.classList.contains('show')
        ) {
            closeReviewModal();
        }
    });

    /* =====================================================
       15. REVIEW STAR RATING
    ===================================================== */

    const reviewRatingInput = $('#pdReviewRating');
    const reviewStars = $$('.pd-review-star');

    function getStarValue(star) {
        return numberValue(
            star.dataset.star ||
            star.dataset.rating
        );
    }

    function updateReviewStars(rating) {
        const selectedRating = Math.max(
            0,
            Math.min(5, numberValue(rating))
        );

        reviewStars.forEach(star => {
            const value = getStarValue(star);

            const active = value <= selectedRating;

            star.classList.toggle('active', active);

            const icon = star.querySelector('i');

            if (icon) {
                icon.classList.toggle(
                    'bi-star-fill',
                    active
                );

                icon.classList.toggle(
                    'bi-star',
                    !active
                );
            }

            star.setAttribute(
                'aria-pressed',
                value === selectedRating
                    ? 'true'
                    : 'false'
            );
        });

        if (reviewRatingInput) {
            reviewRatingInput.value = selectedRating;
        }

        const captions = {
            1: 'Rất không hài lòng',
            2: 'Không hài lòng',
            3: 'Bình thường',
            4: 'Hài lòng',
            5: 'Tuyệt vời - Rất hài lòng'
        };

        const caption = $('#pdReviewRatingCaption');

        if (caption) {
            caption.textContent =
                captions[selectedRating] || '';
        }
    }

    reviewStars.forEach(star => {
        star.addEventListener('click', function () {
            const rating = getStarValue(this);

            updateReviewStars(rating);

            clearFieldError('pdReviewRatingError');
        });

        star.addEventListener('mouseenter', function () {
            const rating = getStarValue(this);

            reviewStars.forEach(item => {
                item.classList.toggle(
                    'hover',
                    getStarValue(item) <= rating
                );
            });
        });

        star.addEventListener('mouseleave', function () {
            reviewStars.forEach(item => {
                item.classList.remove('hover');
            });
        });
    });

    /* =====================================================
       16. REVIEW COUNTERS
    ===================================================== */

    const reviewTitleInput = $('#pdReviewTitle');
    const reviewContentInput = $('#pdReviewContent');

    const reviewTitleCount = $('#pdReviewTitleCount');
    const reviewContentCount = $('#pdReviewContentCount');

    function updateCounter(input, counter) {
        if (!input || !counter) return;

        counter.textContent = input.value.length;
    }

    reviewTitleInput?.addEventListener('input', function () {
        updateCounter(this, reviewTitleCount);

        clearFieldError('pdReviewTitleError');
    });

    reviewContentInput?.addEventListener('input', function () {
        updateCounter(this, reviewContentCount);

        clearFieldError('pdReviewContentError');
    });

    /* =====================================================
       17. REVIEW IMAGE PREVIEW
    ===================================================== */

    const reviewImagesInput = $('#pdReviewImages');
    const reviewImagePreview = $('#pdReviewImagePreview');

    let reviewImageFiles = [];
    let reviewObjectUrls = [];

    function clearReviewObjectUrls() {
        reviewObjectUrls.forEach(url => {
            URL.revokeObjectURL(url);
        });

        reviewObjectUrls = [];
    }

    function renderReviewImagePreview() {
        if (!reviewImagePreview) return;

        clearReviewObjectUrls();

        reviewImagePreview.replaceChildren();

        reviewImageFiles.forEach((file, index) => {
            const wrapper = document.createElement('div');

            wrapper.className = 'pd-review-preview-item';

            const image = document.createElement('img');

            const objectUrl = URL.createObjectURL(file);

            reviewObjectUrls.push(objectUrl);

            image.src = objectUrl;

            image.alt = `Ảnh đánh giá ${index + 1}`;

            const removeButton = document.createElement('button');

            removeButton.type = 'button';

            removeButton.className =
                'pd-review-remove-image';

            removeButton.innerHTML = '&times;';

            removeButton.setAttribute(
                'aria-label',
                `Xóa ảnh ${index + 1}`
            );

            removeButton.addEventListener('click', function () {
                reviewImageFiles.splice(index, 1);

                syncReviewImageInput();

                renderReviewImagePreview();
            });

            wrapper.append(
                image,
                removeButton
            );

            reviewImagePreview.appendChild(wrapper);
        });
    }

    function syncReviewImageInput() {
        if (
            !reviewImagesInput ||
            typeof DataTransfer === 'undefined'
        ) {
            return;
        }

        const transfer = new DataTransfer();

        reviewImageFiles.forEach(file => {
            transfer.items.add(file);
        });

        reviewImagesInput.files = transfer.files;
    }

    reviewImagesInput?.addEventListener('change', function () {
        const files = [...this.files];

        const maxFiles = 5;

        const maxSize = 5 * 1024 * 1024;

        const validFiles = [];

        for (const file of files) {
            if (
                ![
                    'image/jpeg',
                    'image/png',
                    'image/webp'
                ].includes(file.type)
            ) {
                notify(
                    `Ảnh "${file.name}" không đúng định dạng JPG, PNG hoặc WEBP.`,
                    'warning'
                );

                continue;
            }

            if (file.size > maxSize) {
                notify(
                    `Ảnh "${file.name}" vượt quá dung lượng 5MB.`,
                    'warning'
                );

                continue;
            }

            validFiles.push(file);
        }

        const remaining = Math.max(
            0,
            maxFiles - reviewImageFiles.length
        );

        if (validFiles.length > remaining) {
            notify(
                'Bạn chỉ được tải tối đa 5 ảnh đánh giá.',
                'warning'
            );
        }

        reviewImageFiles = [
            ...reviewImageFiles,
            ...validFiles.slice(0, remaining)
        ];

        syncReviewImageInput();

        renderReviewImagePreview();

        clearFieldError('pdReviewImagesError');
    });

    /* =====================================================
       18. REVIEW INLINE VALIDATION
    ===================================================== */

    const reviewErrorIds = [
        'pdReviewRatingError',
        'pdReviewTitleError',
        'pdReviewContentError',
        'pdReviewImagesError',
        'pdReviewConfirmError',
        'pdReviewProductError'
    ];

    function clearFieldError(errorId) {
        const errorElement = $('#' + errorId);

        if (errorElement) {
            errorElement.textContent = '';
            errorElement.style.display = 'none';
        }

        const inputId = errorId.replace('Error', '');

        const input = $('#' + inputId);

        input?.classList.remove('is-invalid');
    }

    function showFieldError(errorId, message) {
        const errorElement = document.getElementById(errorId);

        if (errorElement) {
            if (errorId === 'pdReviewProductError') {
                const messageElement = errorElement.querySelector('p');

                if (messageElement) {
                    messageElement.textContent = message;
                } else {
                    errorElement.textContent = message;
                }

                errorElement.classList.remove('d-none');
                errorElement.style.display = 'flex';
            } else {
                errorElement.textContent = message;
                errorElement.style.display = 'block';
                errorElement.classList.remove('d-none');
            }
        }

    }

    function clearAllReviewErrors() {
        reviewErrorIds.forEach(clearFieldError);

        $$('.is-invalid', reviewForm || page).forEach(element => {
            element.classList.remove('is-invalid');
        });
    }

    function validateReviewForm() {
        clearAllReviewErrors();

        let valid = true;

        const rating = numberValue(
            reviewRatingInput?.value
        );

        const title = reviewTitleInput?.value.trim() || '';

        const content = reviewContentInput?.value.trim() || '';

        if (rating < 1 || rating > 5) {
            showFieldError(
                'pdReviewRatingError',
                'Vui lòng chọn số sao đánh giá.'
            );

            valid = false;
        }

        if (!title) {
            showFieldError(
                'pdReviewTitleError',
                'Vui lòng nhập tiêu đề đánh giá.'
            );

            valid = false;
        } else if (title.length > 100) {
            showFieldError(
                'pdReviewTitleError',
                'Tiêu đề không được vượt quá 100 ký tự.'
            );

            valid = false;
        }

        if (!content) {
            showFieldError(
                'pdReviewContentError',
                'Vui lòng nhập nội dung đánh giá.'
            );

            valid = false;
        } else if (content.length < 10) {
            showFieldError(
                'pdReviewContentError',
                'Nội dung đánh giá phải có ít nhất 10 ký tự.'
            );

            valid = false;
        } else if (content.length > 1500) {
            showFieldError(
                'pdReviewContentError',
                'Nội dung không được vượt quá 1500 ký tự.'
            );

            valid = false;
        }

        const confirmInput =
            $('#pdReviewConfirmed') ||
            $('#pdReviewConfirm');

        if (
            confirmInput &&
            confirmInput.type === 'checkbox' &&
            !confirmInput.checked
        ) {
            showFieldError(
                'pdReviewConfirmError',
                'Vui lòng xác nhận trước khi gửi đánh giá.'
            );

            valid = false;
        }

        if (!valid) {
            const firstError = $('.is-invalid', reviewForm || page);

            firstError?.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
        }

        return valid;
    }

    /* =====================================================
       19. SUBMIT REVIEW
    ===================================================== */

    reviewForm?.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (!validateReviewForm()) return;

        const submitButton = this.querySelector(
            '[type="submit"], #pdSubmitReview'
        );

        setButtonLoading(
            submitButton,
            true,
            'Đang gửi đánh giá...'
        );

        try {
            const formData = new FormData(this);

            if (reviewImagesInput) {
                formData.delete(reviewImagesInput.name);

                reviewImageFiles.forEach(file => {
                    formData.append(
                        reviewImagesInput.name,
                        file
                    );
                });
            }

            if (selectedVariant) {
                formData.set(
                    'variant_id',
                    selectedVariant.id
                );
            }

            const response = await fetch(this.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                credentials: 'same-origin'
            });

            let result = {};

            try {
                result = await response.json();
            } catch (error) {
                throw new Error(
                    'Máy chủ trả về dữ liệu không hợp lệ.'
                );
            }

            if (response.status === 422) {
                const errors = result.errors || {};

                const fieldMap = {
                    rating: 'pdReviewRatingError',
                    title: 'pdReviewTitleError',
                    content: 'pdReviewContentError',
                    comment: 'pdReviewContentError',
                    images: 'pdReviewImagesError',
                    confirmed_purchase: 'pdReviewConfirmError',
                    product: 'pdReviewProductError',
                    product_id: 'pdReviewProductError',
                    variant_id: 'pdReviewProductError',
                    order_item_id: 'pdReviewProductError'
                };

                Object.entries(errors).forEach(([field, messages]) => {
                    let errorId = fieldMap[field];

                    if (/^images\.\d+$/.test(field)) {
                        errorId = 'pdReviewImagesError';
                    }

                    if (errorId) {
                        showFieldError(
                            errorId,
                            Array.isArray(messages) ? messages[0] : messages
                        );
                    }
                });

                return;
            }

            if (!response.ok || result.success === false) {
                throw new Error(
                    result.message ||
                    'Không thể gửi đánh giá. Vui lòng thử lại.'
                );
            }

            notify(
                result.message ||
                'Đánh giá của bạn đã được gửi thành công.',
                'success'
            );

            closeReviewModal();

            window.location.reload();

        } catch (error) {
            showFieldError(
                'pdReviewProductError',
                error.message ||
                'Có lỗi xảy ra khi gửi đánh giá.'
            );
        } finally {
            setButtonLoading(
                submitButton,
                false
            );
        }
    });

    /* =====================================================
       20. REVIEW FORM RESET
    ===================================================== */

    reviewForm?.addEventListener('reset', function () {
        reviewImageFiles = [];

        clearReviewObjectUrls();

        if (reviewImagePreview) {
            reviewImagePreview.replaceChildren();
        }

        clearAllReviewErrors();

        updateReviewStars(0);

        if (reviewTitleCount) {
            reviewTitleCount.textContent = '0';
        }

        if (reviewContentCount) {
            reviewContentCount.textContent = '0';
        }
    });

    /* =====================================================
       21. INITIAL REVIEW DATA
    ===================================================== */

    if (reviewTitleInput && reviewTitleCount) {
        updateCounter(
            reviewTitleInput,
            reviewTitleCount
        );
    }

    if (reviewContentInput && reviewContentCount) {
        updateCounter(
            reviewContentInput,
            reviewContentCount
        );
    }

    if (reviewRatingInput) {
        updateReviewStars(
            numberValue(reviewRatingInput.value)
        );
    }

    // Khởi tạo trạng thái màu sau khi đã chọn biến thể ban đầu.
    updateColorAvailability();

});

