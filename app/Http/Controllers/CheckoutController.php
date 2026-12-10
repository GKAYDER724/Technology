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
Route::post('/payment/vnpay/ipn', [VnPayController::class, 'handleIpn'])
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

    // ================= THÔNG BÁO =================

    Route::get('/notifications', [NotificationController::class, 'index']);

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

// ================= BẢO HÀNH =================

Route::prefix('warranty')
    ->name('warranty.')
    ->controller(WarrantyController::class)
    ->group(function () {

        Route::get('/', 'index')
            ->name('index');

        Route::get('/create-request', 'create')
            ->name('create');

        Route::get('/status', 'status')
            ->name('status');

        Route::get('/history', 'history')
            ->name('history');
    });
....
<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConfirmOrderReceiptController extends Controller
{
    public function __invoke(int $id): RedirectResponse
    {
        $user = auth()->user();

        abort_unless($user !== null, 401);

        DB::transaction(function () use ($id, $user): void {

            // Chỉ lấy đơn hàng thuộc về khách hàng đang đăng nhập.
            $order = Order::query()
                ->where('order_id', $id)
                ->where('user_id', $user->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Chỉ được xác nhận khi đơn đã được giao cho đơn vị vận chuyển.
            if ($order->status !== 'shipping') {
                throw ValidationException::withMessages([
                    'order' => 'Chỉ có thể xác nhận nhận hàng khi đơn đang ở trạng thái giao hàng.',
                ]);
            }

            // Ghi lịch sử xác nhận nhận hàng.
            OrderStatusHistory::create([
                'order_id' => $order->order_id,
                'old_status' => 'shipping',
                'new_status' => 'completed',
                'changed_by' => $user->user_id,
                'note' => 'Khách hàng xác nhận đã nhận được hàng.',
            ]);

            // Hoàn thành đơn hàng.
            $order->status = 'completed';
            $order->save();
        }, 3);

        return back()->with(
            'success',
            'Bạn đã xác nhận nhận hàng thành công.'
        );
    }
}
