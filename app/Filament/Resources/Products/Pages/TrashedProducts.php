<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Tables\TrashedProductsTable;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TrashedProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    public static function getNavigationLabel(): string
    {
        return 'Thùng rác';
    }

    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        return (int) auth()->user()?->role_id === 1;
    }

    protected function authorizeAccess(): void
    {
        abort_unless(
            (int) auth()->user()?->role_id === 1,
            403
        );
    }

    public function getTitle(): string
    {
        return 'Thùng rác sản phẩm';
    }

    protected function makeTable(): Table
    {
        $table = $this->makeBaseTable()
            ->query(fn (): Builder => $this->getTableQuery())
            ->modifyQueryUsing($this->modifyQueryWithActiveTab(...))
            ->recordAction(function (Model $record, Table $table): ?string {
                return null;
            });

        return TrashedProductsTable::configure($table);
    }

    protected function getTableQuery(): Builder
    {
        return ProductResource::getEloquentQuery();
    }
}