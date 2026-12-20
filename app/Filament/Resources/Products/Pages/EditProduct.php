<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\Concerns\HandlesVariableProduct;
use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    use HandlesVariableProduct;

    protected static string $resource = ProductResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Loại sản phẩm không đổi được; tồn kho chỉ đi qua nghiệp vụ kho.
        unset($data['product_type'], $data['stock']);

        return $data;
    }

    protected function beforeSave(): void
    {
        $this->resetPrimaryImageFlags();
    }

    protected function afterSave(): void
    {
        $this->syncVariantSummary();
        $this->ensureSinglePrimaryImage();
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }
}
