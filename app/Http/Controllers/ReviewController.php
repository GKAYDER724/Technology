<?php

namespace App\Http\Controllers;

use App\Data\MockData;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReviewController extends Controller
{
    /**
     * Trang quản lý đánh giá.
     * Tạm giữ giao diện MockData, sẽ chuyển sang DB ở bước tiếp theo.
     */
    public function index()
    {
        $reviews = MockData::getReviews();
        $cart = MockData::getCart();
        $cartCount = count($cart['items']);

        return view('reviews.index', [
            'pendingReviews' => $reviews['pending'],
            'submittedReviews' => $reviews['submitted'],
            'cartCount' => $cartCount,
        ]);
    }

    /**
     * Lưu đánh giá sản phẩm của khách hàng đã nhận hàng.
     */
    public function store(Request $request, int $id)
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['required', 'string', 'max:100'],
            'content' => ['required', 'string', 'min:10', 'max:1500'],
            'confirmed_purchase' => ['required', 'accepted'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => [
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ], [
            'rating.required' => 'Vui lòng chọn số sao đánh giá.',
            'rating.between' => 'Số sao phải từ 1 đến 5.',
            'title.required' => 'Vui lòng nhập tiêu đề đánh giá.',
            'title.max' => 'Tiêu đề không được vượt quá 100 ký tự.',
            'content.required' => 'Vui lòng nhập nội dung đánh giá.',
            'content.min' => 'Nội dung phải có ít nhất 10 ký tự.',
            'content.max' => 'Nội dung không được vượt quá 1500 ký tự.',
            'confirmed_purchase.accepted' => 'Vui lòng xác nhận đã mua và sử dụng sản phẩm.',
            'images.max' => 'Bạn chỉ được tải lên tối đa 5 ảnh.',
            'images.*.image' => 'Tệp tải lên phải là hình ảnh.',
            'images.*.mimes' => 'Ảnh phải có định dạng JPG, JPEG, PNG hoặc WEBP.',
            'images.*.max' => 'Mỗi ảnh không được vượt quá 5MB.',
        ]);

        $userId = Auth::id();
        $uploadedPublicIds = [];

        try {
            $review = DB::transaction(function () use (
                $validated,
                $id,
                $userId,
                $request,
                &$uploadedPublicIds
            ) {
                // Chỉ lấy sản phẩm trong đơn đã được khách xác nhận nhận hàng.
                $orderItem = DB::table('order_items as oi')
                    ->join('orders as o', 'o.order_id', '=', 'oi.order_id')
                    ->where('o.user_id', $userId)
                    ->whereIn('o.status', ['delivered', 'completed'])
                    ->where('oi.product_id', $id)
                    ->whereNotExists(function ($query) {
                        $query->select(DB::raw(1))
                            ->from('reviews as r')
                            ->whereColumn('r.order_item_id', 'oi.order_item_id');
                    })
                    ->select('oi.order_item_id', 'oi.product_id')
                    ->lockForUpdate()
                    ->first();

                if (!$orderItem) {
                    throw ValidationException::withMessages([
                        'product' => 'Bạn chưa có đơn hàng hoàn tất chưa đánh giá sản phẩm này.',
                    ]);
                }

                $review = Review::create([
                    'user_id' => $userId,
                    'order_item_id' => $orderItem->order_item_id,
                    'product_id' => $id,
                    'rating' => $validated['rating'],
                    'title' => $validated['title'],
                    'comment' => $validated['content'],
                    'status' => 'pending',
                ]);

                foreach ($request->file('images', []) as $file) {
                    $publicId = 'reviews/' . Str::uuid();

                    $uploaded = Storage::disk('cloudinary')->put(
                        $publicId,
                        $file->get()
                    );

                    if (!$uploaded) {
                        throw new \RuntimeException(
                            'Không thể tải ảnh đánh giá lên Cloudinary.'
                        );
                    }

                    $uploadedPublicIds[] = $publicId;

                    DB::table('review_images')->insert([
                        'review_id' => $review->review_id,
                        'image' => Storage::disk('cloudinary')->url($publicId),
                    ]);
                }

                return $review;
            });

            return response()->json([
                'success' => true,
                'message' => 'Đánh giá đã được gửi thành công và đang chờ quản trị viên duyệt.',
                'review_id' => $review->review_id,
            ]);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            // Dọn các ảnh đã tải lên nếu giao dịch lưu database thất bại.
            foreach ($uploadedPublicIds as $publicId) {
                try {
                    Storage::disk('cloudinary')->delete($publicId);
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Không thể lưu đánh giá. Vui lòng thử lại.',
            ], 500);
        }
    }
}
