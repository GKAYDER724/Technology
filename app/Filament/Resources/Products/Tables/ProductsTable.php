<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use App\Support\Money;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Filament\Actions\DeleteAction;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn ($query) => $query->with(['images', 'variants'])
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

                TextColumn::make('type')
                    ->label('Loại')
                    ->badge()
                    ->state(fn (Product $record): string => $record->isVariable()
                        ? 'Có ' . $record->variants->count() . ' biến thể'
                        : 'Đơn giản')
                    ->color(fn (Product $record): string => $record->isVariable() ? 'info' : 'gray'),

                TextColumn::make('category.name')
                    ->label('Danh mục')
                    ->placeholder('Chưa có danh mục'),

                TextColumn::make('base_price')
                    ->label('Giá gốc')
                    ->state(function (Product $record): string {
                        if (! $record->isVariable()) {
                            return Money::vnd($record->base_price);
                        }

                        $range = $record->variantPriceRange('price');

                        return self::rangeLabel($range['min'], $range['max']);
                    }),

                TextColumn::make('sale_price')
                    ->label('Giá khuyến mãi')
                    ->state(function (Product $record): string {
                        if (! $record->isVariable()) {
                            return $record->sale_price !== null
                                ? Money::vnd($record->sale_price)
                                : 'Không giảm giá';
                        }

                        $range = $record->variantPriceRange('sale_price');

                        return $range['min'] === null
                            ? 'Không giảm giá'
                            : self::rangeLabel($range['min'], $range['max']);
                    }),

                TextColumn::make('stock')
                    ->label('Tồn kho')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'danger',
                        'hidden' => 'gray',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Đang kinh doanh',
                        'inactive' => 'Ngừng kinh doanh',
                        'hidden' => 'Đang ẩn',
                        default => $state,
                    }),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Danh mục')
                    ->options(
                        DB::table('categories')
                            ->where('status', 'active')
                            ->pluck('name', 'category_id')
                            ->toArray()
                    ),

                SelectFilter::make('status')
                    ->label('Trạng thái')
                    ->options([
                        'active' => 'Đang kinh doanh',
                        'inactive' => 'Ngừng kinh doanh',
                        'hidden' => 'Đang ẩn',
                    ]),
            ])
                        ->recordActions([
                ViewAction::make()
                    ->label('Xem'),

                EditAction::make()
                    ->label('Chỉnh sửa'),

                DeleteAction::make()
                    ->label('Chuyển vào thùng rác')
                    ->modalHeading('Chuyển sản phẩm vào thùng rác')
                    ->modalDescription('Sản phẩm sẽ được chuyển vào thùng rác. Bạn có 5 phút để khôi phục trước khi hệ thống xét xóa tự động.')
                    ->visible(fn (): bool => (int) auth()->user()?->role_id === 1)
                    ->authorize(fn (Product $record): bool =>
                        (int) auth()->user()?->role_id === 1
                        && ! $record->trashed()
                    ),
            ])
            ->toolbarActions([]);
    }

    private static function rangeLabel(?float $min, ?float $max): string
    {
        if ($min === null) {
            return '—';
        }

        return $min === $max
            ? Money::vnd($min)
            : Money::vnd($min) . ' – ' . Money::vnd($max);
    }
}
