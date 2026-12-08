<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $table = 'orders';

    protected $primaryKey = 'order_id';

    public $timestamps = false;

    protected $guarded = [];

    // Khách hàng đặt đơn
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    // Nhân viên đang phụ trách đơn hàng
    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to', 'user_id');
    }

    // Các sản phẩm trong đơn hàng
    public function items(): HasMany
    {
        return $this->hasMany(
            OrderItem::class,
            'order_id',
            'order_id'
        )->with(['product', 'variant']);
    }

    // Lịch sử thay đổi trạng thái
    public function statusHistories(): HasMany
    {
        return $this->hasMany(
            OrderStatusHistory::class,
            'order_id',
            'order_id'
        )->orderBy('created_at');
    }

    // Lịch sử phân công nhân viên
    public function assignmentHistories(): HasMany
    {
        return $this->hasMany(
            OrderAssignmentHistory::class,
            'order_id',
            'order_id'
        )->orderBy('created_at');
    }
}
