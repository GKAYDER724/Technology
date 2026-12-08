<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderAssignmentHistory extends Model
{
    protected $table = 'order_assignment_histories';

    protected $primaryKey = 'assignment_history_id';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    // Đơn hàng liên quan
    public function order(): BelongsTo
    {
        return $this->belongsTo(
            Order::class,
            'order_id',
            'order_id'
        );
    }

    // Nhân viên phụ trách trước đó
    public function oldAssignee(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'old_assigned_to',
            'user_id'
        );
    }

    // Nhân viên được giao sau đó
    public function newAssignee(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'new_assigned_to',
            'user_id'
        );
    }

    // Admin hoặc nhân viên thực hiện phân công
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'assigned_by',
            'user_id'
        );
    }
}
