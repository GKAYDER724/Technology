<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\Concerns\HandlesVariableProduct;
use App\Filament\Resources\Products\ProductResource;
use App\Services\InventoryService;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    use HandlesVariableProduct;

    protected static string $resource = ProductResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $isVariable = ($data['product_type'] ?? 'simple') === 'variable';

        unset($data['product_type']);

        if ($isVariable) {
            // Giá và tồn kho sẽ được đồng bộ sau khi lưu biến thể.
            $data['base_price'] = 0;
            $data['sale_price'] = null;
            $data['stock'] = 0;
        } else {
            $data['attribute_config'] = null;
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->syncVariantSummary();
        $this->ensureSinglePrimaryImage();

        if ((int) auth()->user()?->role_id === 1) {
            app(InventoryService::class)->recordOpeningStock(
                $this->record,
                'Ghi nhận tồn kho ban đầu khi tạo sản phẩm'
            );
        }
    }
}
