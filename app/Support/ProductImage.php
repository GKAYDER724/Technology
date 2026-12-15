<?php
namespace App\Support;

use Illuminate\Support\Facades\Storage;

class ProductImage
{
    public static function fallback(): string
    {
        return asset('images/no-image.svg');
    }

    public static function resolve(?string $image): string
    {
        $image = trim((string) $image);

        if ($image === '') {
            return self::fallback();
        }

        // Giữ nguyên URL Cloudinary và các URL ảnh bên ngoài.
        if (preg_match('~^(https?:)?//~i', $image)) {
            return $image;
        }

        // Chuẩn hóa đường dẫn ảnh local.
        $path = str_replace('\\', '/', $image);
        $path = ltrim($path, '/');
        $path = preg_replace('~^(public/)?storage/~i', '', $path);

        // Ảnh nằm trong storage/app/public.
        if (Storage::disk('public')->exists($path)) {
            return asset('storage/' . $path);
        }

        // Ảnh nằm trực tiếp trong thư mục public.
        if (is_file(public_path($path))) {
            return asset($path);
        }

        // Ảnh nằm trong public/storage.
        if (is_file(public_path('storage/' . $path))) {
            return asset('storage/' . $path);
        }

        return self::fallback();
    }
}
