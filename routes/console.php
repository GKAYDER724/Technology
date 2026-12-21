<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Kiểm tra sản phẩm hết hạn khôi phục mỗi phút.
// Command hiện tại vẫn chỉ chạy DRY-RUN, không xóa dữ liệu.
Schedule::command('app:purge-expired-products')
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer();
