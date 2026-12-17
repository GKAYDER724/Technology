<?php

namespace App\Filament\Resources\Vouchers\Pages;

use App\Filament\Resources\Vouchers\VoucherResource;
use App\Services\VoucherService;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;

class CreateVoucher extends CreateRecord
{
    protected static string $resource = VoucherResource::class;

    public function getFormContentComponent(): \Filament\Schemas\Components\Component
    {
        return Form::make([
            EmbeddedSchema::make('form'),
        ])
            ->id('form')
            ->livewireSubmitHandler($this->getSubmitFormLivewireMethodName())
            ->extraAttributes(['novalidate' => true])
            ->footer([
                $this->getFormActionsContentComponent(),
            ]);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['code'] = app(VoucherService::class)
            ->normalizeCode($data['code'] ?? '');

        // Lượt sử dụng chỉ được cập nhật bởi quy trình đặt hàng.
        $data['used_count'] = 0;

        return $data;
    }
}