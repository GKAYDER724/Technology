<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Support\SpecParser;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/**
 * Khối "Thông số kỹ thuật" cho form sản phẩm (Filament 4).
 * Dùng trong ProductForm: ->components([ ..., ProductSpecsSection::make(), ... ])
 */
class ProductSpecsSection
{
    public static function make(): Section
    {
        return Section::make('Thông số kỹ thuật')
            ->description('Chọn mẫu rồi điền giá trị, hoặc dán nhanh thông số copy từ web. Dòng nào để trống sẽ không hiện ở trang sản phẩm.')
            ->collapsible()
            ->columnSpanFull()
            ->schema([
                Select::make('spec_preset')
                    ->label('Thêm nhanh theo mẫu')
                    ->placeholder('Chọn loại sản phẩm (Chuột, Bàn phím, Laptop...)')
                    ->options(array_combine(array_keys(SpecParser::presets()), array_keys(SpecParser::presets())))
                    ->live()
                    ->dehydrated(false)
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                        if (! $state) {
                            return;
                        }

                        $current = (array) ($get('specifications') ?? []);

                        foreach (SpecParser::preset($state) as $key) {
                            $current[$key] ??= '';
                        }

                        $set('specifications', $current);
                        $set('spec_preset', null);
                    }),

                Textarea::make('spec_paste')
                    ->label('Dán nhanh thông số')
                    ->placeholder("Mỗi dòng một thông số, ví dụ:\nPin: 70 giờ\nTrọng lượng: 55g\nKết nối: Không dây 2.4GHz")
                    ->helperText('Dán xong bấm ra ngoài ô, hệ thống tự chuyển thành bảng bên dưới. Hiểu dạng "Tên: Giá trị" hoặc bảng copy từ web.')
                    ->rows(5)
                    ->live(onBlur: true)
                    ->dehydrated(false)
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                        $parsed = SpecParser::parse($state);

                        if ($parsed === []) {
                            return;
                        }

                        $set('specifications', array_merge((array) ($get('specifications') ?? []), $parsed));
                        $set('spec_paste', null);
                    }),

                KeyValue::make('specifications')
                    ->label('Bảng thông số')
                    ->keyLabel('Thông số')
                    ->valueLabel('Giá trị')
                    ->keyPlaceholder('VD: Pin')
                    ->valuePlaceholder('VD: 70 giờ')
                    ->addActionLabel('Thêm dòng')
                    ->reorderable()
                    ->columnSpanFull(),
            ]);
    }
}
