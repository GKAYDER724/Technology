<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('shipping_carrier', 100)->nullable();
            $table->string('tracking_code', 100)->nullable();
            $table->date('estimated_delivery_date')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            // Phục vụ lệnh tự động hoàn tất đơn.
            $table->index(['status', 'shipped_at'], 'orders_status_shipped_at_index');
        });

        // Điền ngược thời điểm giao/hoàn thành cho các đơn cũ từ lịch sử trạng thái.
        DB::table('orders')->update([
            'shipped_at' => DB::raw(
                "(SELECT MIN(h.created_at) FROM order_status_histories h
                  WHERE h.order_id = orders.order_id AND h.new_status = 'shipping')"
            ),
            'completed_at' => DB::raw(
                "(SELECT MIN(h.created_at) FROM order_status_histories h
                  WHERE h.order_id = orders.order_id
                    AND h.new_status IN ('completed', 'delivered'))"
            ),
        ]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_status_shipped_at_index');
            $table->dropColumn([
                'shipping_carrier',
                'tracking_code',
                'estimated_delivery_date',
                'shipped_at',
                'completed_at',
            ]);
        });
    }
};
