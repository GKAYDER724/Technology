<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockTransaction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    /**
     * Ghi nhận tồn kho ban đầu khi Admin tạo sản phẩm.
     *
     * Chỉ ghi lịch sử, không cộng thêm tồn kho.
     * Sản phẩm có biến thể sẽ ghi riêng từng biến thể.
     */
    public function recordOpeningStock(
        Product $product,
        ?string $note = null
    ): void {
        $this->authorizeAdmin();

        DB::transaction(function () use ($product, $note): void {
            $lockedProduct = Product::query()
                ->whereKey($product->product_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Ngăn ghi nhận tồn đầu kỳ trùng lặp.
            $alreadyRecorded = $lockedProduct->stockTransactions()
                ->where('transaction_type', 'opening_stock')
                ->exists();

            if ($alreadyRecorded) {
                return;
            }

            $variants = $lockedProduct->variants()
                ->lockForUpdate()
                ->get();

            if ($variants->isNotEmpty()) {
                foreach ($variants as $variant) {
                    $stock = (int) $variant->stock;

                    if ($stock <= 0) {
                        continue;
                    }

                    $this->createTransaction(
                        $lockedProduct,
                        $variant,
                        'opening_stock',
                        $stock,
                        0,
                        $stock,
                        $note
                    );
                }

                return;
            }

            $stock = (int) $lockedProduct->stock;

            if ($stock > 0) {
                $this->createTransaction(
                    $lockedProduct,
                    null,
                    'opening_stock',
                    $stock,
                    0,
                    $stock,
                    $note
                );
            }
        });
    }

    /**
     * Nhập kho thủ công.
     * Chỉ Admin được thực hiện.
     */
    public function stockIn(
        int $productId,
        ?int $variantId,
        int $quantity,
        ?string $note = null
    ): StockTransaction {
        $this->authorizeAdmin();
        $this->validatePositiveQuantity($quantity);

        return $this->changeStock(
            $productId,
            $variantId,
            $quantity,
            'stock_in',
            $note
        );
    }

    /**
     * Xuất kho thủ công.
     * Chỉ Admin được thực hiện.
     */
    public function stockOut(
        int $productId,
        ?int $variantId,
        int $quantity,
        ?string $note = null
    ): StockTransaction {
        $this->authorizeAdmin();
        $this->validatePositiveQuantity($quantity);

        return $this->changeStock(
            $productId,
            $variantId,
            -$quantity,
            'stock_out',
            $note
        );
    }

    /**
     * Điều chỉnh tồn theo số lượng kiểm kê thực tế.
     * Chỉ Admin được thực hiện.
     */
    public function adjustStock(
        int $productId,
        ?int $variantId,
        int $actualStock,
        ?string $note = null
    ): StockTransaction {
        $this->authorizeAdmin();

        if ($actualStock < 0) {
            throw ValidationException::withMessages([
                'actualStock' => 'Số lượng tồn thực tế không được âm.',
            ]);
        }

        return DB::transaction(function () use (
            $productId,
            $variantId,
            $actualStock,
            $note
        ) {
            $product = Product::query()
                ->whereKey($productId)
                ->lockForUpdate()
                ->firstOrFail();

            $variant = $this->lockVariant($product, $variantId);

            $this->ensureCorrectStockTarget($product, $variant);

            $stockBefore = $variant
                ? (int) $variant->stock
                : (int) $product->stock;

            $quantity = $actualStock - $stockBefore;

            if ($quantity === 0) {
                throw ValidationException::withMessages([
                    'actualStock' => 'Tồn kho không thay đổi, không cần điều chỉnh.',
                ]);
            }

            if ($variant) {
                $variant->stock = $actualStock;
                $variant->save();

                $this->syncProductStock($product);
            } else {
                $product->stock = $actualStock;
                $product->save();
            }

            return $this->createTransaction(
                $product,
                $variant,
                'adjustment',
                $quantity,
                $stockBefore,
                $actualStock,
                $note
            );
        });
    }

    /**
     * Thay đổi tồn kho bằng số lượng tăng hoặc giảm.
     */
    private function changeStock(
        int $productId,
        ?int $variantId,
        int $quantity,
        string $type,
        ?string $note
    ): StockTransaction {
        return DB::transaction(function () use (
            $productId,
            $variantId,
            $quantity,
            $type,
            $note
        ) {
            $product = Product::query()
                ->whereKey($productId)
                ->lockForUpdate()
                ->firstOrFail();

            $variant = $this->lockVariant($product, $variantId);

            $this->ensureCorrectStockTarget($product, $variant);

            $stockBefore = $variant
                ? (int) $variant->stock
                : (int) $product->stock;

            $stockAfter = $stockBefore + $quantity;

            if ($stockAfter < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Số lượng xuất vượt quá tồn kho hiện tại.',
                ]);
            }

            if ($variant) {
                $variant->stock = $stockAfter;
                $variant->save();

                $this->syncProductStock($product);
            } else {
                $product->stock = $stockAfter;
                $product->save();
            }

            return $this->createTransaction(
                $product,
                $variant,
                $type,
                $quantity,
                $stockBefore,
                $stockAfter,
                $note
            );
        });
    }

    /**
     * Khóa biến thể và xác nhận biến thể thuộc sản phẩm.
     */
    private function lockVariant(
        Product $product,
        ?int $variantId
    ): ?ProductVariant {
        if ($variantId === null) {
            return null;
        }

        return ProductVariant::query()
            ->where('variant_id', $variantId)
            ->where('product_id', $product->product_id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Kiểm tra sản phẩm có biến thể hay không.
     */
    private function ensureCorrectStockTarget(
        Product $product,
        ?ProductVariant $variant
    ): void {
        $hasVariants = $product->variants()->exists();

        if ($hasVariants && ! $variant) {
            throw ValidationException::withMessages([
                'variantId' => 'Sản phẩm có biến thể. Vui lòng chọn biến thể cần thao tác.',
            ]);
        }

        if (! $hasVariants && $variant) {
            throw ValidationException::withMessages([
                'variantId' => 'Sản phẩm này không có biến thể.',
            ]);
        }
    }

    /**
     * Đồng bộ tồn tổng sản phẩm từ các biến thể.
     */
    private function syncProductStock(Product $product): void
    {
        $totalStock = $product->variants()->sum('stock');

        $product->stock = (int) $totalStock;
        $product->save();
    }

    /**
     * Ghi lịch sử giao dịch kho.
     */
    private function createTransaction(
        Product $product,
        ?ProductVariant $variant,
        string $type,
        int $quantity,
        int $stockBefore,
        int $stockAfter,
        ?string $note
    ): StockTransaction {
        return StockTransaction::create([
            'product_id' => $product->product_id,
            'variant_id' => $variant?->variant_id,
            'transaction_type' => $type,
            'quantity' => $quantity,
            'stock_before' => $stockBefore,
            'stock_after' => $stockAfter,
            'created_by' => Auth::id(),
            'note' => $note,
        ]);
    }

    /**
     * Chỉ Admin được thao tác kho thủ công.
     */
    private function authorizeAdmin(): void
    {
        if ((int) Auth::user()?->role_id !== 1) {
            throw new AuthorizationException(
                'Bạn không có quyền thực hiện thao tác kho.'
            );
        }
    }

    /**
     * Số lượng nhập và xuất phải là số nguyên dương.
     */
    private function validatePositiveQuantity(int $quantity): void
    {
        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Số lượng phải lớn hơn 0.',
            ]);
        }
    }
}
