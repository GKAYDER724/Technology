<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Services\DashboardDateRange;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Facades\Auth;

class RevenueChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 2;

    protected ?string $heading = 'Biểu đồ doanh thu';

    protected ?string $description = 'Doanh thu từ các đơn hàng đã hoàn thành';

    protected function getData(): array
    {
        $range = DashboardDateRange::make($this->pageFilters);

        $revenues = Order::query()
            ->where('status', 'completed')
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [
                $range['start'],
                $range['end'],
            ])
            ->selectRaw('DATE(DATE_ADD(completed_at, INTERVAL 7 HOUR)) as period')
->selectRaw('SUM(total_amount) as revenue')
->groupByRaw('DATE(DATE_ADD(completed_at, INTERVAL 7 HOUR))')
            ->pluck('revenue', 'period');

        $labels = [];
        $data = [];

        // Chuyển mốc UTC về ngày Việt Nam để tạo nhãn biểu đồ.
        $current = $range['start']
            ->copy()
            ->setTimezone('Asia/Ho_Chi_Minh')
            ->startOfDay();

        $last = $range['end']
            ->copy()
            ->setTimezone('Asia/Ho_Chi_Minh')
            ->startOfDay();

        while ($current->lte($last)) {
            $key = $current->format('Y-m-d');

            $labels[] = $current->format('d/m');
            $data[] = (float) ($revenues[$key] ?? 0);

            $current->addDay();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Doanh thu (VNĐ)',
                    'data' => $data,
                    'borderColor' => '#16A34A',
                    'backgroundColor' => 'rgba(22, 163, 74, 0.12)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    public static function canView(): bool
    {
        return Auth::check()
            && (int) Auth::user()->role_id === 1;
    }
}
