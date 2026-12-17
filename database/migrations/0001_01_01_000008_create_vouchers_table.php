<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->bigIncrements('voucher_id');

            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();

            // percentage: giảm theo phần trăm
            // fixed: giảm số tiền cố định
            $table->string('discount_type', 20);

            $table->decimal('discount_value', 15, 2);
            $table->decimal('max_discount', 15, 2)->nullable();

            $table->decimal('min_order_amount', 15, 2)->default(0);

            // NULL = không giới hạn
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->unsignedInteger('usage_per_user')->nullable();

            $table->dateTime('starts_at');
            $table->dateTime('expires_at');

            $table->string('status', 20)->default('active');

            $table->timestamps();

            $table->index(['status', 'starts_at', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
