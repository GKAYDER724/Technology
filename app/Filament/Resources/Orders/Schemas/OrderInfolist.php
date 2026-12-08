<?php

// app/Filament/Resources/Orders/Schemas/OrderInfolist.php

namespace App\Filament\Resources\Orders\Schemas;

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
                        // Cột trái (2/3): nội dung chính
                        Group::make([
                            self::overviewSection(),
                            self::itemsSection(),
                            self::statusHistorySection(),
                            self::assignmentHistorySection(),
                        ])->columnSpan(['lg' => 2]),

                        // Cột phải (1/3): liên hệ + phụ trách
                        Group::make([
                            self::recipientSection(),
                            self::staffSection(),
                        ])->columnSpan(['lg' => 1]),
                    ]),
            ]);
    }

    /* ---------------------------------------------------------------
     | Helpers dùng chung (sửa một chỗ là đủ)
     * ------------------------------------------------------------- */

    protected static function normalize(mixed $state): ?string
    {
        // Hỗ trợ cả khi model có cast enum lẫn khi là string thường
        return $state instanceof \BackedEnum ? (string) $state->value : ($state === null ? null : (string) $state);
    }

    protected static function statusLabel(mixed $state): string
    {
        $state = self::normalize($state);

        return match ($state) {
            'pending' => 'Chờ xử lý',
            'processing' => 'Đang xử lý',
            'delivered' => 'Đã giao',
            'cancelled' => 'Đã hủy',
            default => $state ?: 'Khởi tạo',
        };
    }

    protected static function statusColor(mixed $state): string
    {
        return match (self::normalize($state)) {
            'pending' => 'warning',
            'processing' => 'info',
            'delivered' => 'success',
            'cancelled' => 'danger',
            default => 'gray',
        };
    }

    protected static function money(mixed $state): string
    {
        return number_format((float) $state, 0, ',', '.') . ' đ';
    }

    /* ---------------------------------------------------------------
     | 1. Tổng quan
     * ------------------------------------------------------------- */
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
                    ->label('Thời gian đặt hàng')
                    ->icon('heroicon-o-calendar-days')
                    ->dateTime('d/m/Y H:i'),

                TextEntry::make('payment_method')
                    ->label('Thanh toán')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn ($state) => match (self::normalize($state)) {
                        'COD' => 'Thanh toán khi nhận hàng',
                        'BANKING' => 'Chuyển khoản ngân hàng',
                        default => $state,
                    }),

                TextEntry::make('total_amount')
                    ->label('Tổng giá trị đơn hàng')
                    ->formatStateUsing(fn ($state) => self::money($state))
                    ->color('success')
                    ->weight('bold')
                    ->size('xl')
                    ->columnSpanFull(),
            ]);
    }

    /* ---------------------------------------------------------------
     | 2. Sản phẩm (dạng bảng cho gọn)
     * ------------------------------------------------------------- */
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
                            ->state(fn ($record) => (float) $record->quantity * (float) $record->unit_price)
                            ->formatStateUsing(fn ($state) => self::money($state))
                            ->weight('bold')
                            ->color('success'),
                    ]),
            ]);
    }

    /* ---------------------------------------------------------------
     | 3. Lịch sử trạng thái (thu gọn được)
     * ------------------------------------------------------------- */
    protected static function statusHistorySection(): Section
    {
        return Section::make('Lịch sử xử lý đơn hàng')
            ->description('Theo dõi quá trình thay đổi trạng thái và người thực hiện.')
            ->icon('heroicon-o-clock')
            ->collapsible()
            ->schema([
                RepeatableEntry::make('statusHistories')
                    ->hiddenLabel()
                    ->schema([
                        TextEntry::make('old_status')
                            ->label('Từ')
                            ->badge()
                            ->formatStateUsing(fn ($state) => self::statusLabel($state))
                            ->color(fn ($state) => self::statusColor($state)),

                        TextEntry::make('new_status')
                            ->label('Thành')
                            ->badge()
                            ->formatStateUsing(fn ($state) => self::statusLabel($state))
                            ->color(fn ($state) => self::statusColor($state)),

                        TextEntry::make('created_at')
                            ->label('Thời gian')
                            ->dateTime('d/m/Y H:i'),

                        TextEntry::make('changedBy.fullname')
                            ->label('Người thực hiện')
                            ->placeholder('Không xác định'),

                        TextEntry::make('note')
                            ->label('Ghi chú')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ])
                    ->columns(4),
            ]);
    }

    /* ---------------------------------------------------------------
     | 4. Lịch sử phân công (ẩn khi rỗng, mặc định thu gọn)
     * ------------------------------------------------------------- */
    protected static function assignmentHistorySection(): Section
    {
        return Section::make('Lịch sử phân công nhân viên')
            ->description('Theo dõi những lần giao hoặc thay đổi nhân viên phụ trách.')
            ->icon('heroicon-o-users')
            ->collapsible()
            ->collapsed()
            ->hidden(fn ($record) => $record === null || $record->assignmentHistories->isEmpty())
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
                            ->label('Thời gian')
                            ->dateTime('d/m/Y H:i'),

                        TextEntry::make('note')
                            ->label('Ghi chú')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ])
                    ->columns(4),
            ]);
    }

    /* ---------------------------------------------------------------
     | 5. Người nhận (cột phải)
     * ------------------------------------------------------------- */
    protected static function recipientSection(): Section
    {
        return Section::make('Người nhận')
            ->icon('heroicon-o-user')
            ->schema([
                TextEntry::make('name')
                    ->label('Họ tên')
                    ->icon('heroicon-o-user-circle')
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

    /* ---------------------------------------------------------------
     | 6. Nhân viên phụ trách (cột phải)
     * ------------------------------------------------------------- */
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