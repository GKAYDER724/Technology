<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use App\Support\Money;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TrashedProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn ($query) => $query
                    ->onlyTrashed()
                    ->with(['images', 'variants'])
            )
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('Hình ảnh')
                    ->state(fn (Product $record) => $record->thumbnail_url)
                    ->disk('public')
                    ->square()
                    ->size(55),

                TextColumn::make('product_id')
                    ->label('Mã sản phẩm')
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Tên sản phẩm')
                    ->description(fn (Product $record): ?string => $record->sku)
                    ->searchable(['name', 'sku'])
                    ->sortable()
                    ->limit(40),

                TextColumn::make('base_price')
                    ->label('Giá gốc')
                    ->state(function (Product $record): string {
                        if (! $record->isVariable()) {
                            return Money::vnd($record->base_price);
                        }

                        $range = $record->variantPriceRange('price');

                        return $range['min'] === null
                            ? '—'
                            : ($range['min'] === $range['max']
                                ? Money::vnd($range['min'])
                                : Money::vnd($range['min']) . ' – ' . Money::vnd($range['max']));
                    }),

                TextColumn::make('deleted_at')
                    ->label('Thời điểm xóa')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),

                TextColumn::make('deleted_at')
                    ->label('Thời gian còn lại')
                    ->state(function (Product $record): string {
                        $deadline = $record->deleted_at?->copy()->addMinutes(5);

                        if (! $deadline || $deadline->isPast()) {
                            return 'Đã hết hạn';
                        }

                        return $deadline->diffForHumans(now(), [
                            'parts' => 2,
                            'short' => true,
                        ]);
                    }),
            ])
            ->recordActions([
                RestoreAction::make()
                    ->label('Khôi phục sản phẩm')
                    ->modalHeading('Khôi phục sản phẩm')
                    ->modalDescription('Bạn có chắc chắn muốn khôi phục sản phẩm này?')
                    ->modalSubmitActionLabel('Xác nhận khôi phục')
                    ->successNotificationTitle('Đã khôi phục sản phẩm')
                    ->authorize(fn (Product $record): bool =>
                        (int) auth()->user()?->role_id === 1
                        && $record->trashed()
                        && $record->deleted_at !== null
                        && $record->deleted_at->greaterThan(now()->subMinutes(5))
                    )
                    ->visible(fn (Product $record): bool =>
                        (int) auth()->user()?->role_id === 1
                        && $record->trashed()
                        && $record->deleted_at !== null
                        && $record->deleted_at->greaterThan(now()->subMinutes(5))
                    )
                    ->action(function (Product $record): void {
                        abort_unless(
                            (int) auth()->user()?->role_id === 1,
                            403
                        );

                        abort_unless(
                            $record->trashed()
                            && $record->deleted_at !== null
                            && $record->deleted_at->greaterThan(now()->subMinutes(5)),
                            403,
                            'Sản phẩm đã hết thời gian khôi phục 5 phút.'
                        );

                        $record->restore();

                        $this->success();
                    }),
            ])
            ->toolbarActions([]);
    }
}
