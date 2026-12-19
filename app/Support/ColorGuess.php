<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Đoán mã màu từ tên màu (tiếng Việt / tiếng Anh) để điền sẵn cho ô chọn màu.
 * Admin vẫn chỉnh lại được. Không đoán được thì trả về xám trung tính.
 */
class ColorGuess
{
    private const MAP = [
        'xanh duong' => '#2563eb', 'xanh la' => '#16a34a', 'xanh ngoc' => '#14b8a6',
        'xanh navy' => '#1e3a8a', 'xanh reu' => '#4d7c0f', 'xanh den' => '#0f172a',
        'xanh' => '#2563eb', 'den' => '#111827', 'trang' => '#ffffff', 'do' => '#dc2626',
        'vang' => '#eab308', 'cam' => '#f97316', 'tim' => '#7c3aed', 'hong' => '#ec4899',
        'xam' => '#6b7280', 'nau' => '#78350f', 'bac' => '#d1d5db', 'kem' => '#f5f0e1',
        'titan' => '#9a9a94', 'be' => '#e7dcc8',
        'black' => '#111827', 'white' => '#ffffff', 'red' => '#dc2626', 'blue' => '#2563eb',
        'green' => '#16a34a', 'yellow' => '#eab308', 'orange' => '#f97316', 'purple' => '#7c3aed',
        'pink' => '#ec4899', 'gray' => '#6b7280', 'grey' => '#6b7280', 'brown' => '#78350f',
        'silver' => '#d1d5db', 'gold' => '#d4af37',
    ];

    public const FALLBACK = '#9ca3af';

    public static function hex(string $name): string
    {
        $text = ' ' . trim((string) preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($name)))) . ' ';

        // Cụm dài khớp trước ("xanh duong" trước "xanh").
        $keys = array_keys(self::MAP);
        usort($keys, fn ($a, $b) => strlen($b) <=> strlen($a));

        foreach ($keys as $key) {
            if (str_contains($text, ' ' . $key . ' ')) {
                return self::MAP[$key];
            }
        }

        return self::FALLBACK;
    }
}
