<?php

namespace App\Filament\Resources\StockTransactions;

use App\Filament\Resources\StockTransactions\Pages\ListStockTransactions;
use App\Filament\Resources\StockTransactions\Tables\StockTransactionsTable;
use App\Models\StockTransaction;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class StockTransactionResource extends Resource
{
    protected static ?string $model = StockTransaction::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Lịch sử giao dịch kho';

    protected static ?string $modelLabel = 'giao dịch kho';

    protected static ?string $pluralModelLabel = 'lịch sử giao dịch kho';

    protected static UnitEnum|string|null $navigationGroup = 'Quản lý kho';

    protected static ?int $navigationSort = 2;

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
        return StockTransactionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockTransactions::route('/'),
        ];
    }
}
