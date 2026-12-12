<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    protected $table = 'product_variants';

    protected $primaryKey = 'variant_id';

    public $timestamps = false;

    protected $guarded = [];


    protected $casts = [
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'stock' => 'integer',
    ];

    /**
     * Biến thể thuộc một sản phẩm.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(
            Product::class,
            'product_id',
            'product_id'
        );
    }

    /**
     * Lịch sử giao dịch kho của biến thể.
     */
    public function stockTransactions(): HasMany
    {
        return $this->hasMany(
            StockTransaction::class,
            'variant_id',
            'variant_id'
        );
    }
}
