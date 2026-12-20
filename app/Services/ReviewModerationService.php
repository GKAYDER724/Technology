<?php

namespace App\Services;

use App\Models\ReviewModerationKeyword;
use Illuminate\Support\Str;

class ReviewModerationService
{
    /**
     * Chuẩn hóa nội dung để kiểm tra từ khóa:
     * - Chuyển chữ thường.
     * - Bỏ dấu tiếng Việt.
     * - Chuẩn hóa khoảng trắng và dấu câu.
     */
    public function normalize(string $content): string
    {
        $content = mb_strtolower(trim($content), 'UTF-8');
        $content = Str::ascii($content);
        $content = preg_replace('/[^a-z0-9]+/u', ' ', $content);

        return trim(preg_replace('/\s+/', ' ', $content));
    }

    /**
     * Kiểm tra nội dung đánh giá.
     *
     * blocked: Không cho gửi.
     * suspicious: Cho gửi nhưng giữ trạng thái chờ duyệt.
     * clean: Nội dung không khớp từ khóa.
     */
    public function moderateReview(string $content): array
    {
        $matchedBlocked = [];
        $matchedSuspicious = [];

        $normalizedContent = $this->normalize($content);

        $keywords = ReviewModerationKeyword::query()
            ->where('is_active', true)
            ->get(['keyword', 'normalized_keyword', 'type']);

        foreach ($keywords as $keyword) {
            $normalizedKeyword = trim($keyword->normalized_keyword);

            if ($normalizedKeyword === '') {
                continue;
            }

            $pattern = '/(?<![a-z0-9])'
                . preg_quote($normalizedKeyword, '/')
                . '(?![a-z0-9])/';

            if (! preg_match($pattern, $normalizedContent)) {
                continue;
            }

            if ($keyword->type === 'blocked') {
                $matchedBlocked[] = $keyword->keyword;
            } elseif ($keyword->type === 'suspicious') {
                $matchedSuspicious[] = $keyword->keyword;
            }
        }

        if (! empty($matchedBlocked)) {
            return [
                'status' => 'blocked',
                'matched_keywords' => array_values(array_unique($matchedBlocked)),
                'message' => 'Nội dung chứa từ ngữ không được phép. Vui lòng chỉnh sửa trước khi gửi.',
            ];
        }

        if (! empty($matchedSuspicious)) {
            return [
                'status' => 'suspicious',
                'matched_keywords' => array_values(array_unique($matchedSuspicious)),
                'message' => 'Nội dung cần được quản trị viên kiểm tra trước khi hiển thị.',
            ];
        }

        return [
            'status' => 'clean',
            'matched_keywords' => [],
            'message' => null,
        ];
    }

    /**
     * Kiểm tra phản hồi của Admin.
     * Vì bảng review_replies không có trạng thái kiểm duyệt,
     * cả từ khóa blocked và suspicious đều phải bị chặn.
     */
    public function validateAdminReply(string $content): array
    {
        $result = $this->moderateReview($content);

        if ($result['status'] === 'clean') {
            return [
                'allowed' => true,
                'matched_keywords' => [],
                'message' => null,
            ];
        }

        return [
            'allowed' => false,
            'matched_keywords' => $result['matched_keywords'],
            'message' => 'Phản hồi chứa nội dung cần chỉnh sửa. Vui lòng kiểm tra lại trước khi lưu.',
        ];
    }
}
