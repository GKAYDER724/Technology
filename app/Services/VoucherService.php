<?php

namespace App\Services;

use App\Models\Voucher;
use App\Models\VoucherUsage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VoucherService
{
    /**
     * Phí vận chuyển mặc định.
     * Không cần thêm cột shipping_fee vào database.
     */
    public const SHIPPING_FEE = 30000;

    /**
     * Chuẩn hóa mã voucher.
     */
    public function normalizeCode(string $code): string
    {
        return Str::upper(trim($code));
    }

    /**
     * Sinh mã voucher.
     */
    public function generateCode(): string
    {
        do {
            $code = 'ET' . Str::upper(Str::random(8));
        } while (Voucher::where('code', $code)->exists());

        return $code;
    }

    /**
     * Kiểm tra voucher có phải voucher miễn phí vận chuyển không.
     */
    public function isShippingVoucher(Voucher $voucher): bool
    {
        return in_array(
            Str::lower(trim($voucher->discount_type)),
            ['free_shipping', 'freeship', 'free_ship'],
            true
        );
    }

    /**
     * Tính số tiền giảm của một voucher.
     *
     * Voucher sản phẩm: tính trên subtotal.
     * Voucher vận chuyển: giảm tối đa phí vận chuyển.
     */
    public function calculateDiscount(
        Voucher $voucher,
        int|float $subtotal,
        int|float $shippingFee = self::SHIPPING_FEE
    ): int {
        $subtotal = max(0, (float) $subtotal);
        $shippingFee = max(0, (float) $shippingFee);

        $type = Str::lower(trim($voucher->discount_type));
        $value = max(0, (float) $voucher->discount_value);

        if ($this->isShippingVoucher($voucher)) {
            return (int) min($shippingFee, $value > 0 ? $shippingFee : 0);
        }

        if ($type === 'percentage') {
            $discount = $subtotal * $value / 100;

            if ($voucher->max_discount !== null) {
                $discount = min(
                    $discount,
                    (float) $voucher->max_discount
                );
            }

            return (int) min($subtotal, max(0, round($discount)));
        }

        if ($type === 'fixed') {
            return (int) min($subtotal, $value);
        }

        throw ValidationException::withMessages([
            'voucher_codes' => 'Loại voucher không được hỗ trợ.',
        ]);
    }

    /**
     * Kiểm tra điều kiện sử dụng voucher.
     */
    public function assertVoucherAvailable(
        Voucher $voucher,
        int $userId,
        int|float $subtotal
    ): void {
        $now = now();

        if ($voucher->status !== 'active') {
            throw ValidationException::withMessages([
                'voucher_codes' => 'Voucher không còn hoạt động.',
            ]);
        }

        if ($voucher->starts_at && $now->lt($voucher->starts_at)) {
            throw ValidationException::withMessages([
                'voucher_codes' => 'Voucher chưa đến thời gian sử dụng.',
            ]);
        }

        if ($voucher->expires_at && $now->gt($voucher->expires_at)) {
            throw ValidationException::withMessages([
                'voucher_codes' => 'Voucher đã hết hạn.',
            ]);
        }

        if ($subtotal < (float) $voucher->min_order_amount) {
            throw ValidationException::withMessages([
                'voucher_codes' => 'Đơn hàng chưa đạt giá trị tối thiểu để sử dụng voucher.',
            ]);
        }

        if (
            $voucher->usage_limit !== null
            && (int) $voucher->used_count >= (int) $voucher->usage_limit
        ) {
            throw ValidationException::withMessages([
                'voucher_codes' => 'Voucher đã hết lượt sử dụng.',
            ]);
        }

        if ($voucher->usage_per_user !== null) {
            $userUsageCount = VoucherUsage::where('voucher_id', $voucher->voucher_id)
                ->where('user_id', $userId)
                ->whereIn('status', ['reserved', 'used'])
                ->count();

            if ($userUsageCount >= (int) $voucher->usage_per_user) {
                throw ValidationException::withMessages([
                    'voucher_codes' => 'Bạn đã sử dụng hết lượt dùng voucher này.',
                ]);
            }
        }
    }

    /**
     * Tìm và kiểm tra danh sách voucher.
     *
     * Chỉ cho phép:
     * - 1 voucher giảm giá sản phẩm.
     * - 1 voucher miễn phí vận chuyển.
     */
    public function validateVouchers(
        array $codes,
        int $userId,
        int|float $subtotal,
        int|float $shippingFee = self::SHIPPING_FEE
    ): array {
        $codes = collect($codes)
            ->map(fn($code) => $this->normalizeCode((string) $code))
            ->filter()
            ->unique()
            ->values();

        if ($codes->isEmpty()) {
            return $this->emptyVoucherResult($subtotal, $shippingFee);
        }

        if ($codes->count() > 2) {
            throw ValidationException::withMessages([
                'voucher_codes' => 'Mỗi đơn hàng chỉ được áp dụng tối đa 2 voucher.',
            ]);
        }

        $vouchers = collect();

        foreach ($codes as $code) {
            $voucher = Voucher::where('code', $code)->first();

            if (!$voucher) {
                throw ValidationException::withMessages([
                    'voucher_codes' => "Voucher {$code} không tồn tại.",
                ]);
            }

            $this->assertVoucherAvailable($voucher, $userId, $subtotal);

            $vouchers->push($voucher);
        }

        $shippingVouchers = $vouchers->filter(
            fn($voucher) => $this->isShippingVoucher($voucher)
        );

        $productVouchers = $vouchers->reject(
            fn($voucher) => $this->isShippingVoucher($voucher)
        );

        if ($shippingVouchers->count() > 1) {
            throw ValidationException::withMessages([
                'voucher_codes' => 'Chỉ được áp dụng một voucher miễn phí vận chuyển.',
            ]);
        }

        if ($productVouchers->count() > 1) {
            throw ValidationException::withMessages([
                'voucher_codes' => 'Chỉ được áp dụng một voucher giảm giá sản phẩm.',
            ]);
        }

        $productDiscount = 0;
        $shippingDiscount = 0;

        foreach ($vouchers as $voucher) {
            $discount = $this->calculateDiscount(
                $voucher,
                $subtotal,
                $shippingFee
            );

            if ($this->isShippingVoucher($voucher)) {
                $shippingDiscount += $discount;
            } else {
                $productDiscount += $discount;
            }
        }

        $shippingAfterDiscount = max(
            0,
            (int) $shippingFee - $shippingDiscount
        );

        $totalDiscount = $productDiscount + $shippingDiscount;

        $total = max(
            0,
            (int) $subtotal - $productDiscount + $shippingAfterDiscount
        );

        return [
            'vouchers' => $vouchers,
            'codes' => $vouchers->pluck('code')->values()->all(),
            'subtotal' => (int) $subtotal,
            'product_discount' => $productDiscount,
            'shipping_fee' => (int) $shippingFee,
            'shipping_discount' => $shippingDiscount,
            'shipping_after_discount' => $shippingAfterDiscount,
            'discount' => $totalDiscount,
            'total_discount' => $totalDiscount,
            'total' => $total,
        ];
    }

    /**
     * Tương thích với code cũ đang sử dụng validateVoucher().
     */
    public function validateVoucher(
        string $code,
        int $userId,
        int|float $subtotal
    ): array {
        $result = $this->validateVouchers(
            [$code],
            $userId,
            $subtotal,
            self::SHIPPING_FEE
        );

        $voucher = $result['vouchers']->first();

        return [
            'voucher' => $voucher,
            'code' => $voucher?->code,
            'subtotal' => $result['subtotal'],
            'discount' => $result['discount'],
            'total' => $result['total'],
            'product_discount' => $result['product_discount'],
            'shipping_discount' => $result['shipping_discount'],
            'shipping_fee' => $result['shipping_fee'],
            'shipping_after_discount' => $result['shipping_after_discount'],
            'vouchers' => $result['vouchers'],
            'codes' => $result['codes'],
        ];
    }

    /**
     * Tạo kết quả khi không áp dụng voucher.
     */
    private function emptyVoucherResult(
        int|float $subtotal,
        int|float $shippingFee
    ): array {
        $subtotal = (int) $subtotal;
        $shippingFee = (int) $shippingFee;

        return [
            'vouchers' => collect(),
            'codes' => [],
            'subtotal' => $subtotal,
            'product_discount' => 0,
            'shipping_fee' => $shippingFee,
            'shipping_discount' => 0,
            'shipping_after_discount' => $shippingFee,
            'discount' => 0,
            'total_discount' => 0,
            'total' => $subtotal + $shippingFee,
        ];
    }


    /**
     * Gắn nhiều voucher vào đơn hàng.
     *
     * COD: usage được đánh dấu used.
     * VNPay: usage được giữ chỗ reserved trong 15 phút.
     */
    public function attachCodesToOrder(
        array $codes,
        int $orderId,
        int $userId,
        int $subtotal,
        string $paymentMethod,
        int $shippingFee = self::SHIPPING_FEE
    ): Collection {
        $codes = collect($codes)
            ->map(fn($code) => $this->normalizeCode((string) $code))
            ->filter()
            ->unique()
            ->values();

        if ($codes->isEmpty()) {
            return collect();
        }

        return DB::transaction(function () use (
            $codes,
            $orderId,
            $userId,
            $subtotal,
            $paymentMethod,
            $shippingFee
        ) {
            $vouchers = collect();

            foreach ($codes as $code) {
                $voucher = Voucher::where('code', $code)
                    ->lockForUpdate()
                    ->first();

                if (!$voucher) {
                    throw ValidationException::withMessages([
                        'voucher_codes' => "Voucher {$code} không tồn tại.",
                    ]);
                }

                $this->assertVoucherAvailable(
                    $voucher,
                    $userId,
                    $subtotal
                );

                $vouchers->push($voucher);
            }

            $shippingCount = $vouchers->filter(
                fn($voucher) => $this->isShippingVoucher($voucher)
            )->count();

            $productCount = $vouchers->count() - $shippingCount;

            if ($shippingCount > 1 || $productCount > 1) {
                throw ValidationException::withMessages([
                    'voucher_codes' => 'Chỉ được áp dụng một voucher sản phẩm và một voucher miễn phí vận chuyển.',
                ]);
            }

            $isVnPay = Str::upper($paymentMethod) === 'VNPAY';

            $status = $isVnPay ? 'reserved' : 'used';

            $reservedUntil = $isVnPay
                ? now()->addMinutes(15)
                : null;

            $usages = collect();

            foreach ($vouchers as $voucher) {
                $discount = $this->calculateDiscount(
                    $voucher,
                    $subtotal,
                    $shippingFee
                );

                $usage = VoucherUsage::create([
                    'voucher_id' => $voucher->voucher_id,
                    'order_id' => $orderId,
                    'user_id' => $userId,
                    'discount_amount' => $discount,
                    'status' => $status,
                    'reserved_until' => $reservedUntil,
                    'used_at' => $isVnPay ? null : now(),
                ]);

                $voucher->increment('used_count');

                $usages->push($usage);
            }

            // Nạp relationship voucher cho từng VoucherUsage.
            return $usages->map(function ($usage) {
                $usage->load('voucher');

                return $usage;
            });
        });
    }


    /**
     * Tương thích với code cũ đang gọi attachCodeToOrder().
     */
    public function attachCodeToOrder(
        string $code,
        int $orderId,
        int $userId,
        int $subtotal,
        string $paymentMethod
    ): VoucherUsage {
        return $this->attachCodesToOrder(
            [$code],
            $orderId,
            $userId,
            $subtotal,
            $paymentMethod
        )->first();
    }

    /**
     * Xác nhận tất cả voucher khi đơn VNPay thanh toán thành công.
     */
    public function confirmPaidUsage(int $orderId): void
    {
        DB::transaction(function () use ($orderId) {
            $usages = VoucherUsage::where('order_id', $orderId)
                ->orderBy('voucher_id')
                ->lockForUpdate()
                ->get();

            foreach ($usages as $usage) {
                $voucher = Voucher::where(
                    'voucher_id',
                    $usage->voucher_id
                )->lockForUpdate()->first();

                if (!$voucher) {
                    continue;
                }

                $currentUsage = VoucherUsage::where(
                    'voucher_usage_id',
                    $usage->voucher_usage_id
                )->lockForUpdate()->first();

                if (!$currentUsage) {
                    continue;
                }

                if ($currentUsage->status === 'used') {
                    continue;
                }

                /*
                 * Nếu voucher đã được giải phóng hoặc hoàn lại
                 * nhưng VNPay báo thanh toán thành công muộn,
                 * cần cộng lại lượt sử dụng.
                 */
                if (in_array(
                    $currentUsage->status,
                    ['released', 'expired', 'restored'],
                    true
                )) {
                    $voucher->increment('used_count');
                }

                $currentUsage->status = 'used';
                $currentUsage->reserved_until = null;
                $currentUsage->used_at = now();
                $currentUsage->restored_at = null;
                $currentUsage->save();
            }
        });
    }

    /**
     * Giải phóng tất cả voucher đang giữ chỗ khi VNPay thất bại.
     */
    public function releaseReservedUsage(int $orderId): void
    {
        DB::transaction(function () use ($orderId) {
            $usages = VoucherUsage::where('order_id', $orderId)
                ->where('status', 'reserved')
                ->orderBy('voucher_id')
                ->lockForUpdate()
                ->get();

            foreach ($usages as $usage) {
                $voucher = Voucher::where(
                    'voucher_id',
                    $usage->voucher_id
                )->lockForUpdate()->first();

                if (!$voucher) {
                    continue;
                }

                $currentUsage = VoucherUsage::where(
                    'voucher_usage_id',
                    $usage->voucher_usage_id
                )->lockForUpdate()->first();

                if (!$currentUsage || $currentUsage->status !== 'reserved') {
                    continue;
                }

                $this->decrementUsedCount($voucher);

                $currentUsage->status = 'released';
                $currentUsage->reserved_until = null;
                $currentUsage->save();
            }
        });
    }

    /**
     * Hết hạn tất cả voucher giữ chỗ quá thời gian.
     */
    public function expireReservedUsage(int $orderId): void
    {
        DB::transaction(function () use ($orderId) {
            $usages = VoucherUsage::where('order_id', $orderId)
                ->where('status', 'reserved')
                ->whereNotNull('reserved_until')
                ->where('reserved_until', '<=', now())
                ->orderBy('voucher_id')
                ->lockForUpdate()
                ->get();

            foreach ($usages as $usage) {
                $voucher = Voucher::where(
                    'voucher_id',
                    $usage->voucher_id
                )->lockForUpdate()->first();

                if (!$voucher) {
                    continue;
                }

                $currentUsage = VoucherUsage::where(
                    'voucher_usage_id',
                    $usage->voucher_usage_id
                )->lockForUpdate()->first();

                if (!$currentUsage || $currentUsage->status !== 'reserved') {
                    continue;
                }

                $this->decrementUsedCount($voucher);

                $currentUsage->status = 'expired';
                $currentUsage->reserved_until = null;
                $currentUsage->save();
            }
        });
    }

    /**
     * Hoàn lại lượt sử dụng của tất cả voucher khi đơn bị hủy.
     */
    public function restoreUsage(int $orderId): void
    {
        DB::transaction(function () use ($orderId) {
            $usages = VoucherUsage::where('order_id', $orderId)
                ->whereIn('status', ['used', 'reserved'])
                ->orderBy('voucher_id')
                ->lockForUpdate()
                ->get();

            foreach ($usages as $usage) {
                $voucher = Voucher::where(
                    'voucher_id',
                    $usage->voucher_id
                )->lockForUpdate()->first();

                if (!$voucher) {
                    continue;
                }

                $currentUsage = VoucherUsage::where(
                    'voucher_usage_id',
                    $usage->voucher_usage_id
                )->lockForUpdate()->first();

                if (
                    !$currentUsage
                    || !in_array(
                        $currentUsage->status,
                        ['used', 'reserved'],
                        true
                    )
                ) {
                    continue;
                }

                $this->decrementUsedCount($voucher);

                $currentUsage->status = 'restored';
                $currentUsage->reserved_until = null;
                $currentUsage->restored_at = now();
                $currentUsage->save();
            }
        });
    }

    /**
     * Trừ used_count an toàn.
     */
    private function decrementUsedCount(Voucher $voucher): void
    {
        if ((int) $voucher->used_count > 0) {
            $voucher->decrement('used_count');
        }
    }
}
