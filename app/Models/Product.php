<?php

namespace App\Models;

use App\Support\VariantMatrix;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $table = 'products';

    protected $primaryKey = 'product_id';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'attribute_config' => 'array',
        'specifications' => 'array',
    ];

    /**
     * Sản phẩm thuộc một danh mục.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(
            Category::class,
            'category_id',
            'category_id'
        );
    }

    /**
     * Sản phẩm có nhiều biến thể.
     */
    public function variants(): HasMany
    {
        return $this->hasMany(
            ProductVariant::class,
            'product_id',
            'product_id'
        );
    }

    /**
     * Sản phẩm có nhiều hình ảnh.
     */
    public function images(): HasMany
    {
        return $this->hasMany(
            ProductImage::class,
            'product_id',
            'product_id'
        );
    }

    /**
     * Lấy ảnh đại diện chính.
     */
    public function primaryImage(): HasOne
    {
        return $this->hasOne(
            ProductImage::class,
            'product_id',
            'product_id'
        )->where('is_primary', 1);
    }

    public function syncTotalStock(): void
    {
        if ($this->variants()->exists()) {
            $totalStock = $this->variants()->sum('stock');

            $this->updateQuietly([
                'stock' => $totalStock,
            ]);
        }
    }

    /**
     * Hoàn kho sản phẩm.
     */
    public function restoreStock(int $quantity): void
    {
        $this->increment('stock', $quantity);
    }

    public function stockTransactions(): HasMany
    {
        return $this->hasMany(
            StockTransaction::class,
            'product_id',
            'product_id'
        );
    }

    // ------------------------------------------------------------------
    // Biến thể & ảnh
    // ------------------------------------------------------------------

    public function isVariable(): bool
    {
        return $this->relationLoaded('variants')
            ? $this->variants->isNotEmpty()
            : $this->variants()->exists();
    }

    /**
     * Khoảng giá của các biến thể:
     * ['min' => ?float, 'max' => ?float].
     *
     * $attribute: price | sale_price | effective_price.
     */
    public function variantPriceRange(
        string $attribute = 'price',
        bool $onlyActive = false
    ): array {
        $variants = $this->relationLoaded('variants')
            ? $this->variants
            : $this->variants()->get();

        if ($onlyActive) {
            $variants = $variants->where('status', 'active');
        }

        $prices = $variants
            ->map(fn (ProductVariant $v) => $v->{$attribute})
            ->filter(fn ($price) => $price !== null)
            ->map(fn ($price) => (float) $price);

        return [
            'min' => $prices->isEmpty() ? null : $prices->min(),
            'max' => $prices->isEmpty() ? null : $prices->max(),
        ];
    }

    /**
     * Ảnh đại diện:
     * ảnh chính → ảnh đầu thư viện → ảnh đầu tiên của nhóm ảnh theo màu.
     */
    public function getThumbnailUrlAttribute(): ?string
    {
        $images = $this->relationLoaded('images')
            ? $this->images
            : $this->images()->get();

        return $images->firstWhere('is_primary', true)?->image
            ?? $images->first()?->image
            ?? VariantMatrix::firstImage($this->attribute_config);
    }

    /**
     * Ô màu cho storefront.
     */
    public function colorSwatches(): array
    {
        return VariantMatrix::swatches($this->attribute_config);
    }

    /**
     * Biến thể chọn sẵn khi khách vào trang:
     * biến thể đang bán khớp mọi giá trị chọn sẵn;
     * không có thì lấy biến thể đang bán đầu tiên.
     */
    public function getDefaultVariantAttribute(): ?ProductVariant
    {
        $variants = (
            $this->relationLoaded('variants')
                ? $this->variants
                : $this->variants()->get()
        )->where('status', 'active');

        return $variants->first(
            fn (ProductVariant $v) => VariantMatrix::matchesDefaults(
                $this->attribute_config,
                (array) $v->attribute_values
            )
        ) ?? $variants->first();
    }
}
