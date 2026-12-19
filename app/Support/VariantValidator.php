<?php

namespace App\Support;

/**
 * Kiểm tra nghiệp vụ toàn form sản phẩm TRƯỚC khi validate/upload ảnh,
 * để lỗi không làm đẩy ảnh rác lên Cloudinary.
 * Đọc trực tiếp state thô của form ($this->data).
 *
 * Quy tắc "đủ điều kiện bán": chỉ sản phẩm ở trạng thái "Đang kinh doanh"
 * mới bắt buộc có ảnh; sản phẩm đang ẩn / ngừng kinh doanh được lưu nháp.
 */
class VariantValidator
{
    /** Bắt buộc có ảnh khi sản phẩm đang kinh doanh. Đổi thành false nếu muốn bỏ. */
    public const REQUIRE_IMAGE = true;

    /** @return string[] danh sách lỗi (rỗng = hợp lệ) */
    public static function validate(array $data): array
    {
        $errors = [];
        $variable = ($data['product_type'] ?? 'simple') === 'variable';
        $selling = ($data['status'] ?? 'active') === 'active';

        // ---------- Thư viện ảnh chung ----------
        $gallery = collect((array) ($data['images'] ?? []));
        $galleryHasImage = self::galleryHasImage($data);
        $primaryCount = $gallery->filter(fn ($i) => ! empty($i['is_primary']))->count();

        if ($primaryCount > 1) {
            $errors[] = "Thư viện ảnh chỉ được chọn 1 ảnh đại diện (đang chọn {$primaryCount}).";
        }

        // ---------- Sản phẩm đơn giản ----------
        if (! $variable) {
            $price = Money::parse($data['base_price'] ?? null);
            $sale = Money::parse($data['sale_price'] ?? null);

            if ($price !== null && $sale !== null && $sale >= $price) {
                $errors[] = 'Giá khuyến mãi phải nhỏ hơn giá gốc.';
            }

            if (self::REQUIRE_IMAGE && $selling && ! $galleryHasImage) {
                $errors[] = 'Sản phẩm đang kinh doanh cần ít nhất 1 ảnh trong thư viện ảnh (hoặc chuyển trạng thái sang "Đang ẩn" để lưu nháp).';
            }

            return $errors;
        }

        // ---------- Thuộc tính ----------
        $config = $data['attribute_config'] ?? [];
        $attrs = VariantMatrix::attributes($config);
        $names = [];

        foreach ($attrs as $i => $attr) {
            $label = $attr['name'] !== '' ? "Thuộc tính \"{$attr['name']}\"" : 'Thuộc tính #' . ($i + 1);

            if ($attr['name'] === '') {
                $errors[] = "{$label} chưa có tên.";
            } elseif (isset($names[mb_strtolower($attr['name'])])) {
                $errors[] = "Tên thuộc tính \"{$attr['name']}\" bị trùng.";
            }

            $names[mb_strtolower($attr['name'])] = true;

            if ($attr['values'] === []) {
                $errors[] = "{$label} chưa có giá trị nào.";
            }
        }

        // Sản phẩm cũ (tạo trước khi có thuộc tính) không bị ép phải có thuộc tính.
        if (! self::isLegacy($data) && VariantMatrix::variantAttributes($config) === []) {
            $errors[] = 'Cần ít nhất 1 thuộc tính (có giá trị) được bật "Dùng để tạo biến thể".';
        }

        $comboCount = count(VariantMatrix::combinations($config));
        if ($comboCount > VariantMatrix::MAX_COMBINATIONS) {
            $errors[] = "Các thuộc tính tạo ra {$comboCount} tổ hợp, vượt giới hạn " . VariantMatrix::MAX_COMBINATIONS . '. Hãy bớt giá trị.';
        }

        $splitAttrs = array_values(array_filter($attrs, fn ($a) => $a['split_images']));
        if (count($splitAttrs) > 1) {
            $errors[] = 'Chỉ được gán ảnh theo MỘT thuộc tính (ví dụ Màu sắc).';
        }
        foreach ($splitAttrs as $attr) {
            if (! $attr['use_for_variants']) {
                $errors[] = "Thuộc tính \"{$attr['name']}\" gán ảnh thì phải bật \"Dùng để tạo biến thể\".";
            }
        }

        // ---------- Biến thể ----------
        $variants = collect((array) ($data['variants'] ?? []))->values();

        if ($variants->isEmpty()) {
            $errors[] = 'Sản phẩm có biến thể cần ít nhất 1 biến thể. Hãy bấm "Tạo biến thể từ thuộc tính".';
        }

        $validSignatures = array_flip(array_map([VariantMatrix::class, 'signature'], VariantMatrix::combinations($config)));
        $skuSeen = [];
        $signatureSeen = [];

        foreach ($variants as $i => $variant) {
            $name = trim((string) ($variant['variant_name'] ?? '')) ?: 'Biến thể #' . ($i + 1);
            $label = "Biến thể \"{$name}\"";
            $active = ($variant['status'] ?? 'active') === 'active';

            $price = Money::parse($variant['price'] ?? null);
            $sale = Money::parse($variant['sale_price'] ?? null);

            if ($price === null || $price < 1) {
                $errors[] = "{$label}: chưa nhập giá gốc hợp lệ.";
            } elseif ($sale !== null && $sale >= $price) {
                $errors[] = "{$label}: giá khuyến mãi phải nhỏ hơn giá gốc.";
            }

            $sku = mb_strtolower(trim((string) ($variant['sku'] ?? '')));
            if ($sku === '') {
                $errors[] = "{$label}: chưa có mã SKU.";
            } elseif (isset($skuSeen[$sku])) {
                $errors[] = "{$label}: mã SKU \"" . $variant['sku'] . '" bị trùng với biến thể khác.';
            }
            $skuSeen[$sku] = true;

            $values = VariantMatrix::valuesOf((array) $variant);
            if ($values !== []) {
                $signature = VariantMatrix::signature($values);

                if (isset($signatureSeen[$signature])) {
                    $errors[] = "{$label}: trùng tổ hợp thuộc tính với một biến thể khác.";
                }
                $signatureSeen[$signature] = true;

                if ($active && ! isset($validSignatures[$signature])) {
                    $errors[] = "{$label}: dùng giá trị thuộc tính không còn tồn tại. Hãy thêm lại giá trị đó hoặc chuyển biến thể sang \"Ngừng kinh doanh\".";
                }
            }
        }

        $activeVariants = $variants->filter(fn ($v) => ($v['status'] ?? 'active') === 'active');

        if ($selling && $variants->isNotEmpty() && $activeVariants->isEmpty()) {
            $errors[] = 'Sản phẩm đang kinh doanh phải có ít nhất 1 biến thể "Đang kinh doanh".';
        }

        // ---------- Biến thể chọn sẵn ----------
        $defaults = VariantMatrix::defaults($config);
        if ($defaults !== [] && $activeVariants->isNotEmpty()) {
            $hit = $activeVariants->contains(
                fn ($v) => VariantMatrix::matchesDefaults($config, VariantMatrix::valuesOf((array) $v))
            );

            if (! $hit) {
                $text = collect($defaults)->map(fn ($v, $k) => "{$k}: {$v}")->implode(', ');
                $errors[] = "Không có biến thể đang bán nào khớp giá trị chọn sẵn ({$text}). Hãy đổi giá trị chọn sẵn hoặc bật bán biến thể đó.";
            }
        }

        // ---------- Ảnh ----------
        if ($selling) {
            if (self::REQUIRE_IMAGE && ! self::anyImage($data, $attrs, $variants)) {
                $errors[] = 'Sản phẩm đang kinh doanh cần ít nhất 1 ảnh (thư viện ảnh hoặc ảnh biến thể), hoặc chuyển trạng thái sang "Đang ẩn" để lưu nháp.';
            }
        }

        return $errors;
    }

    /**
     * Danh sách kiểm tra "đủ điều kiện bán" hiển thị trực tiếp trên form.
     *
     * @return array<int, array{label: string, ok: bool, required: bool}>
     */
    public static function checklist(array $data): array
    {
        $items = [];
        $add = function (string $label, bool $ok, bool $required = true) use (&$items): void {
            $items[] = ['label' => $label, 'ok' => $ok, 'required' => $required];
        };

        $variable = ($data['product_type'] ?? 'simple') === 'variable';

        $add('Đã nhập tên và mã SKU', filled(trim((string) ($data['name'] ?? ''))) && filled(trim((string) ($data['sku'] ?? ''))));
        $add('Đã chọn danh mục', filled($data['category_id'] ?? null));

        if (! $variable) {
            $price = Money::parse($data['base_price'] ?? null);
            $sale = Money::parse($data['sale_price'] ?? null);

            $add('Đã nhập giá gốc hợp lệ', $price !== null && $price >= 1);
            $add('Giá khuyến mãi nhỏ hơn giá gốc', $sale === null || ($price !== null && $sale < $price));
            $add('Có ít nhất 1 ảnh trong thư viện', self::galleryHasImage($data));
        } else {
            $config = $data['attribute_config'] ?? [];
            $attrs = VariantMatrix::attributes($config);
            $variants = collect((array) ($data['variants'] ?? []))->values();
            $active = $variants->filter(fn ($v) => ($v['status'] ?? 'active') === 'active');

            $legacy = self::isLegacy($data);
            $add(
                $legacy ? 'Thuộc tính biến thể (sản phẩm cũ, chưa gắn thuộc tính — không bắt buộc)' : 'Đã khai báo thuộc tính dùng để tạo biến thể',
                $legacy || VariantMatrix::variantAttributes($config) !== []
            );
            $add('Đã tạo biến thể', $variants->isNotEmpty());
            $add('Có ít nhất 1 biến thể đang bán', $active->isNotEmpty());

            $pricesOk = $active->isNotEmpty() && $active->every(function ($v) {
                $price = Money::parse($v['price'] ?? null);
                $sale = Money::parse($v['sale_price'] ?? null);

                return $price !== null && $price >= 1 && ($sale === null || $sale < $price);
            });
            $add('Mọi biến thể đang bán có giá hợp lệ', $pricesOk);

            $split = collect($attrs)->first(fn ($a) => $a['split_images'] && $a['use_for_variants']);
            if ($split) {
                $missing = self::missingImageValues($split, $active);
                $add(
                    "Mỗi {$split['name']} đang bán đều có ảnh" . ($missing ? ' (thiếu: ' . implode(', ', $missing) . ')' : ''),
                    $missing === []
                );
            }

            if (VariantMatrix::defaults($config) !== []) {
                $add('Biến thể chọn sẵn đang được bán', $active->contains(
                    fn ($v) => VariantMatrix::matchesDefaults($config, VariantMatrix::valuesOf((array) $v))
                ));
            }

            $add('Có ít nhất 1 ảnh (thư viện hoặc biến thể)', self::anyImage($data, $attrs, $variants));
        }

        $add('Có mô tả sản phẩm (khuyến nghị)', mb_strlen(self::plainText($data['description'] ?? null)) >= 20, false);

        return $items;
    }

    /**
     * Sản phẩm có biến thể được tạo từ phiên bản cũ: biến thể chưa có attribute_values
     * và sản phẩm chưa có attribute_config. Vẫn cho sửa giá/kho/ảnh bình thường.
     */
    public static function isLegacy(array $data): bool
    {
        if (($data['product_type'] ?? 'simple') !== 'variable') {
            return false;
        }

        $variants = collect((array) ($data['variants'] ?? []));

        return $variants->isNotEmpty()
            && VariantMatrix::variantAttributes($data['attribute_config'] ?? []) === []
            && $variants->every(fn ($v) => VariantMatrix::valuesOf((array) $v) === []);
    }

    // ------------------------------------------------------------------

    /**
     * Lấy chữ thuần từ ô mô tả. RichEditor có thể trả về chuỗi HTML (đã lưu trong database)
     * hoặc mảng JSON kiểu TipTap (đang soạn trên form).
     */
    private static function plainText(mixed $value): string
    {
        if (is_string($value)) {
            return trim(strip_tags($value));
        }

        if (! is_array($value)) {
            return '';
        }

        $text = '';

        array_walk_recursive($value, function ($item, $key) use (&$text): void {
            if ($key === 'text' && is_string($item)) {
                $text .= $item . ' ';
            }
        });

        return trim($text);
    }

    private static function galleryHasImage(array $data): bool
    {
        return collect((array) ($data['images'] ?? []))->contains(fn ($i) => self::hasFile($i['image'] ?? null));
    }

    private static function anyImage(array $data, array $attrs, $variants): bool
    {
        if (self::galleryHasImage($data)) {
            return true;
        }

        $split = collect($attrs)->first(fn ($a) => $a['split_images'] && $a['use_for_variants']);

        foreach ($split['images'] ?? [] as $images) {
            if (self::hasFile($images)) {
                return true;
            }
        }

        return $variants->contains(fn ($v) => self::hasFile($v['image'] ?? null));
    }

    /** Giá trị (đang có biến thể bán) của thuộc tính chia ảnh mà chưa có ảnh nào. */
    private static function missingImageValues(array $split, $activeVariants): array
    {
        $missing = [];

        foreach ($split['values'] as $value) {
            if (self::hasFile(VariantMatrix::lookup($split['images'], $value))) {
                continue;
            }

            $sellers = $activeVariants->filter(
                fn ($v) => mb_strtolower((string) (VariantMatrix::valuesOf((array) $v)[$split['name']] ?? '')) === mb_strtolower($value)
            );

            if ($sellers->isEmpty() || $sellers->every(fn ($v) => self::hasFile($v['image'] ?? null))) {
                continue;
            }

            $missing[] = $value;
        }

        return $missing;
    }

    /** State của FileUpload có file hay không (url, hoặc file đang upload dở). */
    public static function hasFile(mixed $state): bool
    {
        if (is_array($state)) {
            foreach ($state as $item) {
                if (filled($item)) {
                    return true;
                }
            }

            return false;
        }

        return filled($state);
    }
}