
/**
 * ElectroStore - Frontend Interactive Scripts
 */

document.addEventListener('DOMContentLoaded', function () {

    // 1. Toast Notification Helper
    window.showToast = function (message, type = 'success') {
        let container = document.getElementById('toast-container');

        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            container.style.position = 'fixed';
            container.style.bottom = '24px';
            container.style.right = '24px';
            container.style.zIndex = '9999';
            container.style.display = 'flex';
            container.style.flexDirection = 'column';
            container.style.gap = '10px';
            document.body.appendChild(container);
        }

        const toast = document.createElement('div');

        const bgColor = type === 'success'
            ? '#10b981'
            : (type === 'danger' ? '#ef4444' : '#2563eb');

        const icon = type === 'success'
            ? 'bi-check-circle-fill'
            : (type === 'danger'
                ? 'bi-x-circle-fill'
                : 'bi-info-circle-fill');

        toast.style.backgroundColor = bgColor;
        toast.style.color = '#ffffff';
        toast.style.padding = '12px 20px';
        toast.style.borderRadius = '8px';
        toast.style.boxShadow = '0 10px 15px -3px rgba(0,0,0,0.2)';
        toast.style.display = 'flex';
        toast.style.alignItems = 'center';
        toast.style.gap = '10px';
        toast.style.fontSize = '0.9rem';
        toast.style.fontWeight = '500';
        toast.style.transition = 'all 0.3s ease';
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(10px)';

        // Dùng textContent để tránh chèn HTML từ message.
        const toastIcon = document.createElement('i');
        toastIcon.className = `bi ${icon} fs-5`;

        const toastText = document.createElement('span');
        toastText.textContent = message;

        toast.append(toastIcon, toastText);
        container.appendChild(toast);

        setTimeout(() => {
            toast.style.opacity = '1';
            toast.style.transform = 'translateY(0)';
        }, 10);

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(10px)';

            setTimeout(() => toast.remove(), 300);
        }, 3500);
    };


    // 2. Product Detail Image Gallery
    const mainGalleryImg = document.getElementById('main-gallery-image');
    const galleryThumbs = document.querySelectorAll('.product-gallery-thumb');

    if (mainGalleryImg && galleryThumbs.length > 0) {
        galleryThumbs.forEach(thumb => {
            thumb.addEventListener('click', function () {
                galleryThumbs.forEach(t => t.classList.remove('active'));
                this.classList.add('active');

                const targetSrc = this.getAttribute('data-img');

                if (targetSrc) {
                    mainGalleryImg.src = targetSrc;
                }
            });
        });
    }


    // 3. Variant Choice Selectors
    const variantButtons = document.querySelectorAll('.variant-choice-btn');

    variantButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            const group = this.getAttribute('data-group');

            document.querySelectorAll(
                `.variant-choice-btn[data-group="${group}"]`
            ).forEach(button => {
                button.classList.remove(
                    'active',
                    'border-primary',
                    'bg-primary-subtle',
                    'text-primary'
                );

                button.classList.add('border-secondary-subtle');
            });

            this.classList.add(
                'active',
                'border-primary',
                'bg-primary-subtle',
                'text-primary'
            );

            this.classList.remove('border-secondary-subtle');
        });
    });


    // 4. Quantity Adjustments (+ / -)
    document.querySelectorAll('.qty-control').forEach(control => {
        const minusBtn = control.querySelector('.qty-minus');
        const plusBtn = control.querySelector('.qty-plus');
        const input = control.querySelector('.qty-input');

        if (minusBtn && plusBtn && input) {
            minusBtn.addEventListener('click', () => {
                let val = parseInt(input.value, 10) || 1;

                if (val > 1) {
                    input.value = val - 1;
                    triggerCartRecalc();
                }
            });

            plusBtn.addEventListener('click', () => {
                let val = parseInt(input.value, 10) || 1;
                const max = parseInt(input.max, 10);

                if (!Number.isNaN(max) && val >= max) {
                    window.showToast(
                        `Bạn chỉ có thể chọn tối đa ${max} sản phẩm.`,
                        'info'
                    );
                    return;
                }

                input.value = val + 1;
                triggerCartRecalc();
            });

            input.addEventListener('change', () => {
                let val = parseInt(input.value, 10) || 1;
                const min = parseInt(input.min, 10) || 1;
                const max = parseInt(input.max, 10);

                val = Math.max(min, val);

                if (!Number.isNaN(max)) {
                    val = Math.min(val, max);
                }

                input.value = val;
            });
        }
    });

    function triggerCartRecalc() {
        const totalSpan = document.getElementById('cart-subtotal-display');

        if (totalSpan) {
            window.showToast(
                'Đã cập nhật số lượng trong giỏ hàng',
                'info'
            );
        }
    }


    // 5. Star Rating Selector (Review Page)
    const starPicker = document.getElementById('star-rating-picker');

    if (starPicker) {
        const stars = starPicker.querySelectorAll('.rating-star-icon');
        const scoreInput = document.getElementById('selected-star-score');
        const scoreLabel = document.getElementById('selected-star-label');

        const labels = {
            1: 'Rất tệ (1/5)',
            2: 'Tệ (2/5)',
            3: 'Bình thường (3/5)',
            4: 'Hài lòng (4/5)',
            5: 'Tuyệt vời, cực kỳ hài lòng (5/5)'
        };

        stars.forEach(star => {
            star.addEventListener('click', function () {
                const val = parseInt(
                    this.getAttribute('data-score'),
                    10
                );

                if (scoreInput) {
                    scoreInput.value = val;
                }

                if (scoreLabel && labels[val]) {
                    scoreLabel.textContent = labels[val];
                }

                stars.forEach(s => {
                    const score = parseInt(
                        s.getAttribute('data-score'),
                        10
                    );

                    if (score <= val) {
                        s.classList.remove('bi-star', 'text-muted');
                        s.classList.add('bi-star-fill', 'text-warning');
                    } else {
                        s.classList.remove(
                            'bi-star-fill',
                            'text-warning'
                        );

                        s.classList.add('bi-star', 'text-muted');
                    }
                });
            });
        });
    }


    // 6. Add to Cart Actions
    document.querySelectorAll('.btn-add-to-cart').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();

            const productName =
                this.getAttribute('data-name') || 'Sản phẩm';

            window.showToast(
                `Đã thêm "${productName}" vào giỏ hàng!`,
                'success'
            );

            const badge = document.querySelector('.badge-counter');

            if (badge) {
                const current = parseInt(badge.textContent, 10) || 0;
                badge.textContent = current + 1;
            }
        });
    });


    // 7. Apply Coupon Button
    const applyCouponBtn = document.getElementById('btn-apply-coupon');

    if (applyCouponBtn) {
        applyCouponBtn.addEventListener('click', function () {
            const input = document.getElementById('coupon-input');
            const code = input
                ? input.value.trim().toUpperCase()
                : '';

            if (!code) {
                window.showToast(
                    'Vui lòng nhập mã giảm giá',
                    'danger'
                );
                return;
            }

            if (code === 'ELECTRO500K' || code === 'TECHWEEKEND') {
                window.showToast(
                    `Áp dụng mã ${code} thành công! Giảm ngay 500.000₫`,
                    'success'
                );
            } else {
                window.showToast(
                    `Mã ưu đãi "${code}" đã được kích hoạt!`,
                    'success'
                );
            }
        });
    }


    // 9. Review Form
    const reviewForm = document.getElementById('submit-review-form');

    if (reviewForm) {
        reviewForm.addEventListener('submit', function (e) {
            e.preventDefault();

            window.showToast(
                'Cảm ơn bạn đã gửi đánh giá sản phẩm!',
                'success'
            );

            setTimeout(() => {
                window.location.reload();
            }, 1200);
        });
    }

    // 10. Profile Update Form
    const profileForm = document.getElementById('profile-update-form');

    if (profileForm) {
        profileForm.addEventListener('submit', function () {
            // Để Laravel nhận form và cập nhật dữ liệu
        });
    }

    // 12. Account Dropdown Menu
    // const accountWrapper = document.querySelector('.et-account-wrapper');
    // const accountToggle = document.getElementById('etAccountToggle');

    // if (accountWrapper && accountToggle) {
    //     const accountDropdown = document.getElementById(
    //         'etAccountDropdown'
    //     );

    //     function closeAccountDropdown() {
    //         accountWrapper.classList.remove('is-open');

    //         accountToggle.setAttribute('aria-expanded', 'false');
    //     }

    //     accountToggle.addEventListener('click', function (event) {
    //         event.preventDefault();
    //         event.stopPropagation();

    //         const isOpen = accountWrapper.classList.toggle('is-open');

    //         accountToggle.setAttribute(
    //             'aria-expanded',
    //             String(isOpen)
    //         );
    //     });

    //     if (accountDropdown) {
    //         accountDropdown.addEventListener('click', function (event) {
    //             event.stopPropagation();
    //         });
    //     }

    //     document.addEventListener('click', function (event) {
    //         if (!accountWrapper.contains(event.target)) {
    //             closeAccountDropdown();
    //         }
    //     });

    //     document.addEventListener('keydown', function (event) {
    //         if (event.key === 'Escape') {
    //             closeAccountDropdown();
    //             accountToggle.focus();
    //         }
    //     });
    // }

    const passwordForm = document.getElementById('profile-password-form');

    if (passwordForm) {
        passwordForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const currentPassword =
                document.getElementById('current-password').value;

            const newPassword =
                document.getElementById('new-password').value;

            const confirmPassword =
                document.getElementById('confirm-password').value;

            if (!currentPassword || !newPassword || !confirmPassword) {
                window.showToast('Vui lòng nhập đầy đủ thông tin.', 'danger');
                return;
            }

            if (newPassword.length < 6) {
                window.showToast(
                    'Mật khẩu mới phải có ít nhất 6 ký tự.',
                    'danger'
                );
                return;
            }

            if (newPassword !== confirmPassword) {
                window.showToast(
                    'Mật khẩu xác nhận không khớp.',
                    'danger'
                );
                return;
            }

            window.showToast(
                'Giao diện đã kiểm tra thông tin. Chưa có backend đổi mật khẩu.',
                'info'
            );
        });
    }

    const page = document.querySelector('.et-notification-page');

    if (!page) return;

    const tabs = page.querySelectorAll('.et-notification-tab');
    const items = page.querySelectorAll('.et-notification-item');
    const markAllButton = page.querySelector('#etMarkAllRead');
    const emptyState = page.querySelector('#etNotificationEmpty');

    // Lọc thông báo theo danh mục
    function filterNotifications(category) {
        let visibleCount = 0;

        items.forEach(function (item) {
            const matches =
                category === 'all' ||
                item.dataset.category === category;

            item.hidden = !matches;

            if (matches) visibleCount++;
        });

        if (emptyState) {
            emptyState.hidden = visibleCount !== 0;
        }
    }

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            tabs.forEach(function (button) {
                const active = button === tab;

                button.classList.toggle('active', active);
                button.setAttribute(
                    'aria-selected',
                    String(active)
                );
            });

            filterNotifications(tab.dataset.filter);
        });
    });

    // Đánh dấu một thông báo là đã đọc khi người dùng nhấp vào
    items.forEach(function (item) {
        item.addEventListener('click', function (event) {
            if (event.target.closest('a')) return;

            markAsRead(item);
        });
    });

    function markAsRead(item) {
        item.classList.remove('unread');

        const dot = item.querySelector(
            '.et-notification-unread-dot'
        );

        if (dot) {
            dot.remove();
        }
    }

    // Đánh dấu toàn bộ thông báo đã đọc
    if (markAllButton) {
        markAllButton.addEventListener('click', function () {
            items.forEach(markAsRead);

            if (typeof window.showToast === 'function') {
                window.showToast(
                    'Đã đánh dấu tất cả thông báo là đã đọc.',
                    'success'
                );
            }
        });
    }

    const paymentOptions = document.querySelectorAll(
        '.checkout-payment-option'
    );

    paymentOptions.forEach(function (option) {
        const radio = option.querySelector('input[type="radio"]');

        if (!radio) return;

        option.classList.toggle('selected', radio.checked);

        radio.addEventListener('change', function () {
            paymentOptions.forEach(function (item) {
                item.classList.remove('selected');
            });

            if (radio.checked) {
                option.classList.add('selected');
            }
        });

        option.addEventListener('click', function () {
            // Cập nhật trạng thái sau khi radio được trình duyệt chọn
            requestAnimationFrame(function () {
                paymentOptions.forEach(function (item) {
                    item.classList.remove('selected');
                });

                if (radio.checked) {
                    option.classList.add('selected');
                }
            });
        });
    });

    const form = document.getElementById('cancel-order-form');
    const note = document.getElementById('cancel-note');
    const charCount = document.getElementById('cancel-char-count');
    const submitButton = document.getElementById('btn-submit-cancel');

    // Character counter
    if (note && charCount) {
        note.addEventListener('input', function () {
            charCount.textContent = this.value.length;
        });
    }

});
