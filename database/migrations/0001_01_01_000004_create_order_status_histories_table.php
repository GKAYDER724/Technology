<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id('history_id');

            $table->unsignedBigInteger('order_id');
            $table->string('old_status', 30)->nullable();
            $table->string('new_status', 30);

            $table->unsignedBigInteger('changed_by')->nullable();

            $table->text('note')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->foreign('order_id')
                ->references('order_id')
                ->on('orders')
                ->cascadeOnDelete();

            $table->foreign('changed_by')
                ->references('user_id')
                ->on('users')
                ->nullOnDelete();

            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
    }
};