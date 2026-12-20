<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderStatusService;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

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
                    ->formatStateUsing(fn($state) => OrderStatus::labelFor($state))
                    ->color(fn($state) => OrderStatus::colorFor($state))
                    ->description(
                        fn(Order $record): ?string => $record->statusEnum() === OrderStatus::Shipping
                            ? 'Chờ khách xác nhận đã nhận hàng'
                            : null
                    ),

                TextColumn::make('tracking_code')
                    ->label('Vận chuyển')
                    ->placeholder('Chưa bàn giao')
                    ->description(fn(Order $record): ?string => $record->shipping_carrier)
                    ->searchable()
                    ->copyable()
                    ->toggleable(),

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
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Ngày đặt')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Trạng thái đơn hàng')
                    ->options(OrderStatus::options())
                    // Đơn "Hoàn thành" bao gồm cả trạng thái cũ "delivered".
                    ->query(function ($query, array $data) {
                        $value = $data['value'] ?? null;

                        if (blank($value)) {
                            return $query;
                        }

                        return $value === OrderStatus::Completed->value
                            ? $query->whereIn('status', OrderStatus::successValues())
                            : $query->where('status', $value);
                    }),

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
                            && $record->statusEnum() !== null
                            && $record->statusEnum()->nextForStaff() !== []
                            && (
                                (int) auth()->user()?->role_id === 1
                                || $record->assigned_to !== null
                            )
                    )
                    ->modalHeading('Cập nhật trạng thái đơn hàng')
                    ->modalDescription(
                        'Chỉ chuyển sang Đang giao hàng khi đơn đã được bàn giao thực tế cho đơn vị vận chuyển. '
                            . 'Sau đó khách hàng sẽ tự bấm "Đã nhận hàng" để hoàn tất đơn.'
                    )
                    ->modalSubmitActionLabel('Xác nhận cập nhật')
                    ->schema(fn(Order $record): array => self::statusForm($record))
                    ->action(function (
                        Order $record,
                        array $data
                    ): void {
                        try {
                            app(OrderStatusService::class)->update(
                                $record,
                                $data['new_status'],
                                $data['note'] ?? null,
                                Arr::only($data, [
                                    'shipping_carrier',
                                    'tracking_code',
                                    'estimated_delivery_date',
                                ])
                            );
                        } catch (ValidationException $e) {
                            Notification::make()
                                ->title('Không thể cập nhật trạng thái')
                                ->body(collect($e->errors())->flatten()->first())
                                ->danger()
                                ->send();

                            return;
                        }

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

    /**
     * Biểu mẫu cập nhật trạng thái. Khi chuyển sang "Đang giao hàng"
     * nhân viên nhập đơn vị vận chuyển, mã vận đơn và ngày dự kiến giao.
     */
    protected static function statusForm(Order $record): array
    {
        $options = collect($record->statusEnum()?->nextForStaff() ?? [])
            ->mapWithKeys(fn(OrderStatus $status) => [$status->value => $status->label()])
            ->all();

        $fields = [
            Select::make('new_status')
                ->label('Trạng thái tiếp theo')
                ->options($options)
                ->default(array_key_first($options))
                ->required(),
        ];

        if (array_key_exists(OrderStatus::Shipping->value, $options)) {
            $carriers = (array) config('orders.carriers', []);
            $selfDelivery = (string) config('orders.self_delivery_carrier');

            $fields[] = Select::make('shipping_carrier')
                ->label('Đơn vị vận chuyển')
                ->options(array_combine($carriers, $carriers))
                ->required()
                ->live();

            $fields[] = TextInput::make('tracking_code')
                ->label('Mã vận đơn')
                ->placeholder('Ví dụ: GHN1234567890')
                ->maxLength(100)
                ->required(
                    fn(Get $get): bool => filled($get('shipping_carrier'))
                        && $get('shipping_carrier') !== $selfDelivery
                )
                ->helperText('Khách hàng sẽ thấy mã này để tra cứu trên trang đơn hàng.');

            $fields[] = DatePicker::make('estimated_delivery_date')
                ->label('Ngày dự kiến giao')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->minDate(today());
        }

        $fields[] = Textarea::make('note')
            ->label('Ghi chú nội bộ')
            ->placeholder('Nhập ghi chú nếu cần (khách hàng không nhìn thấy)...')
            ->rows(3)
            ->maxLength(1000);

        return $fields;
    }
}
