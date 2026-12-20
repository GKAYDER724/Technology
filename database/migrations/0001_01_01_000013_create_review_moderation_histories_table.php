
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bảng có thể đã được tạo trước đó nhưng migration thất bại
        // khi thêm khóa ngoại. Không tạo lại nếu bảng đã tồn tại.
        if (Schema::hasTable('review_moderation_histories')) {
            return;
        }

        Schema::create('review_moderation_histories', function (Blueprint $table) {
            $table->bigIncrements('history_id');

            // Đánh giá liên quan
            // Không tạo foreign key vì reviews đang sử dụng MyISAM.
            $table->unsignedBigInteger('review_id');

            $table->string('action', 30);

            $table->string('old_status', 20)->nullable();
            $table->string('new_status', 20)->nullable();

            $table->string('title_snapshot', 100)->nullable();
            $table->text('comment_snapshot')->nullable();
            $table->unsignedTinyInteger('rating_snapshot')->nullable();

            $table->json('images_snapshot')->nullable();

            $table->text('reason')->nullable();

            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_type', 20)->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['review_id', 'created_at'],
                'review_histories_review_created_index'
            );

            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_moderation_histories');
    }
};
