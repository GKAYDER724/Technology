<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('trash')
                ->label('Thùng rác')
                ->icon('heroicon-o-trash')
                ->color('gray')
                ->url(ProductResource::getUrl('trash'))
                ->visible(fn (): bool => auth()->user()?->role_id === 1),

            CreateAction::make()
            ->label('Thêm sản phẩm'),
        ];
    }
}
