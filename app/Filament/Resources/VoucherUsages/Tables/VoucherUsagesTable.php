<?php

namespace App\Filament\Resources\VoucherUsages\Tables;

use App\Models\Voucher;
use App\Models\VoucherUsage;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VoucherUsagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('voucher.code')
                    ->label('Mã voucher')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->placeholder('Voucher không còn tồn tại'),

                TextColumn::make('order.order_code')
                    ->label('Mã đơn hàng')
                    ->searchable()
                    ->sortable()
                    ->placeholder('Không có đơn hàng'),

                TextColumn::make('user.fullname')
                    ->label('Khách hàng')
                    ->searchable()
                    ->placeholder('Không xác định'),

                TextColumn::make('discount_amount')
                    ->label('Số tiền giảm')
                    ->formatStateUsing(fn ($state): string =>
                        number_format((float) $state, 0, ',', '.') . ' VNĐ'
                    )
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Trạng thái sử dụng')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'reserved' => 'Đang giữ chỗ',
                        'used' => 'Đã sử dụng',
                        'restored' => 'Đã hoàn lượt',
                        'expired' => 'Hết hạn giữ chỗ',
                        'released' => 'Đã giải phóng',
                        default => 'Không xác định',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'used' => 'success',
                        'reserved' => 'info',
                        'restored' => 'warning',
                        'expired', 'released' => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('reserved_until')
                    ->label('Hạn giữ chỗ')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('used_at')
                    ->label('Thời điểm sử dụng')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Chưa sử dụng')
                    ->sortable(),

                TextColumn::make('restored_at')
                    ->label('Thời điểm hoàn lượt')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Ngày ghi nhận')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Trạng thái')
                    ->options([
                        'reserved' => 'Đang giữ chỗ',
                        'used' => 'Đã sử dụng',
                        'restored' => 'Đã hoàn lượt',
                        'expired' => 'Hết hạn giữ chỗ',
                        'released' => 'Đã giải phóng',
                    ]),

                SelectFilter::make('voucher_id')
                    ->label('Voucher')
                    ->options(fn (): array => Voucher::query()
                        ->orderBy('code')
                        ->pluck('code', 'voucher_id')
                        ->all()
                    ),

                SelectFilter::make('user_id')
                    ->label('Khách hàng')
                    ->relationship('user', 'fullname')
                    ->searchable()
                    ->preload(),
            ])
            ->emptyStateHeading('Chưa có lịch sử sử dụng')
            ->emptyStateDescription('Lịch sử sẽ được ghi nhận khi khách hàng sử dụng voucher trong đơn hàng.');
    }
}
