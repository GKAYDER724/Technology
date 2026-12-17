<?php

namespace App\Filament\Resources\VoucherUsages;

use App\Filament\Resources\VoucherUsages\Pages\ListVoucherUsages;
use App\Filament\Resources\VoucherUsages\Tables\VoucherUsagesTable;
use App\Models\VoucherUsage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VoucherUsageResource extends Resource
{
    protected static ?string $model = VoucherUsage::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $recordTitleAttribute = 'voucher_usage_id';

    protected static ?string $navigationLabel = 'Lịch sử sử dụng voucher';

    protected static ?string $modelLabel = 'lượt sử dụng voucher';

    protected static ?string $pluralModelLabel = 'lịch sử sử dụng voucher';

    protected static string|\UnitEnum|null $navigationGroup =
        'Quản lý bán hàng';

    protected static ?int $navigationSort = 5;

    public static function canViewAny(): bool
    {
        return (int) auth()->user()?->role_id === 1;
    }

    public static function canView(Model $record): bool
    {
        return (int) auth()->user()?->role_id === 1;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'voucher',
                'order',
                'user',
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return VoucherUsagesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVoucherUsages::route('/'),
        ];
    }
}
