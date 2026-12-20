<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Services\DashboardDateRange;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Facades\Auth;

class DashboardStats extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $user = Auth::user();

        if (! $user) {
            return [];
        }

        $range = DashboardDateRange::make($this->pageFilters);

        if ((int) $user->role_id === 1) {
            $completedOrders = Order::query()
                ->where('status', 'completed')
                ->whereBetween('completed_at', [
                    $range['start'],
                    $range['end'],
                ]);

            $completedCount = (clone $completedOrders)->count();

            $revenue = (clone $completedOrders)
                ->sum('total_amount');

            $averageOrderValue = $completedCount > 0
                ? $revenue / $completedCount
                : 0;

            $pendingCount = Order::query()
                ->where('status', 'pending')
                ->whereBetween('created_at', [
                    $range['start'],
                    $range['end'],
                ])
                ->count();

            return [
                Stat::make(
                    'Tổng doanh thu',
                    $this->formatMoney($revenue)
                )
                    ->description('Đơn hoàn thành trong khoảng thời gian đã chọn')
                    ->descriptionIcon('heroicon-m-banknotes')
                    ->color('success'),

                Stat::make(
                    'Đơn hoàn thành',
                    number_format($completedCount)
                )
                    ->description('Theo thời điểm hoàn thành')
                    ->descriptionIcon('heroicon-m-check-circle')
                    ->color('success'),

                Stat::make(
                    'Giá trị đơn trung bình',
                    $this->formatMoney($averageOrderValue)
                )
                    ->description('Doanh thu / số đơn hoàn thành')
                    ->descriptionIcon('heroicon-m-chart-bar')
                    ->color('info'),

                Stat::make(
                    'Đơn chờ xử lý',
                    number_format($pendingCount)
                )
                    ->description('Đơn được tạo trong khoảng thời gian đã chọn')
                    ->descriptionIcon('heroicon-m-clock')
                    ->color('warning'),
            ];
        }

        $staffOrders = Order::query()
            ->whereBetween('created_at', [
                $range['start'],
                $range['end'],
            ])
            ->where(function (Builder $query) use ($user) {
                $query
                    ->where('assigned_to', $user->user_id)
                    ->orWhere(function (Builder $subQuery) {
                        $subQuery
                            ->where('status', 'pending')
                            ->whereNull('assigned_to');
                    });
            });

        return [
            Stat::make(
                'Đơn có thể tiếp nhận',
                (clone $staffOrders)
                    ->where('status', 'pending')
                    ->count()
            )
                ->description('Đơn chờ chưa phân công')
                ->descriptionIcon('heroicon-m-inbox')
                ->color('warning'),

            Stat::make(
                'Đơn đang xử lý',
                (clone $staffOrders)
                    ->where('status', 'processing')
                    ->count()
            )
                ->description('Đơn được phân công cho bạn')
                ->descriptionIcon('heroicon-m-arrow-path')
                ->color('info'),

            Stat::make(
                'Đơn đang giao',
                (clone $staffOrders)
                    ->where('status', 'shipping')
                    ->count()
            )
                ->description('Đơn được phân công cho bạn')
                ->descriptionIcon('heroicon-m-truck')
                ->color('success'),
        ];
    }

    private function formatMoney(float|int|string $amount): string
    {
        return number_format((float) $amount, 0, ',', '.') . ' ₫';
    }
}
