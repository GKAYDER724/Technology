<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voucher_usages', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->bigIncrements('voucher_usage_id');

            $table->unsignedBigInteger('voucher_id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('user_id');

            $table->decimal('discount_amount', 15, 2);

            // reserved: đang giữ lượt chờ thanh toán
            // used: đã sử dụng
            // restored: đã hoàn lượt
            // expired: lượt giữ đã hết hạn
            $table->string('status', 20);

            $table->dateTime('reserved_until')->nullable();
            $table->dateTime('used_at')->nullable();
            $table->dateTime('restored_at')->nullable();

            $table->timestamps();

            // Mỗi đơn hàng chỉ có một lượt sử dụng voucher.
            $table->unique('order_id');

            $table->index(['voucher_id', 'status']);
            $table->index(['user_id', 'voucher_id', 'status']);
            $table->index(['status', 'reserved_until']);

            $table->foreign('voucher_id')
                ->references('voucher_id')
                ->on('vouchers')
                ->restrictOnDelete();

            $table->foreign('order_id')
                ->references('order_id')
                ->on('orders')
                ->restrictOnDelete();

            $table->foreign('user_id')
                ->references('user_id')
                ->on('users')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_usages');
    }
};
