<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // NULL để phân biệt đơn cũ chưa có dữ liệu subtotal.
            $table->decimal('subtotal', 15, 2)->nullable();

            $table->unsignedBigInteger('voucher_id')->nullable();

            // Snapshot mã voucher tại thời điểm đặt hàng.
            $table->string('voucher_code', 50)->nullable();

            $table->decimal('voucher_discount', 15, 2)->default(0);

            $table->index('voucher_id');

            $table->foreign('voucher_id')
                ->references('voucher_id')
                ->on('vouchers')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['voucher_id']);
            $table->dropIndex(['voucher_id']);

            $table->dropColumn([
                'subtotal',
                'voucher_id',
                'voucher_code',
                'voucher_discount',
            ]);
        });
    }
};
