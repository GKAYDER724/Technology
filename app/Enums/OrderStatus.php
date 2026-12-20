<?php

namespace App\Enums;

/**
 * Nguồn sự thật DUY NHẤT cho trạng thái đơn hàng.
 *
 * Luồng chuẩn:
 *   pending ─┐
 *            ├─> processing ─> shipping ─> completed (khách bấm "Đã nhận hàng")
 *   confirmed┘                     │
 *   (VNPay đã trả tiền)            └─> cancelled (qua yêu cầu hủy được Admin duyệt)
 *
 * `delivered` là trạng thái CŨ, được coi như `completed`.
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Shipping = 'shipping';
    case Completed = 'completed';
    case Delivered = 'delivered'; // trạng thái cũ
    case Cancelled = 'cancelled';

    /**
     * Chuyển chuỗi bất kỳ (có thể hoa/thường, có khoảng trắng) thành enum.
     */
    public static function fromValue(mixed $value): ?self
    {
        if ($value instanceof self) {
            return $value;
        }

        if ($value === null) {
            return null;
        }

        return self::tryFrom(strtolower(trim((string) $value)));
    }

    /**
     * `delivered` (cũ) được gộp thành `completed`.
     */
    public function canonical(): self
    {
        return $this === self::Delivered ? self::Completed : $this;
    }

    public function isSuccess(): bool
    {
        return $this->canonical() === self::Completed;
    }

    /**
     * Các giá trị được tính là "giao thành công" (dùng cho truy vấn).
     *
     * @return array<int, string>
     */
    public static function successValues(): array
    {
        return [self::Completed->value, self::Delivered->value];
    }

    /**
     * Các trạng thái còn được phép gửi yêu cầu hủy.
     *
     * @return array<int, string>
     */
    public static function cancellable(): array
    {
        return [
            self::Pending->value,
            self::Confirmed->value,
            self::Processing->value,
            self::Shipping->value,
        ];
    }

    /**
     * Trạng thái tiếp theo mà NHÂN VIÊN/ADMIN được phép chuyển.
     * Bước shipping -> completed do KHÁCH HÀNG xác nhận, không nằm ở đây.
     *
     * @return array<int, self>
     */
    public function nextForStaff(): array
    {
        return match ($this) {
            self::Pending, self::Confirmed => [self::Processing],
            self::Processing => [self::Shipping],
            default => [],
        };
    }

    /**
     * Vị trí trên thanh tiến trình của khách: 0..3. Đơn hủy trả về -1.
     */
    public function stage(): int
    {
        return match ($this->canonical()) {
            self::Pending, self::Confirmed => 0,
            self::Processing => 1,
            self::Shipping => 2,
            self::Completed => 3,
            default => -1,
        };
    }

    // ------------------------------------------------------------------
    // Nhãn cho trang quản trị (Filament)
    // ------------------------------------------------------------------

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Chờ xử lý',
            self::Confirmed => 'Đã thanh toán, chờ xử lý',
            self::Processing => 'Đang xử lý',
            self::Shipping => 'Đang giao hàng',
            self::Completed => 'Hoàn thành',
            self::Delivered => 'Hoàn thành (cũ)',
            self::Cancelled => 'Đã hủy',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed => 'info',
            self::Processing => 'info',
            self::Shipping => 'primary',
            self::Completed, self::Delivered => 'success',
            self::Cancelled => 'danger',
        };
    }

    public static function labelFor(mixed $value): string
    {
        $status = self::fromValue($value);

        if ($status) {
            return $status->label();
        }

        return filled($value) ? (string) $value : 'Không xác định';
    }

    public static function colorFor(mixed $value): string
    {
        return self::fromValue($value)?->color() ?? 'gray';
    }

    /**
     * Tùy chọn cho bộ lọc Filament (không liệt kê trạng thái cũ).
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            if ($case === self::Delivered) {
                continue;
            }

            $options[$case->value] = $case->label();
        }

        return $options;
    }

    // ------------------------------------------------------------------
    // Nội dung hiển thị cho KHÁCH HÀNG
    // ------------------------------------------------------------------

    public function customerLabel(): string
    {
        return match ($this->canonical()) {
            self::Pending => 'Chờ xác nhận',
            self::Confirmed => 'Đã thanh toán',
            self::Processing => 'Đang chuẩn bị hàng',
            self::Shipping => 'Đang giao hàng',
            self::Completed => 'Giao hàng thành công',
            self::Cancelled => 'Đã hủy',
            default => $this->label(),
        };
    }

    public function customerHeadline(): string
    {
        return match ($this->canonical()) {
            self::Pending => 'Đơn hàng đã được ghi nhận',
            self::Confirmed => 'Thanh toán thành công',
            self::Processing => 'Cửa hàng đang chuẩn bị hàng cho bạn',
            self::Shipping => 'Đơn hàng đang trên đường giao đến bạn',
            self::Completed => 'Giao hàng thành công',
            self::Cancelled => 'Đơn hàng đã được hủy',
            default => $this->customerLabel(),
        };
    }

    public function customerHint(): string
    {
        return match ($this->canonical()) {
            self::Pending => 'ElectroTech đã nhận đơn và sẽ sớm tiếp nhận xử lý.',
            self::Confirmed => 'Chúng tôi đã nhận được tiền và sẽ sớm tiếp nhận xử lý đơn hàng.',
            self::Processing => 'Sản phẩm đang được kiểm tra, đóng gói và chuẩn bị bàn giao cho đơn vị vận chuyển.',
            self::Shipping => 'Khi nhận được hàng, hãy kiểm tra sản phẩm rồi bấm "Đã nhận hàng" để hoàn tất đơn.',
            self::Completed => 'Cảm ơn bạn đã mua sắm tại ElectroTech. Bạn có thể gửi yêu cầu bảo hành cho sản phẩm trong đơn này.',
            self::Cancelled => 'Đơn hàng này không còn được xử lý.',
            default => '',
        };
    }

    /**
     * Dòng sự kiện hiển thị trên lịch sử hành trình của khách.
     */
    public function customerEvent(): string
    {
        return match ($this->canonical()) {
            self::Pending => 'Đặt hàng thành công',
            self::Confirmed => 'Thanh toán thành công, đơn hàng được xác nhận',
            self::Processing => 'Cửa hàng bắt đầu chuẩn bị hàng',
            self::Shipping => 'Đơn hàng đã được bàn giao cho đơn vị vận chuyển',
            self::Completed => 'Bạn đã xác nhận nhận hàng, giao hàng thành công',
            self::Cancelled => 'Đơn hàng đã được hủy',
            default => $this->customerLabel(),
        };
    }

    /**
     * Tông màu dùng cho giao diện khách: success | active | warning | danger | muted
     */
    public function tone(): string
    {
        return match ($this->canonical()) {
            self::Completed => 'success',
            self::Shipping, self::Processing => 'active',
            self::Pending, self::Confirmed => 'warning',
            self::Cancelled => 'danger',
            default => 'muted',
        };
    }
}
