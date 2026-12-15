<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

dump([
    'database' => DB::select('SELECT DATABASE() AS db'),
    'order_14' => DB::table('orders')
        ->where('order_id', 14)
        ->first(),
    'cancellations_for_order_14' => DB::table('order_cancellations')
        ->where('order_id', 14)
        ->get(),
    'all_cancellations' => DB::table('order_cancellations')
        ->orderBy('cancellation_id')
        ->get(),
    'order_cancellations_model' => [
        'table' => (new App\Models\OrderCancellation())->getTable(),
        'primary_key' => (new App\Models\OrderCancellation())->getKeyName(),
        'fillable' => (new App\Models\OrderCancellation())->getFillable(),
    ],
    'table_status' => DB::select(
        "SHOW TABLE STATUS WHERE Name IN ('orders', 'order_cancellations')"
    ),
]);
