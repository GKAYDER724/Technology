<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use App\Models\User;
use App\Services\OrderStatusService;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order_code')
                    ->label('Mã đơn hàng')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold'),

                TextColumn::make('name')
                    ->label('Khách hàng')
                    ->searchable()
                    ->sortable()
                    ->description(fn(Order $record) => $record->phone),

                TextColumn::make('total_amount')
                    ->label('Tổng tiền')
                    ->formatStateUsing(
                        fn($state) => number_format(
                            (float) $state,
                            0,
                            ',',
                            '.'
                        ) . ' đ'
                    )
                    ->sortable()
                    ->weight('semibold'),

                TextColumn::make('payment_method')
                    ->label('Thanh toán')
                    ->badge()
                    ->formatStateUsing(fn($state) => match (strtoupper((string) $state)) {
                        'COD' => 'COD',
                        'BANKING' => 'Chuyển khoản',
                        'VNPAY' => 'VNPay',
                        default => $state,
                    })
                    ->color(fn($state) => match (strtoupper((string) $state)) {
                        'COD' => 'info',
                        'BANKING' => 'primary',
                        'VNPAY' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('status')
                    ->label('Trạng thái đơn hàng')
                    ->badge()
                    ->formatStateUsing(fn($state) => match ($state) {
                        'pending' => 'Chờ xử lý',
                        'processing' => 'Đang xử lý',
                        'shipping' => 'Đang giao hàng',
                        'completed' => 'Hoàn thành',
                        'delivered' => 'Đã giao (cũ)',
                        'cancelled' => 'Đã hủy',
                        default => $state,
                    })
                    ->color(fn($state) => match ($state) {
                        'pending' => 'warning',
                        'processing' => 'info',
                        'shipping' => 'primary',
                        'completed', 'delivered' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('cancellation_status')
                    ->label('Yêu cầu hủy')
                    ->state(function (Order $record): string {
                        $cancellation = $record->cancellation
                            ->sortByDesc('requested_at')
                            ->first();

                        return match ($cancellation?->status) {
                            'requested' => 'Chờ Admin duyệt',
                            'approved' => 'Đã duyệt hủy',
                            'rejected' => 'Đã từ chối',
                            default => 'Không có yêu cầu',
                        };
                    })
                    ->badge()
                    ->color(function (Order $record): string {
                        $cancellation = $record->cancellation
                            ->sortByDesc('requested_at')
                            ->first();

                        return match ($cancellation?->status) {
                            'requested' => 'warning',
                            'approved' => 'danger',
                            'rejected' => 'gray',
                            default => 'gray',
                        };
                    })
                    ->visible(fn(): bool => (int) auth()->user()?->role_id === 1),

                TextColumn::make('assignedStaff.fullname')
                    ->label('Nhân viên phụ trách')
                    ->placeholder('Chưa phân công')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Ngày đặt')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Trạng thái đơn hàng')
                    ->options([
                        'pending' => 'Chờ xử lý',
                        'processing' => 'Đang xử lý',
                        'shipping' => 'Đang giao hàng',
                        'completed' => 'Hoàn thành',
                        'delivered' => 'Đã giao (cũ)',
                        'cancelled' => 'Đã hủy',
                    ]),

                SelectFilter::make('payment_method')
                    ->label('Phương thức thanh toán')
                    ->options([
                        'COD' => 'Thanh toán khi nhận hàng',
                        'BANKING' => 'Chuyển khoản',
                        'VNPAY' => 'VNPay',
                    ]),

                SelectFilter::make('assigned_to')
                    ->label('Nhân viên phụ trách')
                    ->options(
                        fn(): array => User::query()
                            ->where('role_id', 2)
                            ->orderBy('fullname')
                            ->pluck('fullname', 'user_id')
                            ->all()
                    )
                    ->visible(
                        fn(): bool => (int) auth()->user()?->role_id === 1
                    ),
            ])
            ->recordActions([
                // ==========================================
                // NHÂN VIÊN TỰ TIẾP NHẬN ĐƠN
                // ==========================================
                Action::make('acceptOrder')
                    ->label('Tiếp nhận đơn')
                    ->icon('heroicon-o-hand-raised')
                    ->color('primary')
                    ->visible(
                        fn(Order $record): bool =>
                        (int) auth()->user()?->role_id === 2
                            && $record->status === 'pending'
                            && $record->assigned_to === null
                    )
                    ->requiresConfirmation()
                    ->modalHeading('Tiếp nhận đơn hàng')
                    ->modalDescription(
                        'Bạn sẽ trở thành nhân viên phụ trách đơn hàng này và trạng thái đơn sẽ chuyển sang Đang xử lý.'
                    )
                    ->modalSubmitActionLabel('Xác nhận tiếp nhận')
                    ->action(function (Order $record): void {
                        app(OrderStatusService::class)->accept($record);

                        Notification::make()
                            ->title('Tiếp nhận đơn thành công')
                            ->body(
                                'Đơn hàng đã được giao cho bạn và chuyển sang Đang xử lý.'
                            )
                            ->success()
                            ->send();
                    }),

                // ==========================================
                // CẬP NHẬT TRẠNG THÁI
                // ==========================================
                Action::make('updateStatus')
                    ->label('Cập nhật')
                    ->icon('heroicon-o-arrow-path')
                    ->color('success')
                    ->visible(
                        fn(Order $record): bool =>
                        in_array(
                            (int) auth()->user()?->role_id,
                            [1, 2],
                            true
                        )
                            && in_array(
                                $record->status,
                                ['pending', 'processing'],
                                true
                            )
                            && $record->assigned_to !== null
                    )
                    ->modalHeading('Cập nhật trạng thái đơn hàng')
                    ->modalDescription(
                        'Chỉ chuyển sang Đang giao hàng khi đơn hàng đã được bàn giao thực tế cho đơn vị vận chuyển.'
                    )
                    ->modalSubmitActionLabel('Xác nhận cập nhật')
                    ->schema(fn(Order $record): array => [
                        Select::make('new_status')
                            ->label('Trạng thái tiếp theo')
                            ->options(
                                match ($record->status) {
                                    'pending' => [
                                        'processing' => 'Đang xử lý',
                                    ],
                                    'processing' => [
                                        'shipping' => 'Đang giao hàng',
                                    ],
                                    default => [],
                                }
                            )
                            ->required(),

                        Textarea::make('note')
                            ->label('Ghi chú xử lý')
                            ->placeholder('Nhập ghi chú nếu cần...')
                            ->rows(3)
                            ->maxLength(1000),
                    ])
                    ->action(function (
                        Order $record,
                        array $data
                    ): void {
                        app(OrderStatusService::class)->update(
                            $record,
                            $data['new_status'],
                            $data['note'] ?? null
                        );

                        Notification::make()
                            ->title('Cập nhật trạng thái thành công')
                            ->body(
                                'Đã lưu trạng thái mới và lịch sử xử lý đơn hàng.'
                            )
                            ->success()
                            ->send();
                    }),

                // ==========================================
                // XEM CHI TIẾT
                // ==========================================
                ViewAction::make()
                    ->label('Chi tiết')
                    ->icon('heroicon-o-eye')
                    ->visible(
                        fn(Order $record): bool =>
                        (int) auth()->user()?->role_id === 1
                            || (
                                (int) auth()->user()?->role_id === 2
                                && (int) $record->assigned_to
                                === (int) auth()->user()?->user_id
                            )
                    ),
            ])
            ->defaultPaginationPageOption(25);
    }
}
