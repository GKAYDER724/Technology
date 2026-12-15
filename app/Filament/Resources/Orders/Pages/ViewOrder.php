<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\OrderAssignmentHistory;
use App\Models\User;
use App\Services\OrderStatusService;
use App\Services\OrderCancellationService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\DB;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected static ?string $title = 'Chi tiết đơn hàng';

    protected function getHeaderActions(): array
    {
        return [
            // ==========================================
            // ADMIN DUYỆT YÊU CẦU HỦY ĐƠN
            // ==========================================
            Action::make('approveCancellation')
                ->label('Duyệt hủy đơn')
                ->color('danger')
                ->icon('heroicon-o-check-circle')
                ->visible(
                    fn(Order $record): bool =>
                    (int) auth()->user()?->role_id === 1
                        && $record->cancellation()
                        ->where('status', 'requested')
                        ->exists()
                )
                ->requiresConfirmation()
                ->modalHeading('Xác nhận duyệt hủy đơn hàng')
                ->modalDescription(
                    'Sau khi duyệt, đơn hàng sẽ chuyển sang Đã hủy và tồn kho được hoàn lại theo phương thức thanh toán.'
                )
                ->modalSubmitActionLabel('Xác nhận duyệt hủy')
                ->action(function (Order $record): void {
                    app(OrderCancellationService::class)->approve(
                        (int) $record->cancellation()
                            ->where('status', 'requested')
                            ->value('cancellation_id')
                    );

                    $record->refresh();

                    Notification::make()
                        ->title('Đã duyệt hủy đơn hàng')
                        ->body('Đơn hàng đã chuyển sang trạng thái Đã hủy.')
                        ->success()
                        ->send();
                }),

            // ==========================================
            // ADMIN TỪ CHỐI YÊU CẦU HỦY ĐƠN
            // ==========================================
            Action::make('rejectCancellation')
                ->label('Từ chối hủy đơn')
                ->color('gray')
                ->icon('heroicon-o-x-circle')
                ->visible(
                    fn(Order $record): bool =>
                    (int) auth()->user()?->role_id === 1
                        && $record->cancellation()
                        ->where('status', 'requested')
                        ->exists()
                )
                ->requiresConfirmation()
                ->modalHeading('Xác nhận từ chối yêu cầu hủy')
                ->modalDescription(
                    'Bạn có chắc chắn muốn từ chối yêu cầu hủy đơn hàng này không?'
                )
                ->modalSubmitActionLabel('Xác nhận từ chối')
                ->action(function (Order $record): void {
                    $cancellationId = $record->cancellation()
                        ->where('status', 'requested')
                        ->value('cancellation_id');

                    app(OrderCancellationService::class)->reject(
                        (int) $cancellationId
                    );

                    $record->refresh();

                    Notification::make()
                        ->title('Đã từ chối yêu cầu hủy')
                        ->body('Đơn hàng vẫn giữ nguyên trạng thái hiện tại.')
                        ->warning()
                        ->send();
                }),
            // ==========================================
            // CẬP NHẬT TRẠNG THÁI ĐƠN HÀNG
            // ==========================================
            Action::make('updateStatus')
                ->label('Cập nhật trạng thái')
                ->color('success')
                ->icon('heroicon-o-arrow-path')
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
                        ->placeholder(
                            'Ví dụ: Đã kiểm tra sản phẩm và chuẩn bị giao hàng.'
                        )
                        ->rows(3)
                        ->maxLength(1000),
                ])
                ->action(function (Order $record, array $data): void {
                    app(OrderStatusService::class)->update(
                        $record,
                        $data['new_status'],
                        $data['note'] ?? null
                    );

                    $record->refresh();

                    Notification::make()
                        ->title('Cập nhật trạng thái thành công')
                        ->body(
                            'Trạng thái mới đã được lưu vào lịch sử đơn hàng.'
                        )
                        ->success()
                        ->send();
                }),

            // ==========================================
            // PHÂN CÔNG NHÂN VIÊN
            // ==========================================
            Action::make('assignStaff')
                ->label('Phân công nhân viên')
                ->color('primary')
                ->icon('heroicon-o-user-plus')
                ->visible(
                    fn(): bool =>
                    (int) auth()->user()?->role_id === 1
                )
                ->modalHeading('Phân công nhân viên xử lý')
                ->modalDescription(
                    'Chọn nhân viên chịu trách nhiệm xử lý đơn hàng này.'
                )
                ->modalSubmitActionLabel('Xác nhận phân công')
                ->schema([
                    Select::make('new_assigned_to')
                        ->label('Nhân viên phụ trách')
                        ->options(
                            fn(): array => User::query()
                                ->where('role_id', 2)
                                ->where('status', 'active')
                                ->orderBy('fullname')
                                ->pluck('fullname', 'user_id')
                                ->all()
                        )
                        ->searchable()
                        ->preload()
                        ->required(),

                    Textarea::make('note')
                        ->label('Ghi chú phân công')
                        ->placeholder(
                            'Ví dụ: Phụ trách kiểm tra và chuẩn bị đơn hàng.'
                        )
                        ->rows(3)
                        ->maxLength(1000),
                ])
                ->fillForm(
                    fn(Order $record): array => [
                        'new_assigned_to' => $record->assigned_to,
                    ]
                )
                ->action(function (Order $record, array $data): void {
                    // Chỉ Admin được phân công nhân viên.
                    abort_unless(
                        (int) auth()->user()?->role_id === 1,
                        403
                    );

                    $changed = DB::transaction(
                        function () use ($record, $data): bool {
                            // Khóa đơn hàng khi cập nhật.
                            $order = Order::query()
                                ->lockForUpdate()
                                ->findOrFail($record->getKey());

                            // Kiểm tra nhân viên còn hoạt động.
                            $staff = User::query()
                                ->where('role_id', 2)
                                ->where('status', 'active')
                                ->whereKey($data['new_assigned_to'])
                                ->firstOrFail();

                            $oldStaffId = $order->assigned_to;
                            $newStaffId = $staff->user_id;

                            // Không tạo lịch sử nếu không thay đổi.
                            if (
                                (int) $oldStaffId === (int) $newStaffId
                            ) {
                                return false;
                            }

                            // Ghi lịch sử phân công.
                            OrderAssignmentHistory::create([
                                'order_id' => $order->order_id,
                                'old_assigned_to' => $oldStaffId,
                                'new_assigned_to' => $newStaffId,
                                'assigned_by' => auth()->id(),
                                'note' => filled($data['note'] ?? null)
                                    ? trim($data['note'])
                                    : null,
                            ]);

                            // Cập nhật nhân viên phụ trách.
                            $order->assigned_to = $newStaffId;
                            $order->save();

                            return true;
                        },
                        3
                    );

                    if (! $changed) {
                        Notification::make()
                            ->title('Không có thay đổi')
                            ->body(
                                'Đơn hàng đã được giao cho nhân viên này.'
                            )
                            ->warning()
                            ->send();

                        return;
                    }

                    $record->refresh();

                    Notification::make()
                        ->title('Phân công thành công')
                        ->body(
                            'Đã cập nhật nhân viên phụ trách và lưu lịch sử.'
                        )
                        ->success()
                        ->send();
                }),
        ];
    }
}
