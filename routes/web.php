
<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductSearchController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\WarrantyController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\VnPayController;
use Illuminate\Support\Facades\Route;

// Trang chủ
Route::get('/', [HomeController::class, 'index']);

// Danh sách và chi tiết sản phẩm
Route::get('/products', [ProductController::class, 'index'])
    ->name('products.index');

Route::get('/products/{id}', [ProductController::class, 'show'])
    ->name('products.show');

Route::get('/search/products', [ProductSearchController::class, 'suggestions'])
    ->name('products.search-suggestions');
// Đăng nhập
Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('login.submit');

// ================= GOOGLE LOGIN =================

Route::get('/auth/google', [GoogleController::class, 'redirect'])
    ->name('google.login');

Route::get('/auth/google/callback', [GoogleController::class, 'callback']);

// ================= ĐĂNG KÝ =================

Route::get('/register', [AuthController::class, 'showRegister'])
    ->name('register');

Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:5,1')
    ->name('register.submit');

// ================= VNPAY =================

// VNPay Return URL - trình duyệt quay về sau thanh toán
Route::get('/payment/vnpay/return', [VnPayController::class, 'handleReturn'])
    ->name('payment.vnpay.return');

// VNPay IPN - VNPay gọi trực tiếp đến máy chủ
Route::get('/payment/vnpay/ipn', [VnPayController::class, 'handleIpn'])
    ->name('payment.vnpay.ipn');

// Các chức năng yêu cầu đăng nhập
Route::middleware('auth')->group(function () {

    // ================= CUSTOMER =================

    Route::middleware('role:customer')->group(function () {

        // ================= QUÊN MẬT KHẨU =================

        Route::get('/forgot-password', function () {
            return view('auth.forgot-password');
        })->name('password.request');

        Route::post('/forgot-password', [AuthController::class, 'sendOtp'])
            ->name('password.sendOtp');

        Route::get('/reset-password', function () {
            return view('auth.reset-password');
        })->name('password.reset');

        Route::post('/reset-password', [AuthController::class, 'resetPassword'])
            ->name('password.update');

        // ================= NHẬP OTP =================

        Route::get('/verify-otp', function () {
            return view('auth.verify-otp');
        })->name('password.verifyOtp');

        Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])
            ->name('password.verifyOtp.submit');

        Route::get('/resend-otp', [AuthController::class, 'resendOtp'])
            ->name('password.resendOtp');

        // ================= ĐĂNG XUẤT =================

        Route::post('/logout', [AuthController::class, 'logout'])
            ->middleware('auth')
            ->name('logout');

        // ================= GIỎ HÀNG =================

        Route::get('/cart', [CartController::class, 'index'])
            ->name('cart.index');

        Route::post('/cart/add/{product_id}', [CartController::class, 'add'])
            ->name('cart.add');

        Route::patch('/cart/update/{cartItemId}', [CartController::class, 'update'])
            ->name('cart.update');

        Route::delete('/cart/remove/{cartItemId}', [CartController::class, 'remove'])
            ->name('cart.remove');

        // ================= THANH TOÁN =================

        Route::get('/checkout', [CheckoutController::class, 'index'])
            ->name('cart.checkout');

        Route::post('/checkout', [CheckoutController::class, 'store'])
            ->name('checkout.store');

        Route::get('/checkout/vouchers', [CheckoutController::class, 'availableVouchers'])
            ->name('checkout.vouchers');

        Route::post('/checkout/voucher/preview', [CheckoutController::class, 'previewVoucher'])
            ->name('checkout.voucher.preview');

        Route::get('/checkout/success/{order_code}', [CheckoutController::class, 'success'])
            ->name('checkout.success');

        // ================= ĐƠN HÀNG =================

        // Lịch sử đơn hàng
        Route::get('/orders', [OrderController::class, 'index'])
            ->name('orders.index');

        // Chi tiết đơn hàng
        Route::get('/orders/{id}', [OrderController::class, 'show'])
            ->whereNumber('id')
            ->name('orders.show');

        Route::post('/orders/{id}/confirm-received', [OrderController::class, 'confirmReceived'])
            ->name('orders.confirmReceived');
        // ================= YÊU CẦU HỦY ĐƠN HÀNG =================

        // Hiển thị trang gửi yêu cầu hủy
        Route::get('/orders/{id}/cancel', [OrderController::class, 'cancelForm'])
            ->whereNumber('id')
            ->name('orders.cancel');

        // Gửi yêu cầu hủy đơn hàng
        Route::post('/orders/{id}/cancel', [OrderController::class, 'submitCancellation'])
            ->whereNumber('id')
            ->name('orders.cancel.store');


        // ================= ĐÁNH GIÁ =================

        Route::get('/reviews', [ReviewController::class, 'index'])
            ->name('reviews.index');

        Route::post('/products/{id}/reviews', [ReviewController::class, 'store'])
            ->name('products.reviews.store');

        // ================= BẢO HÀNH =================

        Route::prefix('warranty')
            ->name('warranty.')
            ->controller(WarrantyController::class)
            ->group(function () {

                Route::get('/', 'index')
                    ->name('index');

                Route::get('/create-request', 'create')
                    ->name('create');

                // Gửi yêu cầu bảo hành
                Route::post('/create-request', 'store')
                    ->name('store');

                Route::get('/status', 'status')
                    ->name('status');

                Route::get('/history', 'history')
                    ->name('history');
            });
    });

    // ================= TÀI KHOẢN =================

    // Xem hồ sơ cá nhân
    Route::get('/account/profile', [AccountController::class, 'profile'])
        ->name('account.profile');

    // Cập nhật hồ sơ cá nhân
    Route::put('/account/profile', [AccountController::class, 'update'])
        ->name('account.profile.update');

    // Đổi mật khẩu
    Route::put('/account/password', [AccountController::class, 'changePassword'])
        ->name('account.password.update');

    // ================= SỔ ĐỊA CHỈ GIAO HÀNG =================

    Route::post('/account/addresses', [AccountController::class, 'storeAddress'])
        ->name('account.addresses.store');

    Route::put('/account/addresses/{addressId}', [AccountController::class, 'updateAddress'])
        ->whereNumber('addressId')
        ->name('account.addresses.update');

    Route::patch('/account/addresses/{addressId}/default', [AccountController::class, 'setDefaultAddress'])
        ->whereNumber('addressId')
        ->name('account.addresses.default');

    Route::delete('/account/addresses/{addressId}', [AccountController::class, 'destroyAddress'])
        ->whereNumber('addressId')
        ->name('account.addresses.destroy');

    // ================= THÔNG BÁO =================

    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');

    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])
        ->name('notifications.readAll');

    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');

    // ================= ĐĂNG XUẤT =================

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    // ================= CHAT =================

    Route::get('/chat', [ChatController::class, 'index'])
        ->name('chat.index');

    Route::post('/chat', [ChatController::class, 'store'])
        ->name('chat.store');

    Route::get('/chat/messages', [ChatController::class, 'messages'])
        ->name('chat.messages');
});
