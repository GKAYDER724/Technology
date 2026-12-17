<?php

namespace App\Filament\Resources\Vouchers;

use App\Filament\Resources\Vouchers\Pages\CreateVoucher;
use App\Filament\Resources\Vouchers\Pages\EditVoucher;
use App\Filament\Resources\Vouchers\Pages\ListVouchers;
use App\Filament\Resources\Vouchers\Pages\ViewVoucher;
use App\Filament\Resources\Vouchers\Schemas\VoucherForm;
use App\Filament\Resources\Vouchers\Schemas\VoucherInfolist;
use App\Filament\Resources\Vouchers\Tables\VouchersTable;
use App\Models\Voucher;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VoucherResource extends Resource
{
    protected static ?string $model = Voucher::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedTicket;

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?string $navigationLabel = 'Quản lý voucher';

    protected static ?string $modelLabel = 'voucher';

    protected static ?string $pluralModelLabel = 'voucher';

    protected static string|\UnitEnum|null $navigationGroup =
        'Quản lý bán hàng';

    protected static ?int $navigationSort = 4;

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
        return (int) auth()->user()?->role_id === 1;
    }

    public static function canEdit(Model $record): bool
    {
        return (int) auth()->user()?->role_id === 1;
    }

    public static function canDelete(Model $record): bool
    {
        return (int) auth()->user()?->role_id === 1
            && ! $record->usages()->exists();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount('usages');
    }

    public static function form(Schema $schema): Schema
    {
        return VoucherForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return VoucherInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VouchersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVouchers::route('/'),
            'create' => CreateVoucher::route('/create'),
            'view' => ViewVoucher::route('/{record}'),
            'edit' => EditVoucher::route('/{record}/edit'),
        ];
    }
}
