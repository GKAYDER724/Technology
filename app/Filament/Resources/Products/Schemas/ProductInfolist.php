<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Product;
use App\Support\Money;
use Filament\Infolists\Components\ColorEntry;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin chung')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('name')->label('Tên sản phẩm'),
                        TextEntry::make('sku')->label('Mã SKU'),
                        TextEntry::make('category.name')->label('Danh mục')->placeholder('Chưa có danh mục'),
                        TextEntry::make('status')
                            ->label('Trạng thái')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'active' => 'Đang kinh doanh',
                                'inactive' => 'Ngừng kinh doanh',
                                'hidden' => 'Đang ẩn',
                                default => $state,
                            }),
                        TextEntry::make('stock')->label('Tổng tồn kho')->numeric(),
                    ]),

                Section::make('Biến thể')
                    ->visible(fn (Product $record): bool => $record->isVariable())
                    ->schema([
                        RepeatableEntry::make('variants')
                            ->hiddenLabel()
                            ->columns(4)
                            ->schema([
                                ImageEntry::make('display_image')->label('Ảnh')->square()->imageSize(60),
                                TextEntry::make('variant_name')->label('Biến thể'),
                                TextEntry::make('sku')->label('SKU'),
                                ColorEntry::make('color_hex')->label('Màu')->placeholder('—'),
                                TextEntry::make('price')
                                    ->label('Giá gốc')
                                    ->formatStateUsing(fn ($state) => Money::vnd($state)),
                                TextEntry::make('sale_price')
                                    ->label('Giá khuyến mãi')
                                    ->formatStateUsing(fn ($state) => Money::vnd($state))
                                    ->placeholder('Không giảm giá'),
                                TextEntry::make('stock')->label('Tồn kho')->numeric(),
                                IconEntry::make('is_default_choice')->label('Chọn sẵn')->boolean(),
                            ]),
                    ]),
            ]);
    }
}