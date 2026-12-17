<?php

namespace App\Services;

use App\Models\Voucher;
use App\Models\VoucherUsage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VoucherService
{
    /**
     * Chuẩn hóa mã voucher.
     */
    public function normalizeCode(string $code): string
    {
        return Str::upper(trim($code));
    }

    /**
     * Sinh mã voucher tự động.
     */
    public function generateCode(): string
    {
        do {
            $code = 'TZ' . Str::upper(Str::random(8));
        } while (Voucher::where('code', $code)->exists());

        return $code;
    }

    /**
     * Tính số tiền được giảm.
     */
    public function calculateDiscount(
        Voucher $voucher,
        int|float $subtotal
    ): int {
        $subtotal = max(0, (int) round($subtotal));

        if ($subtotal <= 0) {
            return 0;
        }

        $value = (float) $voucher->discount_value;

        if ($voucher->discount_type === 'percentage') {
            $discount = (int) round($subtotal * $value / 100);

            if ($voucher->max_discount !== null) {
                $discount = min(
                    $discount,
                    (int) round((float) $voucher->max_discount)
                );
            }
        } elseif ($voucher->discount_type === 'fixed') {
            $discount = (int) round($value);
        } else {
            throw ValidationException::withMessages([
                'voucher_code' => 'Loại giảm giá của voucher không hợp lệ.',
            ]);
        }

        return min($subtotal, max(0, $discount));
    }

    /**
     * Kiểm tra voucher khi xem trước.
     * Không tạo lượt sử dụng.
     */
    public function validateVoucher(
        string $code,
        int $userId,
        int|float $subtotal
    ): array {
        $code = $this->normalizeCode($code);
        $subtotal = max(0, (int) round($subtotal));

        if ($code === '') {
            throw ValidationException::withMessages([
                'voucher_code' => 'Vui lòng nhập mã voucher.',
            ]);
        }

        $voucher = Voucher::where('code', $code)->first();

        if (!$voucher) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Mã voucher không tồn tại.',
            ]);
        }

        $this->assertVoucherAvailable(
            $voucher,
            $userId,
            $subtotal
        );

        $discount = $this->calculateDiscount(
            $voucher,
            $subtotal
        );

        return [
            'voucher' => $voucher,
            'code' => $voucher->code,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => max(0, $subtotal - $discount),
        ];
    }

    /**
     * Kiểm tra trạng thái, thời hạn và hạn mức.
     */
    protected function assertVoucherAvailable(
        Voucher $voucher,
        int $userId,
        int $subtotal
    ): void {
        $now = now();

        if ($voucher->status !== 'active') {
            throw ValidationException::withMessages([
                'voucher_code' => 'Voucher hiện không hoạt động.',
            ]);
        }

        if (
            $voucher->starts_at === null ||
            $now->lt($voucher->starts_at)
        ) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Voucher chưa đến thời gian sử dụng.',
            ]);
        }

        if (
            $voucher->expires_at === null ||
            $now->gt($voucher->expires_at)
        ) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Voucher đã hết hạn.',
            ]);
        }

        if ($subtotal < (float) $voucher->min_order_amount) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Đơn hàng chưa đạt giá trị tối thiểu để sử dụng voucher.',
            ]);
        }

        if (
            $voucher->usage_limit !== null &&
            $voucher->used_count >= $voucher->usage_limit
        ) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Voucher đã hết lượt sử dụng.',
            ]);
        }

        if ($voucher->usage_per_user !== null) {
            $userUsageCount = VoucherUsage::query()
                ->where('voucher_id', $voucher->voucher_id)
                ->where('user_id', $userId)
                ->whereIn('status', ['reserved', 'used'])
                ->count();

            if ($userUsageCount >= $voucher->usage_per_user) {
                throw ValidationException::withMessages([
                    'voucher_code' => 'Bạn đã sử dụng hết số lượt cho phép của voucher này.',
                ]);
            }
        }
    }

    /**
     * Ghi nhận voucher khi tạo đơn.
     *
     * COD: used ngay.
     * VNPay: reserved trong 15 phút.
     *
     * Phải gọi bên trong transaction tạo đơn.
     */
    public function attachCodeToOrder(
        string $code,
        int $orderId,
        int $userId,
        int $subtotal,
        string $paymentMethod
    ): VoucherUsage {
        $code = $this->normalizeCode($code);

        if ($code === '') {
            throw ValidationException::withMessages([
                'voucher_code' => 'Mã voucher không hợp lệ.',
            ]);
        }

        $voucher = Voucher::query()
            ->where('code', $code)
            ->lockForUpdate()
            ->first();

        if (!$voucher) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Mã voucher không tồn tại.',
            ]);
        }

        $this->assertVoucherAvailable(
            $voucher,
            $userId,
            $subtotal
        );

        $paymentMethod = strtolower($paymentMethod);

        if (!in_array($paymentMethod, ['cod', 'vnpay'], true)) {
            throw ValidationException::withMessages([
                'payment_method' => 'Phương thức thanh toán không hợp lệ.',
            ]);
        }

        $discount = $this->calculateDiscount(
            $voucher,
            $subtotal
        );

        $status = $paymentMethod === 'cod'
            ? 'used'
            : 'reserved';

        $usage = VoucherUsage::create([
            'voucher_id' => $voucher->voucher_id,
            'order_id' => $orderId,
            'user_id' => $userId,
            'discount_amount' => $discount,
            'status' => $status,
            'reserved_until' => $status === 'reserved'
                ? now()->addMinutes(15)
                : null,
            'used_at' => $status === 'used'
                ? now()
                : null,
        ]);

        // Mỗi lượt reserved hoặc used đều chiếm một lượt hạn mức.
        $voucher->increment('used_count');

        return $usage->load('voucher');
    }

    /**
     * Xác nhận voucher khi nhận được IPN thanh toán thành công.
     *
     * reserved -> used: không tăng bộ đếm lần nữa.
     * released/expired -> used: tăng lại bộ đếm.
     * used: không xử lý lại.
     *
     * Phải gọi bên trong transaction xử lý IPN.
     */
    public function confirmPaidUsage(int $orderId): void
    {
        $existingUsage = VoucherUsage::query()
            ->where('order_id', $orderId)
            ->first();

        if (!$existingUsage) {
            return;
        }

        // Thống nhất thứ tự khóa: Voucher trước, Usage sau.
        $voucher = Voucher::query()
            ->where('voucher_id', $existingUsage->voucher_id)
            ->lockForUpdate()
            ->first();

        if (!$voucher) {
            throw new \RuntimeException(
                "Không tìm thấy voucher ID {$existingUsage->voucher_id}."
            );
        }

        $usage = VoucherUsage::query()
            ->where('order_id', $orderId)
            ->lockForUpdate()
            ->first();

        if (!$usage) {
            return;
        }

        if ($usage->status === 'used') {
            return;
        }

        if ($usage->status === 'reserved') {
            // Đã được tính vào used_count khi tạo đơn.
            $usage->status = 'used';
            $usage->used_at = now();
            $usage->reserved_until = null;
            $usage->save();

            return;
        }

        if (in_array($usage->status, ['released', 'expired'], true)) {
            // Thanh toán thành công muộn:
            // Khôi phục lượt đã giải phóng trước đó.
            // Không kiểm tra lại hạn mức vì khách đã thanh toán.
            $usage->status = 'used';
            $usage->used_at = now();
            $usage->reserved_until = null;
            $usage->restored_at = null;
            $usage->save();

            $voucher->increment('used_count');

            return;
        }

        throw new \RuntimeException(
            "Không thể xác nhận voucher của đơn hàng {$orderId} vì trạng thái hiện tại là {$usage->status}."
        );
    }

    /**
     * Giải phóng lượt giữ chỗ khi VNPay thất bại.
     *
     * Chỉ reserved mới được giải phóng.
     * Phải gọi bên trong transaction.
     */
    public function releaseReservedUsage(int $orderId): void
    {
        $existingUsage = VoucherUsage::query()
            ->where('order_id', $orderId)
            ->first();

        if (!$existingUsage) {
            return;
        }

        $voucher = Voucher::query()
            ->where('voucher_id', $existingUsage->voucher_id)
            ->lockForUpdate()
            ->first();

        if (!$voucher) {
            throw new \RuntimeException(
                "Không tìm thấy voucher ID {$existingUsage->voucher_id}."
            );
        }

        $usage = VoucherUsage::query()
            ->where('order_id', $orderId)
            ->lockForUpdate()
            ->first();

        if (!$usage || $usage->status !== 'reserved') {
            return;
        }

        // Giảm bộ đếm trước khi đổi trạng thái.
        // Nếu bộ đếm không hợp lệ, transaction phải rollback.
        $this->decrementUsedCount($voucher);

        $usage->status = 'released';
        $usage->reserved_until = null;
        $usage->save();
    }

    /**
     * Hết hạn lượt giữ chỗ khi đã quá reserved_until.
     *
     * Phải gọi bên trong transaction.
     */
    public function expireReservedUsage(int $orderId): void
    {
        $existingUsage = VoucherUsage::query()
            ->where('order_id', $orderId)
            ->first();

        if (!$existingUsage) {
            return;
        }

        $voucher = Voucher::query()
            ->where('voucher_id', $existingUsage->voucher_id)
            ->lockForUpdate()
            ->first();

        if (!$voucher) {
            throw new \RuntimeException(
                "Không tìm thấy voucher ID {$existingUsage->voucher_id}."
            );
        }

        $usage = VoucherUsage::query()
            ->where('order_id', $orderId)
            ->lockForUpdate()
            ->first();

        if (
            !$usage ||
            $usage->status !== 'reserved' ||
            $usage->reserved_until === null ||
            $usage->reserved_until->isFuture()
        ) {
            return;
        }

        // Chỉ giảm bộ đếm khi thực sự có một lượt reserved.
        $this->decrementUsedCount($voucher);

        $usage->status = 'expired';
        $usage->reserved_until = null;
        $usage->save();
    }

    /**
     * Hoàn lượt voucher khi Admin duyệt hủy đơn.
     *
     * Chỉ hoàn lượt đã sử dụng và chỉ hoàn một lần.
     * Phải gọi bên trong transaction duyệt hủy.
     */
    public function restoreUsage(int $orderId): void
    {
        $existingUsage = VoucherUsage::query()
            ->where('order_id', $orderId)
            ->first();

        if (!$existingUsage) {
            return;
        }

        $voucher = Voucher::query()
            ->where('voucher_id', $existingUsage->voucher_id)
            ->lockForUpdate()
            ->first();

        if (!$voucher) {
            throw new \RuntimeException(
                "Không tìm thấy voucher ID {$existingUsage->voucher_id}."
            );
        }

        $usage = VoucherUsage::query()
            ->where('order_id', $orderId)
            ->lockForUpdate()
            ->first();

        if (!$usage || $usage->status !== 'used') {
            return;
        }

        $this->decrementUsedCount($voucher);

        $usage->status = 'restored';
        $usage->restored_at = now();
        $usage->reserved_until = null;
        $usage->save();
    }

    /**
     * Giảm used_count an toàn.
     *
     * Chỉ giảm khi bộ đếm lớn hơn 0.
     * Nếu không giảm được đúng một bản ghi thì báo lỗi.
     *
     * Phải được gọi khi bản ghi Voucher đã khóa trong transaction.
     */
    protected function decrementUsedCount(Voucher $voucher): void
    {
        $affected = Voucher::query()
            ->where('voucher_id', $voucher->voucher_id)
            ->where('used_count', '>', 0)
            ->decrement('used_count');

        if ($affected !== 1) {
            throw new \RuntimeException(
                "Không thể giảm used_count của voucher ID {$voucher->voucher_id}. Bộ đếm có thể không khớp với lịch sử sử dụng."
            );
        }
    }
}
