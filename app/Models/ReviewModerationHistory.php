<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewModerationHistory extends Model
{
    protected $table = 'review_moderation_histories';

    protected $primaryKey = 'history_id';

    // Bảng lịch sử chỉ có created_at, không có updated_at.
    public $timestamps = false;

    protected $fillable = [
        'review_id',
        'action',
        'old_status',
        'new_status',
        'title_snapshot',
        'comment_snapshot',
        'rating_snapshot',
        'images_snapshot',
        'reason',
        'actor_id',
        'actor_type',
        'created_at',
    ];

    protected $casts = [
        'rating_snapshot' => 'integer',
        'images_snapshot' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Đánh giá liên quan.
     */
    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class, 'review_id', 'review_id');
    }

    /**
     * Người thực hiện thao tác.
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id', 'user_id');
    }
}
