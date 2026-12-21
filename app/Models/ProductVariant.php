<?php

namespace App\Models;

use App\Support\VariantMatrix;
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
        'attribute_values' => 'array',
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
        )->withTrashed();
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

    /** Giá bán thực tế: giá khuyến mãi nếu hợp lệ (0 < sale < giá gốc), ngược lại giá gốc. */
    public function getEffectivePriceAttribute(): ?float
    {
        if ($this->price === null) {
            return null;
        }

        $price = (float) $this->price;
        $sale = $this->sale_price !== null ? (float) $this->sale_price : null;

        return ($sale !== null && $sale > 0 && $sale < $price) ? $sale : $price;
    }

    /**
     * Bộ ảnh của biến thể: ảnh riêng (nếu có) rồi đến bộ ảnh theo màu.
     * Rỗng nghĩa là biến thể không có ảnh riêng/ảnh theo màu → dùng thư viện ảnh chung.
     */
    public function getImageGalleryAttribute(): array
    {
        $own = filled($this->image) ? [$this->image] : [];
        $group = VariantMatrix::imagesFor($this->product?->attribute_config, $this->attribute_values);

        return array_values(array_unique([...$own, ...$group]));
    }

    /** Ảnh hiển thị cho biến thể: ảnh riêng → ảnh theo màu → ảnh đại diện sản phẩm. */
    public function getDisplayImageAttribute(): ?string
    {
        return $this->image_gallery[0] ?? $this->product?->thumbnail_url;
    }

    /** Mã màu (hex) của biến thể nếu có thuộc tính kiểu màu. */
    public function getColorHexAttribute(): ?string
    {
        $swatches = $this->product?->colorSwatches() ?? [];

        foreach ((array) $this->attribute_values as $name => $value) {
            if (isset($swatches[$name])) {
                $hex = VariantMatrix::lookup($swatches[$name], (string) $value);

                if (is_string($hex)) {
                    return $hex;
                }
            }
        }

        return null;
    }

    /** Biến thể này có phải biến thể chọn sẵn của sản phẩm không. */
    public function getIsDefaultChoiceAttribute(): bool
    {
        $default = $this->product?->default_variant;

        return $default !== null && $default->getKey() === $this->getKey();
    }
}
