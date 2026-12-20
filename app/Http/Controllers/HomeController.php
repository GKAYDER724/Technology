<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    public function index()
    {
        /*
        |--------------------------------------------------------------------------
        | 1. HÀM XỬ LÝ ĐƯỜNG DẪN ẢNH
        |--------------------------------------------------------------------------
        */

        $resolveProductImage = function ($image) {
            $defaultImage = asset('images/no-image.png');

            if (empty($image)) {
                return $defaultImage;
            }

            // Ưu tiên URL Cloudinary hoặc URL ảnh đầy đủ.
            if (filter_var($image, FILTER_VALIDATE_URL)) {
                return $image;
            }

            // Chuẩn hóa đường dẫn.
            $path = str_replace('\\', '/', trim($image));
            $path = ltrim($path, '/');

            // Bỏ tiền tố storage/ nếu đã có.
            if (str_starts_with($path, 'storage/')) {
                $path = substr($path, 8);
            }

            // Bỏ tiền tố public/ nếu có.
            if (str_starts_with($path, 'public/')) {
                $path = substr($path, 7);
            }

            // Kiểm tra storage/app/public.
            if (Storage::disk('public')->exists($path)) {
                return asset('storage/' . $path);
            }

            // Kiểm tra trực tiếp trong public.
            if (file_exists(public_path($path))) {
                return asset($path);
            }

            // Kiểm tra public/storage.
            if (file_exists(public_path('storage/' . $path))) {
                return asset('storage/' . $path);
            }

            return $defaultImage;
        };


        /*
        |--------------------------------------------------------------------------
        | 2. DANH MỤC ĐANG HOẠT ĐỘNG
        |--------------------------------------------------------------------------
        */

        $categories = DB::table('categories')
            ->where('status', 'active')
            ->orderBy('category_id')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | 3. TRUY VẤN ẢNH SẢN PHẨM
        |--------------------------------------------------------------------------
        |
        | Thứ tự ưu tiên:
        | - Ảnh Cloudinary.
        | - Ảnh chính is_primary = 1.
        | - image_id mới nhất.
        |
        */

        $productImageQuery = DB::table('product_images as pi')
            ->select('pi.image')
            ->whereColumn('pi.product_id', 'p.product_id')
            ->orderByRaw("
                CASE
                    WHEN pi.image LIKE '%res.cloudinary.com/%' THEN 1
                    ELSE 0
                END DESC
            ")
            ->orderByDesc('pi.is_primary')
            ->orderByDesc('pi.image_id')
            ->limit(1);


        /*
        |--------------------------------------------------------------------------
        | 4. THỐNG KÊ SẢN PHẨM ĐÃ BÁN
        |--------------------------------------------------------------------------
        |
        | Chỉ tính đơn hàng đã giao thành công.
        | Không loại bỏ sản phẩm chưa có đơn hàng.
        |
        */

        $sales = DB::table('order_items as oi')
            ->join('orders as o', 'oi.order_id', '=', 'o.order_id')
            ->where('o.status', 'delivered')
            ->select(
                'oi.product_id',
                DB::raw('SUM(oi.quantity) AS total_sold'),
                DB::raw('SUM(oi.quantity * oi.unit_price) AS total_revenue')
            )
            ->groupBy('oi.product_id');


        /*
        |--------------------------------------------------------------------------
        | 5. LẤY TOÀN BỘ SẢN PHẨM ĐANG KINH DOANH
        |--------------------------------------------------------------------------
        |
        | LEFT JOIN giúp sản phẩm chưa có đơn hàng vẫn được hiển thị.
        | COALESCE chuyển số lượng bán NULL thành 0.
        | Ưu tiên sản phẩm bán được nhiều trước.
        | Mỗi trang hiển thị 8 sản phẩm.
        |
        */


        $products = DB::table('products as p')
            ->leftJoinSub($sales, 'sales', function ($join) {
                $join->on('p.product_id', '=', 'sales.product_id');
            })
            ->where('p.status', 'active')
            ->select(
                'p.*',
                DB::raw('COALESCE(sales.total_sold, 0) AS total_sold'),
                DB::raw('COALESCE(sales.total_revenue, 0) AS total_revenue')
            )
            ->selectSub(clone $productImageQuery, 'product_image')
            ->selectSub(function ($query) {
                $query->from('product_variants as pv')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('pv.product_id', 'p.product_id')
                    ->where('pv.status', 'active');
            }, 'active_variants_count')
            ->orderByRaw('COALESCE(sales.total_sold, 0) DESC')
            ->orderByDesc('p.product_id')
            ->paginate(8)
            ->withQueryString();



        /*
        |--------------------------------------------------------------------------
        | 6. XỬ LÝ ẢNH SẢN PHẨM TRANG CHỦ
        |--------------------------------------------------------------------------
        */

        $products->through(function ($product) use ($resolveProductImage) {
            $product->image_url = $resolveProductImage(
                $product->product_image
            );

            return $product;
        });


        /*
        |--------------------------------------------------------------------------
        | 7. LẤY SẢN PHẨM FLASH SALE
        |--------------------------------------------------------------------------
        |
        | Điều kiện:
        | - Sản phẩm đang kinh doanh.
        | - Có giá khuyến mãi lớn hơn 0.
        | - Giá gốc lớn hơn 0.
        | - Giá khuyến mãi thấp hơn giá gốc.
        |
        */

        $flashSaleProducts = DB::table('products as p')
            ->where('p.status', 'active')
            ->whereNotNull('p.sale_price')
            ->where('p.sale_price', '>', 0)
            ->where('p.base_price', '>', 0)
            ->whereColumn('p.sale_price', '<', 'p.base_price')
            ->select('p.*')
            ->selectSub(clone $productImageQuery, 'product_image')
            ->orderBy('p.sale_price', 'asc')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | 8. XỬ LÝ ẢNH FLASH SALE
        |--------------------------------------------------------------------------
        */

        $flashSaleProducts->transform(function ($product) use ($resolveProductImage) {
            $product->image_url = $resolveProductImage(
                $product->product_image
            );

            return $product;
        });


        /*
        |--------------------------------------------------------------------------
        | 9. TRẢ DỮ LIỆU VỀ TRANG CHỦ
        |--------------------------------------------------------------------------
        */

        return view('home', compact(
            'categories',
            'products',
            'flashSaleProducts'
        ));
    }
}
