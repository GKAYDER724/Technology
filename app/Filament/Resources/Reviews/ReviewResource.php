<?php

namespace App\Filament\Resources\Reviews;

use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Filament\Resources\Reviews\Pages\ViewReview;
use App\Filament\Resources\Reviews\Schemas\ReviewInfolist;
use App\Filament\Resources\Reviews\Tables\ReviewsTable;
use App\Models\Review;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedStar;

    protected static string|UnitEnum|null $navigationGroup =
        'Quản lý bán hàng';

    protected static ?string $navigationLabel = 'Quản lý đánh giá';

    protected static ?string $modelLabel = 'đánh giá';

    protected static ?string $pluralModelLabel = 'đánh giá';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 4;

    /**
     * Chỉ tải các quan hệ cần thiết cho danh sách và chi tiết.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'user',
                'product',
                'images',
                'replies.admin',
            ]);
    }

    /**
     * Admin và Staff được xem danh sách đánh giá.
     */
    public static function canViewAny(): bool
    {
        return in_array(
            (int) auth()->user()?->role_id,
            [1, 2],
            true
        );
    }

    /**
     * Admin và Staff được xem chi tiết đánh giá.
     */
    public static function canView(Model $record): bool
    {
        return in_array(
            (int) auth()->user()?->role_id,
            [1, 2],
            true
        );
    }

    /**
     * Đánh giá chỉ được tạo từ phía khách hàng.
     */
    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * Không cho sửa trực tiếp nội dung đánh giá.
     */
    public static function canEdit(Model $record): bool
    {
        return false;
    }

    /**
     * Không cho xóa đánh giá.
     */
    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function infolist(Schema $schema): Schema
    {
        return ReviewInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ReviewsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReviews::route('/'),
            'view' => ViewReview::route('/{record}'),
        ];
    }
}
