<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class ProductPurgeService
{
    /**
     * Xác minh sản phẩm có đủ điều kiện xóa vĩnh viễn.
     * Không thay đổi dữ liệu.
     */
    public function inspect(Product $product): array
    {
        try {
            if (! $product->trashed() || ! $product->deleted_at) {
                return [
                    'safe' => false,
                    'reason' => 'Sản phẩm chưa bị xóa mềm.',
                ];
            }

            if ($product->deleted_at->gt(now()->subMinutes(5))) {
                return [
                    'safe' => false,
                    'reason' => 'Chưa hết thời hạn khôi phục 5 phút.',
                ];
            }

            $requiredColumns = [
                'products' => ['product_id', 'deleted_at'],
                'product_variants' => ['variant_id', 'product_id'],
                'product_images' => ['image_id', 'product_id'],
                'order_items' => [
                    'order_item_id', 'product_id', 'variant_id',
                ],
                'cart_items' => [
                    'cart_item_id', 'product_id', 'variant_id',
                ],
                'reviews' => [
                    'review_id', 'product_id', 'order_item_id',
                ],
                'stock_transactions' => [
                    'transaction_id', 'product_id', 'variant_id',
                ],
                'warranty_cards' => [
                    'warranty_card_id', 'product_id',
                    'warranty_request_id',
                ],
                'warranty_requests' => [
                    'warranty_request_id', 'order_item_id',
                ],
                'warranty_history' => [
                    'history_id', 'warranty_request_id',
                ],
            ];

            foreach ($requiredColumns as $table => $columns) {
                if (! Schema::hasTable($table)) {
                    throw new RuntimeException(
                        "Không tìm thấy bảng {$table}."
                    );
                }

                if (! Schema::hasColumns($table, $columns)) {
                    throw new RuntimeException(
                        "Bảng {$table} thiếu cột cần thiết."
                    );
                }
            }

            $productId = $product->product_id;

            $variantIds = DB::table('product_variants')
                ->select('variant_id')
                ->where('product_id', $productId);

            $orderItemIds = DB::table('order_items')
                ->select('order_item_id')
                ->where('product_id', $productId);

            $warrantyRequestIds = DB::table('warranty_requests')
                ->select('warranty_request_id')
                ->whereIn('order_item_id', $orderItemIds);

            $checks = [
                'order_items' => fn () => DB::table('order_items')
                    ->where('product_id', $productId)
                    ->orWhereIn('variant_id', $variantIds)
                    ->exists(),

                'cart_items' => fn () => DB::table('cart_items')
                    ->where('product_id', $productId)
                    ->orWhereIn('variant_id', $variantIds)
                    ->exists(),

                'reviews' => fn () => DB::table('reviews')
                    ->where('product_id', $productId)
                    ->orWhereIn('order_item_id', $orderItemIds)
                    ->exists(),

                'stock_transactions' => fn () => DB::table('stock_transactions')
                    ->where('product_id', $productId)
                    ->orWhereIn('variant_id', $variantIds)
                    ->exists(),

                'warranty_cards' => fn () => DB::table('warranty_cards')
                    ->where('product_id', $productId)
                    ->orWhereIn('warranty_request_id', $warrantyRequestIds)
                    ->exists(),

                'warranty_requests' => fn () => DB::table('warranty_requests')
                    ->whereIn('order_item_id', $orderItemIds)
                    ->exists(),

                'warranty_history' => fn () => DB::table('warranty_history')
                    ->whereIn('warranty_request_id', $warrantyRequestIds)
                    ->exists(),
            ];

            foreach ($checks as $table => $check) {
                if ($check()) {
                    return [
                        'safe' => false,
                        'reason' => "Có dữ liệu tham chiếu tại {$table}.",
                    ];
                }
            }

            return [
                'safe' => true,
                'reason' => 'Không phát hiện dữ liệu nghiệp vụ tham chiếu.',
            ];

        } catch (Throwable $e) {
            report($e);

            return [
                'safe' => false,
                'reason' => 'Không thể xác minh an toàn: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Xóa vĩnh viễn sau khi kiểm tra lại trong transaction.
     */
    public function purge(int $productId): array
    {
        try {
            return DB::transaction(function () use ($productId) {
                $product = Product::withTrashed()
                    ->whereKey($productId)
                    ->lockForUpdate()
                    ->first();

                if (! $product) {
                    return [
                        'purged' => false,
                        'reason' => 'Không tìm thấy sản phẩm.',
                    ];
                }

                $inspection = $this->inspect($product);

                if (! $inspection['safe']) {
                    return [
                        'purged' => false,
                        'reason' => $inspection['reason'],
                    ];
                }

                // Chỉ xóa bản ghi ảnh trong database.
                // Không xóa file trên Cloudinary.
                DB::table('product_images')
                    ->where('product_id', $productId)
                    ->delete();

                // Chỉ xóa biến thể sau khi đã xác minh
                // không có dữ liệu nghiệp vụ tham chiếu.
                DB::table('product_variants')
                    ->where('product_id', $productId)
                    ->delete();

                // Xóa vật lý sản phẩm, không kích hoạt
                // các sự kiện xóa của Eloquent.
                $deleted = DB::table('products')
                    ->where('product_id', $productId)
                    ->whereNotNull('deleted_at')
                    ->delete();

                if ($deleted !== 1) {
                    throw new RuntimeException(
                        'Không thể xác nhận xóa sản phẩm.'
                    );
                }

                return [
                    'purged' => true,
                    'reason' => 'Đã xóa vĩnh viễn.',
                ];
            });
        } catch (Throwable $e) {
            report($e);

            return [
                'purged' => false,
                'reason' => 'Lỗi khi xóa. Transaction đã được rollback.',
            ];
        }
    }
}
