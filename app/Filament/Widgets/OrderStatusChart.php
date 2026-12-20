<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Services\DashboardDateRange;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class OrderStatusChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 3;

    protected ?string $heading = 'Tình trạng đơn hàng';

    protected ?string $description = 'Đơn hàng được tạo trong khoảng thời gian đã chọn';

    protected function getData(): array
    {
        $user = Auth::user();

        if (! $user) {
            return [
                'datasets' => [],
                'labels' => [],
            ];
        }

        $range = DashboardDateRange::make($this->pageFilters);

        $query = Order::query()
            ->whereBetween('created_at', [
                $range['start'],
                $range['end'],
            ]);

        if ((int) $user->role_id === 2) {
            $query->where(function (Builder $builder) use ($user) {
                $builder
                    ->where('assigned_to', $user->user_id)
                    ->orWhere(function (Builder $subQuery) {
                        $subQuery
                            ->where('status', 'pending')
                            ->whereNull('assigned_to');
                    });
            });
        }

        $counts = $query
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statuses = [
            'pending' => [
                'label' => 'Chờ xử lý',
                'color' => '#F59E0B',
            ],
            'confirmed' => [
                'label' => 'Đã xác nhận',
                'color' => '#0EA5E9',
            ],
            'processing' => [
                'label' => 'Đang xử lý',
                'color' => '#6366F1',
            ],
            'shipping' => [
                'label' => 'Đang giao',
                'color' => '#8B5CF6',
            ],
            'completed' => [
                'label' => 'Hoàn thành',
                'color' => '#16A34A',
            ],
            'delivered' => [
                'label' => 'Đã giao (trạng thái cũ)',
                'color' => '#64748B',
            ],
            'cancelled' => [
                'label' => 'Đã hủy',
                'color' => '#EF4444',
            ],
        ];

        $labels = [];
        $data = [];
        $colors = [];

        foreach ($statuses as $status => $config) {
            $total = (int) ($counts[$status] ?? 0);

            if ($total === 0) {
                continue;
            }

            $labels[] = $config['label'];
            $data[] = $total;
            $colors[] = $config['color'];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Số lượng đơn hàng',
                    'data' => $data,
                    'backgroundColor' => $colors,
                    'borderWidth' => 0,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    public static function canView(): bool
    {
        return Auth::check()
            && in_array((int) Auth::user()->role_id, [1, 2], true);
    }
}
