<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_moderation_keywords', function (Blueprint $table) {
            $table->bigIncrements('keyword_id');

            // Nội dung từ khóa
            $table->string('keyword', 191);
            $table->string('normalized_keyword', 191);

            // blocked: chặn, suspicious: cần Admin kiểm tra
            $table->string('type', 20);

            // Bật / tắt từ khóa
            $table->boolean('is_active')->default(true);

            // Admin tạo từ khóa
            $table->unsignedBigInteger('created_by')->nullable();

            $table->timestamps();

            // Tránh tạo trùng một từ khóa trong cùng loại
            $table->unique(
                ['normalized_keyword', 'type'],
                'review_keywords_normalized_type_unique'
            );

            $table->index(['type', 'is_active']);

            $table->foreign('created_by')
                ->references('user_id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_moderation_keywords');
    }
};
