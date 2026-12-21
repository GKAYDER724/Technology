<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\ProductPurgeService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:purge-expired-products')]
#[Description('Kiểm tra sản phẩm đã hết thời hạn khôi phục 5 phút')]
class PurgeExpiredProducts extends Command
{
    public function handle(ProductPurgeService $purgeService): int
    {
        $this->info('=== KIỂM TRA SẢN PHẨM HẾT HẠN KHÔI PHỤC ===');
        $this->warn('CHẾ ĐỘ DRY-RUN: KHÔNG XÓA DỮ LIỆU');

        $products = Product::onlyTrashed()
            ->where('deleted_at', '<=', now()->subMinutes(5))
            ->orderBy('product_id')
            ->get();

        if ($products->isEmpty()) {
            $this->info('Không có sản phẩm nào hết thời hạn khôi phục.');
            return self::SUCCESS;
        }

        $eligible = 0;
        $blocked = 0;

        foreach ($products as $product) {
            $inspection = $purgeService->inspect($product);

            if ($inspection['safe']) {
                $eligible++;

                $this->line(
                    "[ĐỦ ĐIỀU KIỆN] ID {$product->product_id} - {$product->name}"
                );
            } else {
                $blocked++;

                $this->warn(
                    "[GIỮ LẠI] ID {$product->product_id} - {$product->name}: {$inspection['reason']}"
                );
            }
        }

        $this->newLine();
        $this->info("Tổng sản phẩm hết hạn: {$products->count()}");
        $this->info("Đủ điều kiện theo kiểm tra: {$eligible}");
        $this->warn("Bị giữ lại: {$blocked}");

        $this->comment(
            'Dry-run hoàn tất. Không có dữ liệu nào bị xóa.'
        );

        return self::SUCCESS;
    }
}
