<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Str;

class Sku
{
    /** "iPhone 15 Pro Max" => "IPHONE-15-PRO-MAX" */
    public static function slug(string $text): string
    {
        return Str::upper(Str::slug($text));
    }

    /** SKU sản phẩm sinh từ tên, tự thêm -2, -3... nếu bị trùng. */
    public static function forProduct(?string $name, ?int $ignoreProductId = null): string
    {
        $base = rtrim(Str::limit(self::slug((string) $name), 80, ''), '-');

        if ($base === '') {
            return '';
        }

        $sku = $base;
        $i = 2;

        while (
            Product::query()
                ->where('sku', $sku)
                ->when($ignoreProductId, fn ($q) => $q->where('product_id', '!=', $ignoreProductId))
                ->exists()
        ) {
            $sku = $base . '-' . $i++;
        }

        return $sku;
    }

    /** SKU biến thể: SKU-SANPHAM + giá trị thuộc tính, ví dụ IPHONE-15-DEN-256GB. */
    public static function forVariant(string $productSku, array $values, array $taken = []): string
    {
        $parts = array_map(fn ($v) => self::slug((string) $v), array_values($values));
        $base = rtrim(Str::limit($productSku . '-' . implode('-', $parts), 90, ''), '-');

        $sku = $base;
        $i = 2;

        while (in_array($sku, $taken, true) || ProductVariant::query()->where('sku', $sku)->exists()) {
            $sku = $base . '-' . $i++;
        }

        return $sku;
    }
}
