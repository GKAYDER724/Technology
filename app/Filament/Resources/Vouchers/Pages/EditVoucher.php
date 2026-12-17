<?php

namespace App\Filament\Resources\Vouchers\Pages;

use App\Filament\Resources\Vouchers\VoucherResource;
use App\Models\Voucher;
use App\Services\VoucherService;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;

class EditVoucher extends EditRecord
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

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Voucher $voucher */
        $voucher = Voucher::query()
            ->withCount('usages')
            ->findOrFail($this->record->getKey());

        $data['code'] = app(VoucherService::class)
            ->normalizeCode($data['code'] ?? $voucher->code);

        // Khi đã có lịch sử sử dụng, giữ nguyên cấu hình
        // ảnh hưởng đến cách tính các giao dịch trước đó.
        if ($voucher->usages_count > 0) {
            $protectedFields = [
                'code',
                'discount_type',
                'discount_value',
                'max_discount',
                'min_order_amount',
            ];

            foreach ($protectedFields as $field) {
                $data[$field] = $voucher->{$field};
            }
        }

        // Không cho phép chỉnh sửa thủ công bộ đếm sử dụng.
        unset($data['used_count']);

        return $data;
    }
}