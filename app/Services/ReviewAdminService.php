<?php

namespace App\Services;

use App\Models\Review;
use App\Models\ReviewModerationHistory;
use App\Models\ReviewReply;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewAdminService
{
    /**
     * Nội dung cảm ơn tự động khi duyệt đánh giá.
     */
    protected const APPROVAL_THANK_YOU_MESSAGE =
        'TechZone chân thành cảm ơn quý khách đã dành thời gian đánh giá và chia sẻ trải nghiệm về sản phẩm. Sự ủng hộ của quý khách là động lực để chúng tôi ngày càng hoàn thiện chất lượng sản phẩm và dịch vụ!';

    public function __construct(
        protected ReviewModerationService $moderationService
    ) {}

    /**
     * Chỉ Admin được thực hiện nghiệp vụ kiểm duyệt.
     */
    protected function authorizeAdmin(): User
    {
        $user = auth()->user();

        if (! $user || (int) $user->role_id !== 1) {
            abort(403, 'Bạn không có quyền thực hiện thao tác này.');
        }

        return $user;
    }

    /**
     * Chỉ Admin và Staff được phản hồi đánh giá.
     */
    protected function authorizeReplyActor(): User
    {
        $user = auth()->user();

        if (! $user || ! in_array((int) $user->role_id, [1, 2], true)) {
            abort(403, 'Chỉ Admin và Nhân viên mới được phản hồi đánh giá.');
        }

        return $user;
    }

    /**
     * Lấy snapshot nội dung đánh giá hiện tại.
     */
    protected function snapshot(Review $review): array
    {
        return [
            'title_snapshot' => $review->title,
            'comment_snapshot' => $review->comment,
            'rating_snapshot' => $review->rating,
            'images_snapshot' => $review->images()
                ->pluck('image')
                ->all(),
        ];
    }

    /**
     * Ghi lịch sử kiểm duyệt.
     */
    protected function recordHistory(
        Review $review,
        User $actor,
        string $action,
        ?string $oldStatus,
        ?string $newStatus,
        ?string $reason = null
    ): void {
        ReviewModerationHistory::create([
            'review_id' => $review->review_id,
            'action' => $action,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            ...$this->snapshot($review),
            'reason' => $reason,
            'actor_id' => $actor->user_id,
            'actor_type' => (int) $actor->role_id === 2 ? 'staff' : 'admin',
            'created_at' => now(),
        ]);
    }

    /**
     * Duyệt đánh giá đang chờ.
     * Sau khi duyệt, tự động tạo lời cảm ơn nếu chưa có phản hồi.
     */
    public function approve(Review $review): void
    {
        $actor = $this->authorizeAdmin();

        DB::transaction(function () use ($review, $actor) {
            $lockedReview = Review::query()
                ->lockForUpdate()
                ->findOrFail($review->review_id);

            if ($lockedReview->status !== 'pending') {
                throw ValidationException::withMessages([
                    'review' => 'Chỉ có thể duyệt đánh giá đang chờ duyệt.',
                ]);
            }

            $oldStatus = $lockedReview->status;

            // Ghi lịch sử duyệt trước khi cập nhật trạng thái.
            $this->recordHistory(
                $lockedReview,
                $actor,
                'approved',
                $oldStatus,
                'approved',
                'Quản trị viên đã duyệt đánh giá.'
            );

            $lockedReview->update([
                'status' => 'approved',
            ]);

            // Không tạo phản hồi trùng nếu đánh giá đã có phản hồi.
            $existingReply = ReviewReply::query()
                ->where('review_id', $lockedReview->review_id)
                ->exists();

            if (! $existingReply) {
                ReviewReply::create([
                    'review_id' => $lockedReview->review_id,
                    'admin_id' => $actor->user_id,
                    'content' => self::APPROVAL_THANK_YOU_MESSAGE,
                    'created_at' => now(),
                ]);

                // Ghi lịch sử phản hồi cảm ơn tự động.
                $this->recordHistory(
                    $lockedReview,
                    $actor,
                    'admin_replied',
                    'approved',
                    'approved',
                    'Hệ thống tự động gửi lời cảm ơn khi duyệt đánh giá.'
                );
            }
        });
    }

    /**
     * Từ chối đánh giá đang chờ.
     * Bắt buộc có lý do từ chối.
     */
    public function reject(Review $review, string $reason): void
    {
        $actor = $this->authorizeAdmin();

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Vui lòng nhập lý do từ chối đánh giá.',
            ]);
        }

        if (mb_strlen($reason, 'UTF-8') > 1000) {
            throw ValidationException::withMessages([
                'reason' => 'Lý do từ chối không được vượt quá 1000 ký tự.',
            ]);
        }

        DB::transaction(function () use ($review, $actor, $reason) {
            $lockedReview = Review::query()
                ->lockForUpdate()
                ->findOrFail($review->review_id);

            if ($lockedReview->status !== 'pending') {
                throw ValidationException::withMessages([
                    'review' => 'Chỉ có thể từ chối đánh giá đang chờ duyệt.',
                ]);
            }

            $oldStatus = $lockedReview->status;

            $this->recordHistory(
                $lockedReview,
                $actor,
                'rejected',
                $oldStatus,
                'rejected',
                $reason
            );

            $lockedReview->update([
                'status' => 'rejected',
            ]);
        });
    }

    /**
     * Admin và Staff phản hồi đánh giá đã được duyệt.
     */
    public function reply(Review $review, string $content): ReviewReply
    {
        $actor = $this->authorizeReplyActor();

        $content = trim($content);

        if ($content === '') {
            throw ValidationException::withMessages([
                'content' => 'Vui lòng nhập nội dung phản hồi.',
            ]);
        }

        if (mb_strlen($content, 'UTF-8') > 2000) {
            throw ValidationException::withMessages([
                'content' => 'Phản hồi không được vượt quá 2000 ký tự.',
            ]);
        }

        $moderation = $this->moderationService
            ->validateAdminReply($content);

        if (! $moderation['allowed']) {
            throw ValidationException::withMessages([
                'content' => $moderation['message']
                    . ' Từ khóa cần kiểm tra: '
                    . implode(', ', $moderation['matched_keywords']),
            ]);
        }

        return DB::transaction(function () use (
            $review,
            $actor,
            $content
        ) {
            $lockedReview = Review::query()
                ->lockForUpdate()
                ->findOrFail($review->review_id);

            if ($lockedReview->status !== 'approved') {
                throw ValidationException::withMessages([
                    'review' => 'Chỉ có thể phản hồi đánh giá đã được duyệt.',
                ]);
            }

            $reply = ReviewReply::create([
                'review_id' => $lockedReview->review_id,
                'admin_id' => $actor->user_id,
                'content' => $content,
                'created_at' => now(),
            ]);

            $this->recordHistory(
                $lockedReview,
                $actor,
                'admin_replied',
                'approved',
                'approved',
                'Admin/Staff đã phản hồi đánh giá.'
            );

            return $reply;
        });
    }
}
