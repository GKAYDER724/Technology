<?php

namespace App\Http\Controllers;

use App\Data\MockData;
use App\Models\Review;
use App\Services\ReviewModerationService;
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
     * Tạm giữ giao diện MockData.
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
     * Lưu đánh giá mới hoặc gửi lại đánh giá bị từ chối.
     */
    public function store(
        Request $request,
        int $id,
        ReviewModerationService $moderationService
    ) {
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

        // Kiểm duyệt cả tiêu đề và nội dung.
        $moderation = $moderationService->moderateReview(
            $validated['title'] . ' ' . $validated['content']
        );

        // Từ khóa bị chặn: không lưu đánh giá.
        if ($moderation['status'] === 'blocked') {
            return response()->json([
                'success' => false,
                'message' => $moderation['message'],
                'moderation_status' => 'blocked',
            ], 422);
        }

        $userId = Auth::id();
        $uploadedPublicIds = [];

        try {
            $review = DB::transaction(function () use (
                $validated,
                $id,
                $userId,
                $request,
                $moderation,
                &$uploadedPublicIds
            ) {
                /*
                 * Xác nhận khách đã mua và nhận sản phẩm.
                 *
                 * Chỉ chọn lần mua chưa có đánh giá hợp lệ.
                 * Nếu đã có đánh giá bị từ chối thì ưu tiên
                 * lần mua đó để khách gửi lại đánh giá cũ.
                 */
                $orderItem = DB::table('order_items as oi')
                    ->join('orders as o', 'o.order_id', '=', 'oi.order_id')
                    ->where('o.user_id', $userId)
                    ->whereIn('o.status', ['delivered', 'completed'])
                    ->where('oi.product_id', $id)
                    ->whereNotExists(function ($query) {
                        $query->select(DB::raw(1))
                            ->from('reviews as r')
                            ->whereColumn('r.order_item_id', 'oi.order_item_id')
                            ->where('r.status', '<>', 'rejected');
                    })
                    ->select('oi.order_item_id', 'oi.product_id')
                    ->orderByRaw(
                        "CASE WHEN EXISTS (
                            SELECT 1
                            FROM reviews AS rejected_reviews
                            WHERE rejected_reviews.order_item_id = oi.order_item_id
                            AND rejected_reviews.user_id = ?
                            AND rejected_reviews.status = 'rejected'
                        ) THEN 0 ELSE 1 END",
                        [$userId]
                    )
                    ->orderBy('oi.order_item_id')
                    ->lockForUpdate()
                    ->first();

                if (!$orderItem) {
                    throw ValidationException::withMessages([
                        'product' => 'Bạn chưa có đơn hàng hoàn tất để đánh giá sản phẩm này.',
                    ]);
                }

                // Tìm đánh giá cũ của khách trên lần mua đã chọn.
                $existingReview = Review::query()
                    ->where('order_item_id', $orderItem->order_item_id)
                    ->where('user_id', $userId)
                    ->lockForUpdate()
                    ->first();

                // Không cho gửi thêm nếu đánh giá cũ chưa bị từ chối.
                if ($existingReview && $existingReview->status !== 'rejected') {
                    throw ValidationException::withMessages([
                        'product' => 'Bạn đã gửi đánh giá cho sản phẩm này hoặc đánh giá đang được xử lý.',
                    ]);
                }

                $oldStatus = null;
                $oldImages = [];

                if ($existingReview) {
                    $oldStatus = $existingReview->status;

                    // Lấy ảnh cũ để lưu vào lịch sử.
                    $oldImages = DB::table('review_images')
                        ->where('review_id', $existingReview->review_id)
                        ->pluck('image')
                        ->all();

                    // Lưu nội dung cũ trước khi cập nhật.
                    DB::table('review_moderation_histories')->insert([
                        'review_id' => $existingReview->review_id,
                        'action' => 'resubmitted',
                        'old_status' => $oldStatus,
                        'new_status' => 'pending',
                        'title_snapshot' => $existingReview->title,
                        'comment_snapshot' => $existingReview->comment,
                        'rating_snapshot' => $existingReview->rating,
                        'images_snapshot' => json_encode(
                            $oldImages,
                            JSON_UNESCAPED_UNICODE
                        ),
                        'reason' => 'Khách hàng chỉnh sửa và gửi lại đánh giá bị từ chối.',
                        'actor_id' => $userId,
                        'actor_type' => 'customer',
                        'created_at' => now(),
                    ]);

                    // Cập nhật đánh giá cũ.
                    $existingReview->update([
                        'rating' => $validated['rating'],
                        'title' => $validated['title'],
                        'comment' => $validated['content'],
                        'status' => 'pending',
                    ]);

                    $review = $existingReview;
                } else {
                    // Tạo đánh giá mới.
                    $review = Review::create([
                        'user_id' => $userId,
                        'order_item_id' => $orderItem->order_item_id,
                        'product_id' => $id,
                        'rating' => $validated['rating'],
                        'title' => $validated['title'],
                        'comment' => $validated['content'],
                        'status' => 'pending',
                    ]);
                }

                $newFiles = $request->file('images', []);

                /*
                 * Chỉ thay ảnh khi khách tải ảnh mới.
                 * Nếu không tải ảnh mới thì giữ nguyên ảnh cũ.
                 */
                if (!empty($newFiles)) {
                    if ($existingReview) {
                        DB::table('review_images')
                            ->where('review_id', $review->review_id)
                            ->delete();
                    }

                    foreach ($newFiles as $file) {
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
                }

                /*
                 * Nếu nội dung đáng ngờ, ghi lịch sử để Admin kiểm tra.
                 * Lấy ảnh sau khi xử lý upload để snapshot phản ánh
                 * đúng nội dung của lần gửi hiện tại.
                 */
                if ($moderation['status'] === 'suspicious') {
                    $currentImages = DB::table('review_images')
                        ->where('review_id', $review->review_id)
                        ->pluck('image')
                        ->all();

                    DB::table('review_moderation_histories')->insert([
                        'review_id' => $review->review_id,
                        'action' => 'flagged_suspicious',
                        'old_status' => $oldStatus,
                        'new_status' => 'pending',
                        'title_snapshot' => $validated['title'],
                        'comment_snapshot' => $validated['content'],
                        'rating_snapshot' => $validated['rating'],
                        'images_snapshot' => json_encode(
                            $currentImages,
                            JSON_UNESCAPED_UNICODE
                        ),
                        'reason' => 'Nội dung khớp từ khóa cần kiểm tra: '
                            . implode(', ', $moderation['matched_keywords']),
                        'actor_id' => null,
                        'actor_type' => 'system',
                        'created_at' => now(),
                    ]);
                }

                return $review;
            });

            $message = $moderation['status'] === 'suspicious'
                ? 'Đánh giá đã được gửi và cần quản trị viên kiểm tra.'
                : 'Đánh giá đã được gửi thành công và đang chờ quản trị viên duyệt.';

            return response()->json([
                'success' => true,
                'message' => $message,
                'review_id' => $review->review_id,
                'moderation_status' => $moderation['status'],
            ]);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            // Chỉ xóa ảnh mới tải lên nếu giao dịch thất bại.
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
