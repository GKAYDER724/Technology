<?php

namespace App\Filament\Resources\Reviews\Schemas;

use App\Models\Review;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReviewInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin đánh giá')
                    ->icon('heroicon-o-star')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('review_id')
                                    ->label('Mã đánh giá'),

                                TextEntry::make('status')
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
                                    }),

                                TextEntry::make('created_at')
                                    ->label('Ngày gửi')
                                    ->dateTime('d/m/Y H:i'),
                            ]),

                        TextEntry::make('rating')
                            ->label('Số sao')
                            ->formatStateUsing(
                                fn ($state) => $state !== null
                                    ? str_repeat('★', (int) $state)
                                        . ' (' . $state . '/5)'
                                    : 'Chưa có đánh giá'
                            )
                            ->color('warning'),

                        TextEntry::make('title')
                            ->label('Tiêu đề')
                            ->placeholder('Không có tiêu đề'),

                        TextEntry::make('comment')
                            ->label('Nội dung đánh giá')
                            ->columnSpanFull()
                            ->placeholder('Không có nội dung')
                            ->prose(),
                    ]),

                Section::make('Khách hàng và sản phẩm')
                    ->icon('heroicon-o-shopping-bag')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('user.fullname')
                            ->label('Khách hàng')
                            ->placeholder('Không xác định'),

                        TextEntry::make('user.email')
                            ->label('Email')
                            ->placeholder('Không có email'),

                        TextEntry::make('product.name')
                            ->label('Sản phẩm')
                            ->placeholder('Sản phẩm không tồn tại')
                            ->columnSpanFull(),
                    ]),

                Section::make('Hình ảnh đánh giá')
                    ->icon('heroicon-o-photo')
                    ->schema([
                        RepeatableEntry::make('images')
                            ->label('')
                            ->schema([
                                ImageEntry::make('image')
                                    ->label('Ảnh')
                                    ->height(160)
                                    ->square(),
                            ])
                            ->columns(4)
                            ->contained(false),
                    ])
                    ->collapsible(),

                Section::make('Phản hồi của Admin')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->schema([
                        RepeatableEntry::make('replies')
                            ->label('')
                            ->schema([
                                TextEntry::make('admin.fullname')
                                    ->label('Người phản hồi')
                                    ->placeholder('Không xác định'),

                                TextEntry::make('created_at')
                                    ->label('Ngày phản hồi')
                                    ->dateTime('d/m/Y H:i'),

                                TextEntry::make('content')
                                    ->label('Nội dung')
                                    ->columnSpanFull()
                                    ->prose(),
                            ])
                            ->columns(2)
                            ->contained(false),
                    ])
                    ->collapsible(),

                Section::make('Lịch sử kiểm duyệt')
                    ->icon('heroicon-o-clock')
                    ->schema([
                        RepeatableEntry::make('histories')
                            ->label('')
                            ->schema([
                                TextEntry::make('action')
                                    ->label('Thao tác')
                                    ->badge()
                                    ->formatStateUsing(fn ($state) => match ($state) {
                                        'approved' => 'Duyệt đánh giá',
                                        'rejected' => 'Từ chối đánh giá',
                                        'flagged_suspicious' => 'Đánh dấu nghi ngờ',
                                        'resubmitted' => 'Gửi lại đánh giá',
                                        default => $state,
                                    }),

                                TextEntry::make('actor.fullname')
                                    ->label('Người thực hiện')
                                    ->placeholder('Không xác định'),

                                TextEntry::make('old_status')
                                    ->label('Trạng thái trước'),

                                TextEntry::make('new_status')
                                    ->label('Trạng thái sau'),

                                TextEntry::make('reason')
                                    ->label('Lý do / Ghi chú')
                                    ->placeholder('Không có')
                                    ->columnSpanFull(),

                                TextEntry::make('created_at')
                                    ->label('Thời gian')
                                    ->dateTime('d/m/Y H:i'),
                            ])
                            ->columns(3)
                            ->contained(false),
                    ])
                    ->collapsible(),
            ]);
    }
}