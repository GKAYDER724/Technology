<?php

namespace App\Filament\Resources\Inventories\Tables;

use App\Models\Product;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InventoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn ($query) => $query->with(['category', 'variants'])
            )
            ->columns([
                TextColumn::make('product_id')
                    ->label('Mã sản phẩm')
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Tên sản phẩm')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('category.name')
                    ->label('Danh mục')
                    ->placeholder('Chưa phân loại'),

                TextColumn::make('stock')
                    ->label('Tồn kho tổng')
                    ->state(fn (Product $record): int =>
                        $record->variants->isNotEmpty()
                            ? (int) $record->variants->sum('stock')
                            : (int) $record->stock
                    )
                    ->badge()
                    ->color(fn (int $state): string =>
                        $state <= 0 ? 'danger' : ($state <= 5 ? 'warning' : 'success')
                    )
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Trạng thái sản phẩm')
                    ->badge(),

                TextColumn::make('variants_count')
                    ->label('Số biến thể')
                    ->state(fn (Product $record): int =>
                        $record->variants->count()
                    ),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Trạng thái sản phẩm')
                    ->options([
                        'active' => 'Đang kinh doanh',
                        'inactive' => 'Ngừng kinh doanh',
                    ]),
            ])
            ->defaultSort('product_id', 'asc')
            ->defaultPaginationPageOption(25);
    }
}