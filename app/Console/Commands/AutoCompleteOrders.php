<?php

namespace App\Console\Commands;

use App\Services\OrderStatusService;
use Illuminate\Console\Command;

class AutoCompleteOrders extends Command
{
    protected $signature = 'orders:auto-complete {--days= : Ghi đè số ngày chờ khách xác nhận}';

    protected $description = 'Tự hoàn tất các đơn đã giao quá hạn mà khách chưa bấm "Đã nhận hàng".';

    public function handle(OrderStatusService $service): int
    {
        $days = $this->option('days') !== null
            ? (int) $this->option('days')
            : (int) config('orders.auto_complete_days', 7);

        if ($days <= 0) {
            $this->info('Tự động hoàn tất đang tắt (auto_complete_days = 0).');

            return self::SUCCESS;
        }

        $count = $service->autoCompleteStale($days);

        $this->info("Đã tự động hoàn tất {$count} đơn hàng (quá {$days} ngày chưa phản hồi).");

        return self::SUCCESS;
    }
}
