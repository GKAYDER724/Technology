<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use BackedEnum;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Grid::make(['default' => 1, 'lg' => 3])
                    ->schema([
                        Group::make([
                            self::overviewSection(),
                            self::shippingSection(),
                            self::itemsSection(),
                            self::statusHistorySection(),
                            self::assignmentHistorySection(),
                        ])->columnSpan(['lg' => 2]),

                        Group::make([
                            self::recipientSection(),
                        ])->columnSpan(['lg' => 1]),
                    ]),
            ]);
    }

    protected static function normalize(mixed $state): ?string
    {
        if ($state instanceof BackedEnum) {
            $state = $state->value;
        }

        return $state === null ? null : (string) $state;
    }

    protected static function statusLabel(mixed $state): string
    {
        return OrderStatus::labelFor(self::normalize($state));
    }

    protected static function statusColor(mixed $state): string
    {
        return OrderStatus::colorFor(self::normalize($state));
    }

    protected static function money(mixed $state): string
    {
        return number_format((float) $state, 0, ',', '.') . ' đ';
    }

    protected static function overviewSection(): Section
    {
        return Section::make('Tổng quan đơn hàng')
            ->icon('heroicon-o-shopping-bag')
            ->columns(2)
            ->schema([
                TextEntry::make('order_code')
                    ->label('Mã đơn hàng')
                    ->icon('heroicon-o-hashtag')
                    ->copyable()
                    ->weight('bold')
                    ->size('lg'),

                TextEntry::make('status')
                    ->label('Trạng thái')
                    ->badge()
                    ->size('lg')
                    ->formatStateUsing(fn ($state) => self::statusLabel($state))
                    ->color(fn ($state) => self::statusColor($state)),

                TextEntry::make('created_at')
                    ->label('Ngày đặt hàng')
                    ->dateTime('d/m/Y H:i')
                    ->icon('heroicon-o-calendar'),

                TextEntry::make('payment_method')
                    ->label('Phương thức thanh toán')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'COD' => 'Thanh toán khi nhận hàng',
                        'BANKING' => 'Chuyển khoản ngân hàng',
                        'VNPAY' => 'Thanh toán VNPay',
                        default => $state ?: 'Chưa xác định',
                    }),

                TextEntry::make('total_amount')
                    ->label('Tổng tiền đơn hàng')
                    ->formatStateUsing(fn ($state) => self::money($state))
                    ->weight('bold')
                    ->color('success')
                    ->size('lg'),
            ]);
    }

    protected static function shippingSection(): Section
    {
        return Section::make('Vận chuyển và giao hàng')
            ->icon('heroicon-o-truck')
            ->columns(2)
            ->hidden(fn ($record) =>
                $record === null
                    || (
                        blank($record->shipping_carrier)
                        && blank($record->shipped_at)
                    )
            )
            ->schema([
                TextEntry::make('shipping_carrier')
                    ->label('Đơn vị vận chuyển')
                    ->placeholder('Chưa cập nhật')
                    ->weight('bold'),

                TextEntry::make('tracking_code')
                    ->label('Mã vận đơn')
                    ->placeholder('Không có (cửa hàng tự giao)')
                    ->copyable(),

                TextEntry::make('estimated_delivery_date')
                    ->label('Dự kiến giao')
                    ->date('d/m/Y')
                    ->placeholder('Chưa có'),

                TextEntry::make('shipped_at')
                    ->label('Bàn giao vận chuyển lúc')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Chưa bàn giao'),

                TextEntry::make('completed_at')
                    ->label('Khách xác nhận nhận hàng lúc')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Khách chưa xác nhận')
                    ->columnSpanFull(),
            ]);
    }

    protected static function itemsSection(): Section
    {
        return Section::make('Sản phẩm trong đơn hàng')
            ->icon('heroicon-o-cube')
            ->schema([
                RepeatableEntry::make('items')
                    ->hiddenLabel()
                    ->table([
                        TableColumn::make('Sản phẩm'),
                        TableColumn::make('Phân loại'),
                        TableColumn::make('SL')->alignment(Alignment::Center),
                        TableColumn::make('Đơn giá')->alignment(Alignment::End),
                        TableColumn::make('Thành tiền')->alignment(Alignment::End),
                    ])
                    ->schema([
                        TextEntry::make('product.name')
                            ->weight('bold')
                            ->placeholder('Sản phẩm không xác định'),

                        TextEntry::make('variant.variant_name')
                            ->placeholder('Mặc định'),

                        TextEntry::make('quantity')
                            ->numeric(),

                        TextEntry::make('unit_price')
                            ->formatStateUsing(fn ($state) => self::money($state)),

                        TextEntry::make('line_total')
                            ->state(fn ($record) =>
                                (float) $record->quantity * (float) $record->unit_price
                            )
                            ->formatStateUsing(fn ($state) => self::money($state))
                            ->weight('bold')
                            ->color('success'),
                    ]),
            ]);
    }

    protected static function statusHistorySection(): Section
    {
        return Section::make('Lịch sử xử lý đơn hàng')
            ->description('Theo dõi các lần thay đổi trạng thái, người thực hiện và ghi chú.')
            ->icon('heroicon-o-clock')
            ->collapsible()
            ->hidden(fn ($record) =>
                $record === null || $record->statusHistories->isEmpty()
            )
            ->schema([
                RepeatableEntry::make('statusHistories')
                    ->hiddenLabel()
                    ->schema([
                        TextEntry::make('old_status')
                            ->label('Trạng thái trước')
                            ->formatStateUsing(fn ($state) =>
                                $state ? self::statusLabel($state) : 'Khởi tạo'
                            ),

                        TextEntry::make('new_status')
                            ->label('Trạng thái mới')
                            ->badge()
                            ->formatStateUsing(fn ($state) => self::statusLabel($state))
                            ->color(fn ($state) => self::statusColor($state)),

                        TextEntry::make('changedBy.fullname')
                            ->label('Người cập nhật')
                            ->placeholder('Hệ thống hoặc tài khoản không còn tồn tại'),

                        TextEntry::make('created_at')
                            ->label('Thời gian')
                            ->dateTime('d/m/Y H:i:s'),

                        TextEntry::make('note')
                            ->label('Ghi chú')
                            ->placeholder('Không có ghi chú')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    protected static function assignmentHistorySection(): Section
    {
        return Section::make('Lịch sử phân công nhân viên')
            ->description('Theo dõi những lần giao hoặc thay đổi nhân viên phụ trách.')
            ->icon('heroicon-o-users')
            ->collapsible()
            ->collapsed()
            ->hidden(fn ($record) =>
                $record === null || $record->assignmentHistories->isEmpty()
            )
            ->schema([
                RepeatableEntry::make('assignmentHistories')
                    ->hiddenLabel()
                    ->schema([
                        TextEntry::make('oldAssignee.fullname')
                            ->label('Nhân viên trước')
                            ->placeholder('Chưa có'),

                        TextEntry::make('newAssignee.fullname')
                            ->label('Nhân viên mới')
                            ->placeholder('Chưa có'),

                        TextEntry::make('assignedBy.fullname')
                            ->label('Người phân công')
                            ->placeholder('Không xác định'),

                        TextEntry::make('created_at')
                            ->label('Thời gian phân công')
                            ->dateTime('d/m/Y H:i:s'),
                    ]),
            ]);
    }

    protected static function recipientSection(): Section
    {
        return Section::make('Thông tin người nhận')
            ->icon('heroicon-o-user-circle')
            ->schema([
                TextEntry::make('name')
                    ->label('Người nhận')
                    ->icon('heroicon-o-user')
                    ->weight('bold'),

                TextEntry::make('phone')
                    ->label('Số điện thoại')
                    ->icon('heroicon-o-phone')
                    ->url(fn ($state) => $state ? "tel:{$state}" : null)
                    ->copyable(),

                TextEntry::make('address')
                    ->label('Địa chỉ giao hàng')
                    ->icon('heroicon-o-map-pin')
                    ->copyable(),
            ]);
    }

    protected static function staffSection(): Section
    {
        return Section::make('Nhân viên phụ trách')
            ->icon('heroicon-o-identification')
            ->schema([
                TextEntry::make('assignedStaff.fullname')
                    ->label('Nhân viên')
                    ->placeholder('Chưa phân công')
                    ->weight('bold'),

                TextEntry::make('assignedStaff.email')
                    ->label('Email')
                    ->placeholder('Chưa có thông tin')
                    ->copyable(),
            ]);
    }
}
