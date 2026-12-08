<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_assignment_histories', function (Blueprint $table) {
            $table->id('assignment_history_id');

            $table->unsignedBigInteger('order_id');

            $table->unsignedBigInteger('old_assigned_to')->nullable();
            $table->unsignedBigInteger('new_assigned_to')->nullable();

            $table->unsignedBigInteger('assigned_by')->nullable();

            $table->text('note')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->foreign('order_id')
                ->references('order_id')
                ->on('orders')
                ->cascadeOnDelete();

            $table->foreign('old_assigned_to')
                ->references('user_id')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('new_assigned_to')
                ->references('user_id')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('assigned_by')
                ->references('user_id')
                ->on('users')
                ->nullOnDelete();

            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_assignment_histories');
    }
};