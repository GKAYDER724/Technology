<?php

namespace App\Filament\Widgets;

use App\Models\OrderItem;
use App\Services\DashboardDateRange;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Auth;

class BestSellingProducts extends TableWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 4;

    protected static ?string $heading = 'Top sản phẩm bán chạy';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Auth::check()
            && (int) Auth::user()->role_id === 1;
    }

    public function table(Table $table): Table
    {
        $range = DashboardDateRange::make($this->pageFilters);

        return $table
            ->query(
                OrderItem::query()
                    ->join(
                        'orders',
                        'order_items.order_id',
                        '=',
                        'orders.order_id'
                    )
                    ->join(
                        'products',
                        'order_items.product_id',
                        '=',
                        'products.product_id'
                    )
                    ->where('orders.status', 'completed')
                    ->whereNotNull('orders.completed_at')
                    ->whereBetween('orders.completed_at', [
                        $range['start'],
                        $range['end'],
                    ])
                    ->selectRaw('
                        MIN(order_items.order_item_id) as order_item_id,
                        products.product_id as product_id,
                        products.name as product_name,
                        SUM(order_items.quantity) as total_sold,
                        SUM(
                            order_items.quantity * order_items.unit_price
                        ) as total_revenue
                    ')
                    ->groupBy(
                        'products.product_id',
                        'products.name'
                    )
                    ->orderByDesc('total_sold')
                    ->limit(10)
            )
            ->columns([
                TextColumn::make('product_name')
                    ->label('Tên sản phẩm')
                    ->searchable()
                    ->wrap()
                    ->weight('medium'),

                TextColumn::make('total_sold')
                    ->label('Số lượng bán')
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('total_revenue')
                    ->label('Doanh thu')
                    ->formatStateUsing(
                        fn ($state): string => number_format(
                            (float) $state,
                            0,
                            ',',
                            '.'
                        ) . ' ₫'
                    )
                    ->alignEnd()
                    ->weight('semibold'),
            ])
            ->defaultSort('total_sold', 'desc')
            ->paginated(false)
            ->striped()
            ->emptyStateHeading('Chưa có dữ liệu bán hàng')
            ->emptyStateDescription(
                'Sản phẩm sẽ xuất hiện khi có đơn hàng hoàn thành trong khoảng thời gian đã chọn.'
            );
    }
}
