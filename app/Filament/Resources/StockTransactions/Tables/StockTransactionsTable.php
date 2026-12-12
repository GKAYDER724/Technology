<?php

namespace App\Filament\Resources\StockTransactions\Tables;

use App\Models\StockTransaction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class StockTransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn ($query) => $query->with([
                    'product',
                    'variant',
                    'creator',
                    'order',
                ])
            )
            ->columns([
                TextColumn::make('transaction_id')
                    ->label('Mã giao dịch')
                    ->sortable(),

                TextColumn::make('product.name')
                    ->label('Sản phẩm')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('variant.variant_name')
                    ->label('Biến thể')
                    ->placeholder('Sản phẩm không có biến thể')
                    ->searchable(),

                TextColumn::make('transaction_type')
                    ->label('Loại giao dịch')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'opening_stock' => 'Tồn đầu kỳ',
                        'stock_in' => 'Nhập kho',
                        'stock_out' => 'Xuất kho',
                        'adjustment' => 'Điều chỉnh',
                        'sale' => 'Bán hàng',
                        default => $state,
                    })
                    ->color(fn ($state) => match ($state) {
                        'opening_stock' => 'info',
                        'stock_in' => 'success',
                        'stock_out' => 'warning',
                        'adjustment' => 'primary',
                        'sale' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('quantity')
                    ->label('Số lượng thay đổi')
                    ->formatStateUsing(
                        fn ($state) => ((int) $state > 0 ? '+' : '')
                            . number_format((int) $state)
                    )
                    ->sortable(),

                TextColumn::make('stock_before')
                    ->label('Tồn trước')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('stock_after')
                    ->label('Tồn sau')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('creator.fullname')
                    ->label('Người thực hiện')
                    ->placeholder('Không xác định')
                    ->searchable(),

                TextColumn::make('order.order_code')
                    ->label('Mã đơn hàng')
                    ->placeholder('Không liên quan đơn hàng')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('note')
                    ->label('Ghi chú')
                    ->placeholder('Không có ghi chú')
                    ->limit(40)
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Ngày giờ giao dịch')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('transaction_type')
                    ->label('Loại giao dịch')
                    ->options([
                        'opening_stock' => 'Tồn đầu kỳ',
                        'stock_in' => 'Nhập kho',
                        'stock_out' => 'Xuất kho',
                        'adjustment' => 'Điều chỉnh',
                        'sale' => 'Bán hàng',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(25);
    }
}
