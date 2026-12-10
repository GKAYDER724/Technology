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


    protected $fillable = [
        'user_id',
        'order_code',
        'name',
        'phone',
        'address',
        'total_amount',
        'payment_method',
        'status',
    ];


    protected $casts = [
        'total_amount' => 'decimal:2',
    ];


    // Người đặt hàng
    // Khách hàng đặt đơn
    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id',
            'user_id'
        );
    }

    public function payments(): HasMany
    {
        return $this->hasMany(
            Payment::class,
            'order_id',
            'order_id'
        );
    }

    // Yêu cầu hủy đơn
    public function cancellation(): HasMany
    {
        return $this->hasMany(
            OrderCancellation::class,
            'order_id',
            'order_id'
        );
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
