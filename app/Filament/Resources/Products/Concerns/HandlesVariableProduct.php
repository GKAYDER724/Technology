<?php

namespace App\Filament\Resources\Products\Concerns;

use App\Models\ProductImage;
use App\Support\VariantValidator;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;

/**
 * Dùng chung cho CreateProduct và EditProduct.
 */
trait HandlesVariableProduct
{
    /**
     * Chạy TRƯỚC khi validate form và upload ảnh: có lỗi nghiệp vụ thì dừng ngay,
     * không đẩy ảnh rác lên Cloudinary.
     */
    protected function beforeValidate(): void
    {
        $errors = VariantValidator::validate((array) ($this->data ?? []));

        if ($errors === []) {
            return;
        }

        $list = collect($errors)
            ->map(fn (string $error) => '<li>' . e($error) . '</li>')
            ->implode('');

        Notification::make()
            ->danger()
            ->persistent()
            ->title('Chưa thể lưu sản phẩm, hãy sửa các lỗi sau:')
            ->body(new HtmlString('<ul class="list-disc ps-5">' . $list . '</ul>'))
            ->send();

        $this->halt();
    }

    /**
     * Database có trigger "mỗi sản phẩm chỉ 1 ảnh chính": nếu đổi ảnh chính mà dòng mới
     * được lưu trước dòng cũ thì trigger báo lỗi dù kết quả cuối cùng hợp lệ.
     * Hạ cờ của mọi ảnh trước, rồi form sẽ ghi lại đúng cờ sau.
     */
    protected function resetPrimaryImageFlags(): void
    {
        ProductImage::query()
            ->where('product_id', $this->record->getKey())
            ->update(['is_primary' => 0]);
    }

    /** Giá, tồn kho của sản phẩm cha luôn khớp với các biến thể. */
    protected function syncVariantSummary(): void
    {
        $variants = $this->record->variants()->get();

        if ($variants->isEmpty()) {
            return;
        }

        $sellable = $variants->where('status', 'active');
        $priced = ($sellable->isNotEmpty() ? $sellable : $variants);

        $this->record->update([
            'base_price' => $priced->min('price'),
            'stock' => $variants->sum('stock'),
            'sale_price' => null,
        ]);
    }

    /** Luôn có đúng 1 ảnh đại diện trong thư viện ảnh chung. */
    protected function ensureSinglePrimaryImage(): void
    {
        $images = ProductImage::query()
            ->where('product_id', $this->record->getKey())
            ->orderBy('image_id')
            ->get();

        if ($images->isEmpty()) {
            return;
        }

        $keep = $images->firstWhere('is_primary', true) ?? $images->first();

        ProductImage::query()
            ->where('product_id', $this->record->getKey())
            ->where('image_id', '!=', $keep->image_id)
            ->update(['is_primary' => 0]);

        if (! $keep->is_primary) {
            $keep->update(['is_primary' => 1]);
        }
    }
}