<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'category_id' => 8,
                'name' => 'iPhone 18 Pro - Sản phẩm mẫu',
                'description' => 'Sản phẩm mẫu kiểm thử quản lý sản phẩm và biến thể.',
                'base_price' => 32990000,
                'sale_price' => null,
                'stock' => 0,
                'status' => 'active',
                'images' => [
                    'iphone-18-pro-02-1.webp',
                    'iphone-18-pro-11.webp',
                ],
                'variants' => [
                    [
                        'variant_name' => '256GB - Màu đen',
                        'sku' => 'TEST-IP18P-256-BLK',
                        'price' => 32990000,
                        'sale_price' => null,
                        'stock' => 5,
                        'status' => 'active',
                        'image' => 'iphone-18-pro-02-1.webp',
                    ],
                    [
                        'variant_name' => '512GB - Màu tự nhiên',
                        'sku' => 'TEST-IP18P-512-NAT',
                        'price' => 35990000,
                        'sale_price' => null,
                        'stock' => 3,
                        'status' => 'active',
                        'image' => 'iphone-18-pro-11.webp',
                    ],
                ],
            ],
            [
                'category_id' => 9,
                'name' => 'Samsung Galaxy - Sản phẩm mẫu',
                'description' => 'Sản phẩm mẫu kiểm thử biến thể điện thoại Android.',
                'base_price' => 18990000,
                'sale_price' => null,
                'stock' => 0,
                'status' => 'active',
                'images' => [
                    'go8rapBIXYeRq9iYuXtFE3WEKphP2dBgXjw3KNZ0.jpg',
                    'shopping.webp',
                ],
                'variants' => [
                    [
                        'variant_name' => '256GB',
                        'sku' => 'TEST-SAM-256',
                        'price' => 18990000,
                        'sale_price' => null,
                        'stock' => 4,
                        'status' => 'active',
                        'image' => 'go8rapBIXYeRq9iYuXtFE3WEKphP2dBgXjw3KNZ0.jpg',
                    ],
                    [
                        'variant_name' => '512GB',
                        'sku' => 'TEST-SAM-512',
                        'price' => 20990000,
                        'sale_price' => null,
                        'stock' => 2,
                        'status' => 'active',
                        'image' => 'shopping.webp',
                    ],
                ],
            ],
            [
                'category_id' => 10,
                'name' => 'Củ sạc mẫu kiểm thử',
                'description' => 'Sản phẩm không có biến thể, dùng kiểm tra giá và tồn kho.',
                'base_price' => 350000,
                'sale_price' => 299000,
                'stock' => 20,
                'status' => 'active',
                'images' => [
                    's-l960-510x603.webp',
                ],
                'variants' => [],
            ],
            [
                'category_id' => 3,
                'name' => 'Phụ kiện mẫu kiểm thử hình ảnh',
                'description' => 'Sản phẩm mẫu kiểm tra hiển thị ảnh.',
                'base_price' => 150000,
                'sale_price' => null,
                'stock' => 10,
                'status' => 'active',
                'images' => [
                    'nike-m-air-max-moto-2k-shoes.jpg',
                ],
                'variants' => [],
            ],
        ];

        DB::transaction(function () use ($products) {
            foreach ($products as $item) {
                // Kiểm tra SKU trước khi tạo sản phẩm.
                $skuConflict = false;

                foreach ($item['variants'] as $variant) {
                    $existingVariant = ProductVariant::query()
                        ->where('sku', $variant['sku'])
                        ->first();

                    if ($existingVariant) {
                        $sameProduct = Product::query()
                            ->where('product_id', $existingVariant->product_id)
                            ->where('name', $item['name'])
                            ->where('category_id', $item['category_id'])
                            ->exists();

                        if (!$sameProduct) {
                            $this->command->warn(
                                "SKU {$variant['sku']} đã thuộc sản phẩm khác. Bỏ qua sản phẩm {$item['name']}."
                            );

                            $skuConflict = true;
                            break;
                        }
                    }
                }

                if ($skuConflict) {
                    continue;
                }

                // Tìm sản phẩm hiện có.
                $product = Product::query()
                    ->where('name', $item['name'])
                    ->where('category_id', $item['category_id'])
                    ->first();

                $isNewProduct = !$product;

                // Chỉ tạo sản phẩm khi chưa tồn tại.
                if ($isNewProduct) {
                    $product = Product::create([
                        'category_id' => $item['category_id'],
                        'name' => $item['name'],
                        'description' => $item['description'],
                        'base_price' => $item['base_price'],
                        'sale_price' => $item['sale_price'],
                        'stock' => $item['stock'],
                        'status' => $item['status'],
                    ]);
                }

                // Bổ sung ảnh còn thiếu, không ghi đè ảnh hiện có.
                $hasPrimaryImage = $product->images()
                    ->where('is_primary', true)
                    ->exists();

                foreach ($item['images'] as $filename) {
                    $path = 'products/gallery/' . $filename;

                    if (!Storage::disk('public')->exists($path)) {
                        $this->command->warn(
                            "Không tìm thấy ảnh sản phẩm: {$path}"
                        );
                        continue;
                    }

                    $imageExists = $product->images()
                        ->where('image', $path)
                        ->exists();

                    if ($imageExists) {
                        continue;
                    }

                    ProductImage::create([
                        'product_id' => $product->product_id,
                        'image' => $path,
                        'is_primary' => !$hasPrimaryImage,
                    ]);

                    $hasPrimaryImage = true;
                }

                // Bổ sung biến thể còn thiếu theo SKU.
                foreach ($item['variants'] as $variant) {
                    $existingVariant = ProductVariant::query()
                        ->where('sku', $variant['sku'])
                        ->first();

                    if ($existingVariant) {
                        continue;
                    }

                    $imagePath = null;

                    if (!empty($variant['image'])) {
                        $candidatePath = 'products/gallery/' . $variant['image'];

                        if (Storage::disk('public')->exists($candidatePath)) {
                            $imagePath = $candidatePath;
                        } else {
                            $this->command->warn(
                                "Không tìm thấy ảnh biến thể: {$candidatePath}. "
                                . "Vẫn tạo biến thể không có ảnh."
                            );
                        }
                    }

                    ProductVariant::create([
                        'product_id' => $product->product_id,
                        'variant_name' => $variant['variant_name'],
                        'sku' => $variant['sku'],
                        'image' => $imagePath,
                        'price' => $variant['price'],
                        'sale_price' => $variant['sale_price'],
                        'stock' => $variant['stock'],
                        'status' => $variant['status'],
                    ]);
                }

                // Đồng bộ giá và tồn kho chỉ cho sản phẩm mới có biến thể.
                if ($isNewProduct && !empty($item['variants'])) {
                    $variants = $product->variants();

                    $variantCount = $variants->count();

                    if ($variantCount > 0) {
                        $product->update([
                            'base_price' => $variants->min('price'),
                            'sale_price' => null,
                            'stock' => $variants->sum('stock'),
                        ]);
                    }
                }
            }
        });

        $this->command->info(
            'Đã hoàn thành ProductSeeder an toàn!'
        );
    }
}
