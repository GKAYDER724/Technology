<?php

namespace App\Filament\Resources\Orders;

use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Orders\Schemas\OrderInfolist;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Models\Order;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedShoppingBag;

    protected static ?string $navigationLabel = 'Đơn hàng';

    protected static ?string $modelLabel = 'đơn hàng';

    protected static ?string $pluralModelLabel = 'Đơn hàng';

    protected static string|\UnitEnum|null $navigationGroup =
        'Quản lý bán hàng';

    protected static ?int $navigationSort = 3;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        $query->with('cancellation');
        
        $user = auth()->user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        // Admin được xem tất cả đơn hàng.
        if ((int) $user->role_id === 1) {
            return $query;
        }

        // Staff xem:
        // - Đơn pending chưa có người phụ trách.
        // - Đơn đã được phân công cho chính mình.
        if ((int) $user->role_id === 2) {
            return $query->where(function (Builder $query) use ($user) {
                $query
                    ->where(function (Builder $subQuery) {
                        $subQuery
                            ->whereNull('assigned_to')
                            ->where('status', 'pending');
                    })
                    ->orWhere(
                        'assigned_to',
                        $user->user_id
                    );
            });
        }

        return $query->whereRaw('1 = 0');
    }

    public static function canViewAny(): bool
    {
        return in_array(
            (int) auth()->user()?->role_id,
            [1, 2],
            true
        );
    }

    public static function canView(Model $record): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if ((int) $user->role_id === 1) {
            return true;
        }

        // Staff chỉ xem chi tiết đơn đã được giao cho mình.
        return (int) $user->role_id === 2
            && (int) $record->assigned_to === (int) $user->user_id;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return OrdersTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return OrderInfolist::configure($schema);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
