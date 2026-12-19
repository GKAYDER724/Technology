<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Cấu trúc một thuộc tính trong products.attribute_config (JSON):
 *
 * [
 *   'name' => 'Màu sắc',
 *   'values' => ['Đen', 'Trắng'],
 *   'display_type' => 'color',      // 'text' (chip) | 'color' (ô màu)
 *   'value_colors' => [ uuid => ['value' => 'Đen', 'color' => '#111827'] ],
 *   'default_value' => 'Đen',       // giá trị chọn sẵn khi khách vào trang (như Woo)
 *   'use_for_variants' => true,
 *   'split_images' => true,         // mỗi giá trị có bộ ảnh riêng (chỉ 1 thuộc tính được bật)
 *   'value_images' => [ uuid => ['value' => 'Đen', 'images' => [url, ...]] ],
 * ]
 *
 * Dữ liệu cũ (chỉ có name + values) vẫn đọc được.
 */
class VariantMatrix
{
    public const MAX_COMBINATIONS = 100;

    /** Làm sạch danh sách giá trị: bỏ rỗng, bỏ trùng (không phân biệt hoa/thường). */
    public static function cleanValues(mixed $values): array
    {
        $seen = [];
        $out = [];

        foreach ((array) $values as $value) {
            $value = trim((string) $value);
            $key = mb_strtolower($value);

            if ($value === '' || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $out[] = $value;
        }

        return $out;
    }

    /** Làm sạch danh sách file (url, hoặc file đang upload dở trong form). */
    public static function cleanFiles(mixed $files): array
    {
        if (is_string($files)) {
            $files = [$files];
        }

        return array_values(array_filter((array) $files, fn ($f) => filled($f)));
    }

    /** Tra giá trị trong map theo khóa, không phân biệt hoa/thường. */
    public static function lookup(array $map, string $key): mixed
    {
        foreach ($map as $k => $value) {
            if (mb_strtolower((string) $k) === mb_strtolower($key)) {
                return $value;
            }
        }

        return null;
    }

    public static function isHexColor(?string $color): bool
    {
        return $color !== null && preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $color) === 1;
    }

    /** Chuẩn hóa toàn bộ cấu hình thuộc tính. */
    public static function attributes(mixed $config): array
    {
        $out = [];

        foreach ((array) $config as $attr) {
            if (! is_array($attr)) {
                continue;
            }

            $images = [];
            foreach ((array) ($attr['value_images'] ?? []) as $row) {
                $value = trim((string) ($row['value'] ?? ''));
                if ($value !== '') {
                    $images[$value] = self::cleanFiles($row['images'] ?? []);
                }
            }

            $colors = [];
            foreach ((array) ($attr['value_colors'] ?? []) as $row) {
                $value = trim((string) ($row['value'] ?? ''));
                if ($value !== '') {
                    $colors[$value] = trim((string) ($row['color'] ?? ''));
                }
            }

            $default = trim((string) ($attr['default_value'] ?? ''));

            $out[] = [
                'name' => trim((string) ($attr['name'] ?? '')),
                'values' => self::cleanValues($attr['values'] ?? []),
                'display_type' => ($attr['display_type'] ?? 'text') === 'color' ? 'color' : 'text',
                'colors' => $colors,
                'default_value' => $default === '' ? null : $default,
                'use_for_variants' => (bool) ($attr['use_for_variants'] ?? true),
                'split_images' => (bool) ($attr['split_images'] ?? false),
                'images' => $images,
            ];
        }

        return $out;
    }

    /** Các thuộc tính thật sự tham gia tạo biến thể. */
    public static function variantAttributes(mixed $config): array
    {
        $seen = [];

        return array_values(array_filter(
            self::attributes($config),
            function (array $a) use (&$seen): bool {
                $key = mb_strtolower($a['name']);

                if ($a['name'] === '' || $a['values'] === [] || ! $a['use_for_variants'] || isset($seen[$key])) {
                    return false;
                }

                return $seen[$key] = true;
            }
        ));
    }

    /** Thuộc tính đang được dùng để chia ảnh (thường là Màu sắc). */
    public static function imageAttribute(mixed $config): ?array
    {
        foreach (self::variantAttributes($config) as $attr) {
            if ($attr['split_images']) {
                return $attr;
            }
        }

        return null;
    }

    /** Ảnh của nhóm giá trị mà biến thể này thuộc về. */
    public static function imagesFor(mixed $config, mixed $attributeValues): array
    {
        $attr = self::imageAttribute($config);

        if (! $attr) {
            return [];
        }

        $values = is_array($attributeValues) ? $attributeValues : (array) json_decode((string) $attributeValues, true);

        // 1. Khớp theo tên thuộc tính (không phân biệt hoa/thường).
        foreach ($values as $name => $value) {
            if (mb_strtolower(trim((string) $name)) === mb_strtolower($attr['name'])) {
                $images = self::lookup($attr['images'], (string) $value);

                if (is_array($images) && $images !== []) {
                    return array_values(array_filter($images, 'is_string'));
                }
            }
        }

        // 2. Dự phòng: biến thể tạo từ cấu hình cũ (thuộc tính đã đổi tên hoặc có thêm thuộc tính khác,
        //    vd "Dung lượng: 256GB, Màu sắc: Đen") => tìm giá trị nào của biến thể trùng tên nhóm ảnh.
        foreach ($values as $value) {
            $images = self::lookup($attr['images'], (string) $value);

            if (is_array($images) && $images !== []) {
                return array_values(array_filter($images, 'is_string'));
            }
        }

        return [];
    }

    /** Ảnh đầu tiên của bất kỳ nhóm nào (làm ảnh đại diện dự phòng cho sản phẩm). */
    public static function firstImage(mixed $config): ?string
    {
        $attr = self::imageAttribute($config);

        foreach ($attr['images'] ?? [] as $images) {
            foreach ($images as $image) {
                if (is_string($image)) {
                    return $image;
                }
            }
        }

        return null;
    }

    /** Ô màu cho storefront: ['Màu sắc' => ['Đen' => '#111827', ...]] (chỉ thuộc tính kiểu màu, mã hợp lệ). */
    public static function swatches(mixed $config): array
    {
        $out = [];

        foreach (self::attributes($config) as $attr) {
            if ($attr['display_type'] !== 'color' || $attr['name'] === '') {
                continue;
            }

            foreach ($attr['values'] as $value) {
                $hex = self::lookup($attr['colors'], $value);

                if (self::isHexColor($hex)) {
                    $out[$attr['name']][$value] = $hex;
                }
            }
        }

        return $out;
    }

    /** Giá trị chọn sẵn hợp lệ: ['Màu sắc' => 'Đen', ...] */
    public static function defaults(mixed $config): array
    {
        $out = [];

        foreach (self::variantAttributes($config) as $attr) {
            if ($attr['default_value'] === null) {
                continue;
            }

            foreach ($attr['values'] as $value) {
                if (mb_strtolower($value) === mb_strtolower($attr['default_value'])) {
                    $out[$attr['name']] = $value;
                }
            }
        }

        return $out;
    }

    /** Biến thể có khớp toàn bộ giá trị chọn sẵn không (không có giá trị chọn sẵn => false). */
    public static function matchesDefaults(mixed $config, array $variantValues): bool
    {
        $defaults = self::defaults($config);

        if ($defaults === []) {
            return false;
        }

        foreach ($defaults as $name => $value) {
            if (mb_strtolower((string) ($variantValues[$name] ?? '')) !== mb_strtolower($value)) {
                return false;
            }
        }

        return true;
    }

    /** attribute_values của một dòng biến thể, luôn trả về array. */
    public static function valuesOf(array $variant): array
    {
        $values = $variant['attribute_values'] ?? [];

        if (is_string($values)) {
            $values = json_decode($values, true) ?: [];
        }

        return is_array($values) ? $values : [];
    }

    /** Tất cả tổ hợp: [['Màu sắc'=>'Đen','Dung lượng'=>'128GB'], ...] */
    public static function combinations(mixed $config): array
    {
        $attrs = self::variantAttributes($config);

        if ($attrs === []) {
            return [];
        }

        $combos = [[]];

        foreach ($attrs as $attr) {
            $next = [];
            foreach ($combos as $combo) {
                foreach ($attr['values'] as $value) {
                    $next[] = $combo + [$attr['name'] => $value];
                }
            }
            $combos = $next;
        }

        return $combos;
    }

    public static function signature(array $values): string
    {
        ksort($values);

        return json_encode($values, JSON_UNESCAPED_UNICODE);
    }

    /** Key các biến thể có tổ hợp không còn nằm trong cấu hình thuộc tính. */
    public static function staleKeys(mixed $config, array $current): array
    {
        $valid = array_flip(array_map([self::class, 'signature'], self::combinations($config)));
        $stale = [];

        foreach ($current as $key => $item) {
            $values = self::valuesOf((array) $item);

            if ($values !== [] && ! isset($valid[self::signature($values)])) {
                $stale[] = $key;
            }
        }

        return $stale;
    }

    /**
     * Thêm biến thể còn thiếu, GIỮ NGUYÊN biến thể đã có (không ghi đè giá/ảnh/kho).
     * Biến thể lỗi thời (giá trị thuộc tính đã bị xóa):
     *   - đang tạo mới  => xóa khỏi danh sách
     *   - đang chỉnh sửa => chuyển "Ngừng kinh doanh" (database không cho xóa biến thể đã có đơn)
     *
     * @return array{0: array, 1: int, 2: int} [state mới, số biến thể thêm, số biến thể lỗi thời]
     */
    public static function build(mixed $config, array $current, string $productSku, bool $removeStale): array
    {
        $result = $current;
        $stale = self::staleKeys($config, $current);

        foreach ($stale as $key) {
            if ($removeStale) {
                unset($result[$key]);
            } else {
                $result[$key]['status'] = 'inactive';
            }
        }

        $existing = [];
        foreach ($result as $item) {
            $values = self::valuesOf((array) $item);
            if ($values !== []) {
                $existing[self::signature($values)] = true;
            }
        }

        $taken = collect($result)->pluck('sku')->filter()->values()->all();
        $added = 0;

        foreach (self::combinations($config) as $combo) {
            if (isset($existing[self::signature($combo)])) {
                continue;
            }

            $sku = Sku::forVariant($productSku, array_values($combo), $taken);
            $taken[] = $sku;

            $result[(string) Str::uuid()] = [
                'variant_name' => implode(' / ', $combo),
                'attribute_values' => $combo,
                'sku' => $sku,
                'price' => null,
                'sale_price' => null,
                'stock' => 0,
                'status' => 'active',
                'image' => null,
            ];

            $added++;
        }

        return [$result, $added, count($stale)];
    }

    /**
     * Xem trước kết quả của "Tạo biến thể" mà KHÔNG thay đổi gì.
     *
     * @return array{rows: array, added: int, stale: int, kept: int}
     *   rows[]: ['label' => string, 'sku' => string, 'state' => 'new'|'exists'|'stale']
     */
    public static function preview(mixed $config, array $current, string $productSku, bool $removeStale): array
    {
        [$state, $added, $staleCount] = self::build($config, $current, $productSku, $removeStale);
        $stale = array_flip(self::staleKeys($config, $current));

        $rows = [];

        foreach ($state as $key => $item) {
            if (! isset($current[$key])) {
                $rows[] = ['label' => (string) ($item['variant_name'] ?? ''), 'sku' => (string) ($item['sku'] ?? ''), 'state' => 'new'];
            }
        }

        $kept = 0;
        foreach ($current as $key => $item) {
            $item = (array) $item;

            if (isset($stale[$key])) {
                $rows[] = ['label' => (string) ($item['variant_name'] ?? ''), 'sku' => (string) ($item['sku'] ?? ''), 'state' => 'stale'];
            } elseif (self::valuesOf($item) !== []) {
                $rows[] = ['label' => (string) ($item['variant_name'] ?? ''), 'sku' => (string) ($item['sku'] ?? ''), 'state' => 'exists'];
                $kept++;
            }
        }

        return ['rows' => $rows, 'added' => $added, 'stale' => $staleCount, 'kept' => $kept];
    }

    /** Tóm tắt các dòng biến thể trong form: số lượng, khoảng giá, tồn kho. */
    public static function summary(array $variants): array
    {
        $prices = [];
        $active = 0;
        $stock = 0;

        foreach ($variants as $variant) {
            $price = Money::parse($variant['price'] ?? null);

            if ($price !== null) {
                $prices[] = $price;
            }

            if (($variant['status'] ?? 'active') === 'active') {
                $active++;
            }

            $stock += (int) ($variant['stock'] ?? 0);
        }

        return [
            'total' => count($variants),
            'active' => $active,
            'min' => $prices ? min($prices) : null,
            'max' => $prices ? max($prices) : null,
            'stock' => $stock,
        ];
    }
}
