<?php

namespace App\Filament\Resources\Vouchers\Tables;

use App\Models\Voucher;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VouchersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Mã voucher')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold'),

                TextColumn::make('name')
                    ->label('Tên chương trình')
                    ->searchable()
                    ->limit(30)
                    ->tooltip(fn (Voucher $record): string => $record->name),

                TextColumn::make('discount_type')
                    ->label('Hình thức')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'percentage' => 'Phần trăm',
                        'fixed' => 'Số tiền',
                        default => 'Không xác định',
                    })
                    ->color('info'),

                TextColumn::make('discount_value')
                    ->label('Mức giảm')
                    ->formatStateUsing(function ($state, Voucher $record): string {
                        if ($record->discount_type === 'percentage') {
                            return rtrim(
                                rtrim(number_format((float) $state, 2, ',', '.'), '0'),
                                ','
                            ) . '%';
                        }

                        return number_format((float) $state, 0, ',', '.') . ' VNĐ';
                    }),

                TextColumn::make('usage_progress')
                    ->label('Lượt sử dụng')
                    ->state(fn (Voucher $record): string =>
                        number_format((int) $record->used_count)
                        . ' / '
                        . (
                            $record->usage_limit === null
                                ? '∞'
                                : number_format((int) $record->usage_limit)
                        )
                    )
                    ->description('Bao gồm lượt giữ chỗ thanh toán đang còn hiệu lực.'),

                TextColumn::make('starts_at')
                    ->label('Bắt đầu')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('expires_at')
                    ->label('Kết thúc')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('operational_status')
                    ->label('Tình trạng')
                    ->state(fn (Voucher $record): string => self::getOperationalStatus($record))
                    ->badge()
                    ->color(fn (Voucher $record): string => self::getOperationalStatusColor($record)),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Trạng thái cấu hình')
                    ->options([
                        'active' => 'Đang bật',
                        'inactive' => 'Đã tắt',
                    ]),

                SelectFilter::make('discount_type')
                    ->label('Hình thức giảm')
                    ->options([
                        'percentage' => 'Phần trăm',
                        'fixed' => 'Số tiền cố định',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([])
            ->emptyStateHeading('Chưa có voucher')
            ->emptyStateDescription('Tạo voucher để bắt đầu quản lý chương trình khuyến mãi.');
    }

    protected static function getOperationalStatus(Voucher $record): string
    {
        if ($record->status !== 'active') {
            return 'Đã tắt';
        }

        if ($record->starts_at && now()->lt($record->starts_at)) {
            return 'Sắp diễn ra';
        }

        if ($record->expires_at && now()->gt($record->expires_at)) {
            return 'Đã hết hạn';
        }

        if (
            $record->usage_limit !== null
            && (int) $record->used_count >= (int) $record->usage_limit
        ) {
            return 'Đã hết lượt';
        }

        return 'Đang áp dụng';
    }

    protected static function getOperationalStatusColor(Voucher $record): string
    {
        return match (self::getOperationalStatus($record)) {
            'Đang áp dụng' => 'success',
            'Sắp diễn ra' => 'info',
            'Đã hết lượt', 'Đã hết hạn' => 'warning',
            'Đã tắt' => 'danger',
            default => 'gray',
        };
    }
}
