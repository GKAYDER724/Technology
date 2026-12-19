<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('sku', 100)->nullable()->after('name');
            $table->json('attribute_config')->nullable()->after('description');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->json('attribute_values')->nullable()->after('variant_name');
        });

        // Tạo SKU cho sản phẩm cũ (dạng TEN-SAN-PHAM-ID để không bị trùng).
        DB::table('products')->whereNull('sku')->orderBy('product_id')->each(function ($p) {
            $base = Str::limit(Str::upper(Str::slug($p->name)), 80, '');
            DB::table('products')
                ->where('product_id', $p->product_id)
                ->update(['sku' => rtrim($base, '-') . '-' . $p->product_id]);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->unique('sku', 'uq_products_sku');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique('uq_products_sku');
            $table->dropColumn(['sku', 'attribute_config']);
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn('attribute_values');
        });
    }
};
