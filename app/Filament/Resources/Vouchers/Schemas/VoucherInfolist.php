<?php

namespace App\Filament\Resources\Vouchers\Schemas;

use App\Models\Voucher;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VoucherInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin chương trình')
                    ->schema([
                        TextEntry::make('code')
                            ->label('Mã voucher')
                            ->copyable()
                            ->weight('bold'),

                        TextEntry::make('name')
                            ->label('Tên chương trình'),

                        TextEntry::make('description')
                            ->label('Mô tả')
                            ->placeholder('Không có mô tả')
                            ->columnSpanFull(),

                        TextEntry::make('status')
                            ->label('Trạng thái')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => match ($state) {
                                'active' => 'Đang bật',
                                'inactive' => 'Đã tắt',
                                default => 'Không xác định',
                            })
                            ->color(fn (?string $state): string => match ($state) {
                                'active' => 'success',
                                'inactive' => 'danger',
                                default => 'gray',
                            }),
                    ])
                    ->columns(2),

                Section::make('Cấu hình giảm giá')
                    ->schema([
                        TextEntry::make('discount_type')
                            ->label('Loại giảm giá')
                            ->formatStateUsing(fn (?string $state): string => match ($state) {
                                'percentage' => 'Theo phần trăm',
                                'fixed' => 'Số tiền cố định',
                                default => 'Không xác định',
                            }),

                        TextEntry::make('discount_value')
                            ->label('Giá trị giảm')
                            ->formatStateUsing(function ($state, Voucher $record): string {
                                if ($record->discount_type === 'percentage') {
                                    return rtrim(rtrim(number_format((float) $state, 2, ',', '.'), '0'), ',') . '%';
                                }

                                return number_format((float) $state, 0, ',', '.') . ' VNĐ';
                            }),

                        TextEntry::make('max_discount')
                            ->label('Mức giảm tối đa')
                            ->formatStateUsing(fn ($state): string =>
                                $state === null
                                    ? 'Không giới hạn'
                                    : number_format((float) $state, 0, ',', '.') . ' VNĐ'
                            ),

                        TextEntry::make('min_order_amount')
                            ->label('Đơn hàng tối thiểu')
                            ->money('VND', locale: 'vi')
                            ->placeholder('0 VNĐ'),
                    ])
                    ->columns(2),

                Section::make('Giới hạn sử dụng')
                    ->schema([
                        TextEntry::make('used_count')
                            ->label('Số lượt đã sử dụng'),

                        TextEntry::make('usage_limit')
                            ->label('Tổng lượt tối đa')
                            ->formatStateUsing(fn ($state): string =>
                                $state === null ? 'Không giới hạn' : number_format((int) $state)
                            ),

                        TextEntry::make('usage_per_user')
                            ->label('Lượt tối đa mỗi khách')
                            ->formatStateUsing(fn ($state): string =>
                                $state === null ? 'Không giới hạn' : number_format((int) $state)
                            ),

                        TextEntry::make('usages_count')
                            ->label('Số bản ghi lịch sử sử dụng'),
                    ])
                    ->columns(2),

                Section::make('Thời gian áp dụng')
                    ->schema([
                        TextEntry::make('starts_at')
                            ->label('Bắt đầu')
                            ->dateTime('d/m/Y H:i'),

                        TextEntry::make('expires_at')
                            ->label('Kết thúc')
                            ->dateTime('d/m/Y H:i'),

                        TextEntry::make('created_at')
                            ->label('Ngày tạo')
                            ->dateTime('d/m/Y H:i'),

                        TextEntry::make('updated_at')
                            ->label('Cập nhật lần cuối')
                            ->dateTime('d/m/Y H:i'),
                    ])
                    ->columns(2),
            ]);
    }
}
