<?php

namespace App\Filament\Resources\Reviews\Tables;

use App\Models\Review;
use App\Services\ReviewAdminService;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ReviewsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn ($query) => $query->with([
                    'user',
                    'product',
                ])
            )
            ->columns([
                TextColumn::make('review_id')
                    ->label('Mã đánh giá')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('user.fullname')
                    ->label('Khách hàng')
                    ->searchable()
                    ->sortable()
                    ->description(
                        fn (Review $record) => $record->user?->email
                    ),

                TextColumn::make('product.name')
                    ->label('Sản phẩm')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->placeholder('Sản phẩm không tồn tại'),

                TextColumn::make('rating')
                    ->label('Đánh giá')
                    ->formatStateUsing(
                        fn ($state) => $state !== null
                            ? str_repeat('★', (int) $state)
                                . str_repeat('☆', max(0, 5 - (int) $state))
                            : 'Chưa có điểm'
                    )
                    ->color('warning')
                    ->sortable(),

                TextColumn::make('title')
                    ->label('Tiêu đề')
                    ->searchable()
                    ->limit(40)
                    ->placeholder('Không có tiêu đề'),

                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'pending' => 'Chờ duyệt',
                        'approved' => 'Đã duyệt',
                        'rejected' => 'Đã từ chối',
                        default => 'Không xác định',
                    })
                    ->color(fn ($state) => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Ngày gửi')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Trạng thái đánh giá')
                    ->options([
                        'pending' => 'Chờ duyệt',
                        'approved' => 'Đã duyệt',
                        'rejected' => 'Đã từ chối',
                    ]),

                SelectFilter::make('rating')
                    ->label('Số sao')
                    ->options([
                        5 => '5 sao',
                        4 => '4 sao',
                        3 => '3 sao',
                        2 => '2 sao',
                        1 => '1 sao',
                    ]),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Chi tiết')
                    ->icon('heroicon-o-eye'),

                // Chỉ Admin được duyệt đánh giá.
                Action::make('approve')
                    ->label('Duyệt')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Duyệt đánh giá')
                    ->modalDescription(
                        'Bạn có chắc chắn muốn duyệt đánh giá này?'
                    )
                    ->visible(
                        fn (Review $record): bool =>
                            $record->status === 'pending'
                            && (int) auth()->user()?->role_id === 1
                    )
                    ->action(function (Review $record): void {
                        app(ReviewAdminService::class)->approve($record);

                        Notification::make()
                            ->title('Đã duyệt đánh giá')
                            ->success()
                            ->send();
                    }),

                // Chỉ Admin được từ chối đánh giá.
                Action::make('reject')
                    ->label('Từ chối')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(
                        fn (Review $record): bool =>
                            $record->status === 'pending'
                            && (int) auth()->user()?->role_id === 1
                    )
                    ->modalHeading('Từ chối đánh giá')
                    ->modalDescription(
                        'Vui lòng nhập lý do để khách hàng biết nội dung cần chỉnh sửa.'
                    )
                    ->form([
                        Textarea::make('reason')
                            ->label('Lý do từ chối')
                            ->placeholder(
                                'Nhập lý do từ chối đánh giá...'
                            )
                            ->required()
                            ->maxLength(1000)
                            ->rows(4),
                    ])
                    ->action(function (
                        Review $record,
                        array $data
                    ): void {
                        app(ReviewAdminService::class)->reject(
                            $record,
                            $data['reason']
                        );

                        Notification::make()
                            ->title('Đã từ chối đánh giá')
                            ->success()
                            ->send();
                    }),

                // Admin và Staff được phản hồi đánh giá đã duyệt.
                Action::make('reply')
                    ->label('Phản hồi')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('info')
                    ->visible(
                        fn (Review $record): bool =>
                            $record->status === 'approved'
                            && in_array(
                                (int) auth()->user()?->role_id,
                                [1, 2],
                                true
                            )
                    )
                    ->modalHeading('Phản hồi đánh giá')
                    ->modalDescription(
                        'Nội dung phản hồi sẽ được kiểm tra từ khóa trước khi lưu.'
                    )
                    ->form([
                        Textarea::make('content')
                            ->label('Nội dung phản hồi')
                            ->placeholder(
                                'Nhập nội dung phản hồi khách hàng...'
                            )
                            ->required()
                            ->maxLength(2000)
                            ->rows(5),
                    ])
                    ->action(function (
                        Review $record,
                        array $data
                    ): void {
                        app(ReviewAdminService::class)->reply(
                            $record,
                            $data['content']
                        );

                        Notification::make()
                            ->title('Đã gửi phản hồi')
                            ->success()
                            ->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(25);
    }
}
