<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoucherUsage extends Model
{
    protected $table = 'voucher_usages';

    protected $primaryKey = 'voucher_usage_id';

    protected $fillable = [
        'voucher_id',
        'order_id',
        'user_id',
        'discount_amount',
        'status',
        'reserved_until',
        'used_at',
        'restored_at',
    ];

    protected function casts(): array
    {
        return [
            'discount_amount' => 'decimal:2',
            'reserved_until' => 'datetime',
            'used_at' => 'datetime',
            'restored_at' => 'datetime',
        ];
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(
            Voucher::class,
            'voucher_id',
            'voucher_id'
        );
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(
            Order::class,
            'order_id',
            'order_id'
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id',
            'user_id'
        );
    }
}
