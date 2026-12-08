<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusHistory extends Model
{
    protected $table = 'order_status_histories';

    protected $primaryKey = 'history_id';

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

    // Nhân viên hoặc Admin thực hiện thay đổi
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'changed_by',
            'user_id'
        );
    }
}
