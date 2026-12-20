
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('reviews', 'rating') ||
            !Schema::hasColumn('reviews', 'title')) {

            Schema::table('reviews', function (Blueprint $table) {
                if (!Schema::hasColumn('reviews', 'rating')) {
                    $table->unsignedTinyInteger('rating')
                        ->nullable()
                        ->after('product_id');
                }

                if (!Schema::hasColumn('reviews', 'title')) {
                    $table->string('title', 100)
                        ->nullable()
                        ->after('rating');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     * Không tự động xóa cột để bảo vệ dữ liệu.
     */
    public function down(): void
    {
        // Giữ nguyên dữ liệu và cấu trúc bảng.
    }
};
