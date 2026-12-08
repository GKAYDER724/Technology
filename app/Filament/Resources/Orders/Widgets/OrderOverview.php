<?php

namespace App\Filament\Resources\Orders\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OrderOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $query = OrderResource::getEloquentQuery();

        return [
            Stat::make(
                'Tổng đơn hàng',
                (clone $query)->count()
            )
                ->description('Tất cả đơn hàng được phép xem')
                ->icon('heroicon-o-shopping-bag')
                ->color('primary'),

            Stat::make(
                'Chờ xử lý',
                (clone $query)->where('status', 'pending')->count()
            )
                ->description('Đơn hàng đang chờ tiếp nhận')
                ->icon('heroicon-o-clock')
                ->color('warning'),

            Stat::make(
                'Đang xử lý',
                (clone $query)->where('status', 'processing')->count()
            )
                ->description('Đơn hàng đang được chuẩn bị')
                ->icon('heroicon-o-arrow-path')
                ->color('info'),

            Stat::make(
                'Đã giao',
                (clone $query)->where('status', 'delivered')->count()
            )
                ->description('Đơn hàng đã hoàn tất giao hàng')
                ->icon('heroicon-o-check-circle')
                ->color('success'),

            Stat::make(
                'Đã hủy',
                (clone $query)->where('status', 'cancelled')->count()
            )
                ->description('Đơn hàng đã bị hủy')
                ->icon('heroicon-o-x-circle')
                ->color('danger'),
        ];
    }
}
