<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class DashboardDateRange
{
    private const TIMEZONE = 'Asia/Ho_Chi_Minh';

    /**
     * Trả về khoảng thời gian UTC để truy vấn database.
     *
     * @return array{start: Carbon, end: Carbon}
     */
    public static function make(?array $filters): array
    {
        $now = Carbon::now(self::TIMEZONE);

        $period = $filters['period'] ?? '30days';

        if ($period === 'custom') {
            if (
                blank($filters['start'] ?? null) ||
                blank($filters['end'] ?? null)
            ) {
                $period = '30days';
            } else {
                $start = Carbon::parse(
                    $filters['start'],
                    self::TIMEZONE
                )->startOfMinute();

                $end = Carbon::parse(
                    $filters['end'],
                    self::TIMEZONE
                )->second(59);

                if ($start->gt($end)) {
                    $period = '30days';
                } else {
                    return [
                        'start' => $start->copy()->utc(),
                        'end' => $end->copy()->utc(),
                    ];
                }
            }
        }

        switch ($period) {
            case 'today':
                $start = $now->copy()->startOfDay();
                $end = $now->copy();
                break;

            case 'yesterday':
                $start = $now->copy()->subDay()->startOfDay();
                $end = $now->copy()->subDay()->endOfDay();
                break;

            case '7days':
                $start = $now->copy()->subDays(6)->startOfDay();
                $end = $now->copy();
                break;

            case 'this_month':
                $start = $now->copy()->startOfMonth();
                $end = $now->copy();
                break;

            case 'last_month':
                $start = $now->copy()->subMonthNoOverflow()->startOfMonth();
                $end = $now->copy()->subMonthNoOverflow()->endOfMonth();
                break;

            case 'this_year':
                $start = $now->copy()->startOfYear();
                $end = $now->copy();
                break;

            case '30days':
            default:
                $start = $now->copy()->subDays(29)->startOfDay();
                $end = $now->copy();
                break;
        }

        return [
            'start' => $start->copy()->utc(),
            'end' => $end->copy()->utc(),
        ];
    }
}
