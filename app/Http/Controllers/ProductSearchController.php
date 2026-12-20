<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductSearchController extends Controller
{
    public function suggestions(Request $request)
    {
        $keyword = trim((string) $request->query('keyword', ''));

        if (mb_strlen($keyword) < 1) {
            return response()->json([
                'success' => true,
                'products' => [],
            ]);
        }

        $products = DB::table('products as p')
            ->leftJoin('product_images as pi', function ($join) {
                $join->on('pi.product_id', '=', 'p.product_id')
                    ->where('pi.is_primary', '=', 1);
            })
            ->where('p.status', 'active')
            ->where('p.name', 'like', '%' . $keyword . '%')
            ->select(
                'p.product_id',
                'p.name',
                'p.base_price',
                'p.sale_price',
                'pi.image'
            )
            ->orderByRaw("
                CASE
                    WHEN p.name LIKE ? THEN 0
                    ELSE 1
                END
            ", [$keyword . '%'])
            ->orderByDesc('p.product_id')
            ->limit(8)
            ->get()
            ->map(function ($product) {
                $image = $product->image;

                if (empty($image)) {
                    $imageUrl = asset('images/no-image.png');
                } elseif (filter_var($image, FILTER_VALIDATE_URL)) {
                    $imageUrl = $image;
                } else {
                    $path = ltrim(str_replace('\\', '/', $image), '/');

                    if (str_starts_with($path, 'storage/')) {
                        $imageUrl = asset($path);
                    } elseif (str_starts_with($path, 'public/')) {
                        $imageUrl = asset('storage/' . substr($path, 7));
                    } else {
                        $imageUrl = asset('storage/' . $path);
                    }
                }

                $basePrice = (float) $product->base_price;
                $salePrice = (float) ($product->sale_price ?? 0);

                $sellingPrice = $salePrice > 0 && $basePrice > 0 && $salePrice < $basePrice
                    ? $salePrice
                    : $basePrice;

                return [
                    'product_id' => $product->product_id,
                    'name' => $product->name,
                    'image' => $imageUrl,
                    'price' => $sellingPrice,
                    'base_price' => $basePrice,
                    'has_discount' => $sellingPrice < $basePrice,
                    'url' => url('/products/' . $product->product_id),
                ];
            });

        return response()->json([
            'success' => true,
            'products' => $products,
        ]);
    }
}
