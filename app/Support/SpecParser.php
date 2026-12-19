<?php

namespace App\Support;

/**
 * Hỗ trợ nhập nhanh thông số kỹ thuật.
 */
class SpecParser
{
    /**
     * Chuyển đoạn văn bản dán vào thành mảng [tên => giá trị].
     * Hiểu các dạng:  "Pin: 70 giờ"  |  "Pin<TAB>70 giờ" (copy bảng từ web).
     */
    public static function parse(?string $text): array
    {
        $rows = [];

        foreach (preg_split('/\R/u', (string) $text) as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            if (str_contains($line, "\t")) {
                [$key, $value] = array_pad(explode("\t", $line, 2), 2, '');
            } elseif (preg_match('/^(.{1,80}?)\s*[:：]\s*(.+)$/u', $line, $m)) {
                [$key, $value] = [$m[1], $m[2]];
            } else {
                continue;
            }

            $key = trim($key);
            $value = trim($value);

            if ($key !== '' && $value !== '') {
                $rows[$key] = $value;
            }
        }

        return $rows;
    }

    /** Mẫu thông số theo loại sản phẩm: admin chọn mẫu rồi chỉ cần điền giá trị. */
    public static function presets(): array
    {
        return [
            'Điện thoại' => ['Màn hình', 'Chip xử lý', 'RAM', 'Bộ nhớ trong', 'Camera sau', 'Camera trước', 'Pin', 'Sạc nhanh', 'Hệ điều hành', 'Trọng lượng'],
            'Laptop' => ['CPU', 'RAM', 'Ổ cứng', 'Card đồ họa', 'Màn hình', 'Pin', 'Cổng kết nối', 'Hệ điều hành', 'Trọng lượng'],
            'Màn hình' => ['Kích thước', 'Tấm nền', 'Độ phân giải', 'Tần số quét', 'Thời gian phản hồi', 'Độ sáng', 'Cổng kết nối', 'Công nghệ đồng bộ', 'Bảo hành'],
            'Sạc & Cáp' => ['Công suất', 'Cổng ra', 'Chuẩn sạc nhanh', 'Chiều dài cáp', 'Dung lượng pin', 'Chất liệu', 'Tương thích', 'Bảo hành'],
            'Chuột' => ['Kết nối', 'Cảm biến', 'DPI tối đa', 'Tốc độ polling', 'Số nút bấm', 'Pin', 'Trọng lượng', 'Kích thước', 'Chất liệu', 'Tương thích'],
            'Bàn phím' => ['Kết nối', 'Layout', 'Loại switch', 'Keycap', 'Đèn nền', 'Pin', 'Trọng lượng', 'Kích thước', 'Tương thích'],
            'Tai nghe' => ['Kiểu kết nối', 'Driver', 'Dải tần', 'Chống ồn', 'Micro', 'Thời lượng pin', 'Trọng lượng', 'Tương thích'],
            'Phụ kiện chung' => ['Thương hiệu', 'Xuất xứ', 'Chất liệu', 'Kích thước', 'Trọng lượng', 'Bảo hành'],
        ];
    }

    public static function preset(string $name): array
    {
        return self::presets()[$name] ?? [];
    }

    /**
     * Đoán mẫu thông số từ tên danh mục (vd "iPhone (Apple)" => "Điện thoại").
     * Trả về null nếu không đoán được.
     */
    public static function guessPreset(?string $categoryName): ?string
    {
        $name = mb_strtolower((string) $categoryName);

        // Thứ tự quan trọng: loại cụ thể xếp trước (vd "Sạc & Cáp điện thoại" phải ra Sạc & Cáp, không phải Điện thoại).
        $keywords = [
            'Sạc & Cáp' => ['sạc', 'cáp', 'pin dự phòng'],
            'Màn hình' => ['màn hình'],
            'Laptop' => ['laptop', 'lap top', 'máy tính xách tay'],
            'Chuột' => ['chuột'],
            'Bàn phím' => ['bàn phím'],
            'Tai nghe' => ['tai nghe', 'headphone'],
            'Điện thoại' => ['điện thoại', 'iphone', 'samsung', 'android', 'smartphone'],
            'Phụ kiện chung' => ['phụ kiện', 'ốp lưng', 'kính cường lực'],
        ];

        foreach ($keywords as $preset => $words) {
            foreach ($words as $word) {
                if ($name !== '' && str_contains($name, $word)) {
                    return $preset;
                }
            }
        }

        return null;
    }
}
