<?php

namespace App\Filament\Resources\Inventories;

use App\Filament\Resources\Inventories\Pages\ListInventories;
use App\Filament\Resources\Inventories\Tables\InventoriesTable;
use App\Models\Product;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Support\Icons\Heroicon;
use UnitEnum;
class InventoryResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $navigationLabel = 'Quản lý tồn kho';

    protected static ?string $modelLabel = 'tồn kho';

    protected static ?string $pluralModelLabel = 'quản lý tồn kho';

    protected static UnitEnum|string|null $navigationGroup = 'Quản lý kho';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        return in_array(
            (int) auth()->user()?->role_id,
            [1, 2],
            true
        );
    }

    public static function table(Table $table): Table
    {
        return InventoriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInventories::route('/'),
        ];
    }
}
