<?php

namespace App\Support;

/**
 * Tiền VNĐ: ô nhập hiển thị "1.500.000", database lưu số nguyên.
 * Mọi chỗ đọc giá từ form đều đi qua class này để không bị vướng dấu chấm.
 */
class Money
{
    /** "1.500.000" | "1500000.00" | 1500000 => 1500000. Rỗng => null. */
    public static function parse(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value)) {
            return $value;
        }

        if (is_float($value)) {
            return (int) round($value);
        }

        $text = trim((string) $value);

        // Giá trị decimal từ database: "1500000.00"
        if (preg_match('/^\d+\.\d{1,2}$/', $text)) {
            return (int) round((float) $text);
        }

        $digits = preg_replace('/\D/', '', $text);

        return $digits === '' ? null : (int) $digits;
    }

    /** 1500000 => "1.500.000" (đưa vào ô nhập có mask). */
    public static function format(mixed $value): ?string
    {
        $number = self::parse($value);

        return $number === null ? null : number_format($number, 0, ',', '.');
    }

    /** 1500000 => "1.500.000 ₫" (hiển thị). */
    public static function vnd(mixed $value): string
    {
        $number = self::parse($value);

        return $number === null ? '—' : number_format($number, 0, ',', '.') . ' ₫';
    }
}
