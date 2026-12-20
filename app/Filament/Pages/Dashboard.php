<?php

namespace App\Filament\Pages;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $title = 'Tổng quan kinh doanh';

    protected static ?string $navigationLabel = 'Tổng quan';

    protected static string $routePath = '/';

    protected bool $persistsFiltersInSession = true;

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('period')
                    ->label('Khoảng thời gian')
                    ->options([
                        'today' => 'Hôm nay',
                        'yesterday' => 'Hôm qua',
                        '7days' => '7 ngày qua',
                        '30days' => '30 ngày qua',
                        'this_month' => 'Tháng này',
                        'last_month' => 'Tháng trước',
                        'this_year' => 'Năm nay',
                        'custom' => 'Tùy chỉnh ngày giờ',
                    ])
                    ->default('30days')
                    ->native(false)
                    ->live()
                    ->required(),

                DateTimePicker::make('start')
                    ->label('Thời gian bắt đầu')
                    ->timezone('Asia/Ho_Chi_Minh')
                    ->seconds(false)
                    ->minutesStep(1)
                    ->displayFormat('d/m/Y H:i')
                    ->format('Y-m-d H:i')
                    ->default(now('Asia/Ho_Chi_Minh')->subDays(29)->startOfDay())
                    ->visible(fn (Get $get): bool => $get('period') === 'custom')
                    ->required(fn (Get $get): bool => $get('period') === 'custom'),

                DateTimePicker::make('end')
                    ->label('Thời gian kết thúc')
                    ->timezone('Asia/Ho_Chi_Minh')
                    ->seconds(false)
                    ->minutesStep(1)
                    ->displayFormat('d/m/Y H:i')
                    ->format('Y-m-d H:i')
                    ->default(now('Asia/Ho_Chi_Minh'))
                    ->visible(fn (Get $get): bool => $get('period') === 'custom')
                    ->required(fn (Get $get): bool => $get('period') === 'custom'),
            ])
            ->columns([
                'default' => 1,
                'md' => 2,
                'xl' => 3,
            ]);
    }
}
