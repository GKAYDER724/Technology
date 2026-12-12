<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_transactions', function (Blueprint $table) {
            $table->id('transaction_id');

            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();

            // stock_in, stock_out, adjustment, sale
            $table->string('transaction_type', 30);

            // Số lượng thay đổi có dấu:
            // Nhập kho: số dương
            // Xuất kho / bán hàng: số âm
            // Điều chỉnh: có thể dương hoặc âm
            $table->integer('quantity');

            $table->unsignedInteger('stock_before');
            $table->unsignedInteger('stock_after');

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();

            $table->text('note')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->foreign('product_id')
                ->references('product_id')
                ->on('products')
                ->restrictOnDelete();

            $table->foreign('variant_id')
                ->references('variant_id')
                ->on('product_variants')
                ->restrictOnDelete();

            $table->foreign('created_by')
                ->references('user_id')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('order_id')
                ->references('order_id')
                ->on('orders')
                ->nullOnDelete();

            $table->index(['product_id', 'created_at']);
            $table->index(['variant_id', 'created_at']);
            $table->index(['transaction_type', 'created_at']);
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transactions');
    }
};
