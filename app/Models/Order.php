<?php

namespace App\Models;

use App\Enums\OrderStatus;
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
        'shipping_carrier',
        'tracking_code',
        'estimated_delivery_date',
        'shipped_at',
        'completed_at',
    ];


    protected $casts = [
        'total_amount' => 'decimal:2',
        'estimated_delivery_date' => 'date',
        'shipped_at' => 'datetime',
        'completed_at' => 'datetime',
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

    // Trạng thái dạng enum (null nếu giá trị không nhận diện được)
    public function statusEnum(): ?OrderStatus
    {
        return OrderStatus::fromValue($this->status);
    }

    // Đơn đang có yêu cầu hủy chờ Admin duyệt
    public function hasOpenCancellationRequest(): bool
    {
        return $this->cancellation()
            ->where('status', 'requested')
            ->exists();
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

