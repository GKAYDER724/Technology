<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewModerationKeyword extends Model
{
    protected $table = 'review_moderation_keywords';

    protected $primaryKey = 'keyword_id';

    protected $fillable = [
        'keyword',
        'normalized_keyword',
        'type',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Admin đã tạo từ khóa.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    /**
     * Kiểm tra loại từ khóa.
     */
    public function isBlocked(): bool
    {
        return $this->type === 'blocked';
    }

    public function isSuspicious(): bool
    {
        return $this->type === 'suspicious';
    }
}
