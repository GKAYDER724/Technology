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
        | 1. HÀM XỬ LÝ ĐƯỜNG DẪN HÌNH ẢNH
        |--------------------------------------------------------------------------
        */

        $resolveProductImage = function ($image) {
            $defaultImage = asset('images/no-image.png');

            // Không có đường dẫn ảnh
            if (empty($image)) {
                return $defaultImage;
            }

            // Ảnh Cloudinary hoặc URL bên ngoài
            // Sử dụng trực tiếp URL lưu trong database
            if (filter_var($image, FILTER_VALIDATE_URL)) {
                return $image;
            }

            // Chuẩn hóa đường dẫn ảnh local
            $path = str_replace('\\', '/', trim($image));
            $path = ltrim($path, '/');

            // Loại bỏ tiền tố storage/ nếu đã có
            if (str_starts_with($path, 'storage/')) {
                $path = substr($path, strlen('storage/'));
            }

            // Kiểm tra ảnh trong storage/app/public
            if (Storage::disk('public')->exists($path)) {
                return asset('storage/' . $path);
            }

            // Kiểm tra ảnh trong thư mục public
            if (file_exists(public_path($path))) {
                return asset($path);
            }

            // Kiểm tra ảnh trong public/storage
            if (file_exists(public_path('storage/' . $path))) {
                return asset('storage/' . $path);
            }

            // Không tìm thấy ảnh
            return $defaultImage;
        };


        /*
        |--------------------------------------------------------------------------
        | 2. LẤY DANH MỤC ĐANG HOẠT ĐỘNG
        |--------------------------------------------------------------------------
        */

        $categories = DB::table('categories')
            ->where('status', 'active')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | 3. TRUY VẤN ẢNH ĐẠI DIỆN SẢN PHẨM
        |--------------------------------------------------------------------------
        |
        | Ưu tiên:
        | 1. Ảnh Cloudinary.
        | 2. Ảnh local có is_primary = 1.
        | 3. Ảnh mới nhất theo image_id.
        |
        | Sử dụng truy vấn con để tránh nhân bản sản phẩm
        | khi một sản phẩm có nhiều hình ảnh.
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
        | 4. THỐNG KÊ SẢN PHẨM ĐÃ BÁN THÀNH CÔNG
        |--------------------------------------------------------------------------
        |
        | Chỉ tính đơn hàng có trạng thái delivered.
        | Không tạo thêm bảng thống kê bán hàng.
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
        | 5. TRUY VẤN SẢN PHẨM BÁN CHẠY
        |--------------------------------------------------------------------------
        */

        $bestSellingQuery = DB::table('products as p')
            ->joinSub($sales, 'sales', function ($join) {
                $join->on('p.product_id', '=', 'sales.product_id');
            })
            ->where('p.status', 'active')
            ->select(
                'p.*',
                'sales.total_sold',
                'sales.total_revenue'
            )
            ->selectSub(clone $productImageQuery, 'product_image')
            ->orderByDesc('sales.total_sold')
            ->orderByDesc('p.product_id');


        /*
        |--------------------------------------------------------------------------
        | 6. PHÂN TRANG SẢN PHẨM TRANG HOME
        |--------------------------------------------------------------------------
        |
        | Mỗi trang hiển thị 8 sản phẩm.
        | Nếu chưa có sản phẩm bán thành công thì hiển thị
        | toàn bộ sản phẩm đang hoạt động theo thứ tự mới nhất.
        |
        */

        if ($bestSellingQuery->exists()) {

            $products = $bestSellingQuery
                ->paginate(8)
                ->withQueryString();

        } else {

            $products = DB::table('products as p')
                ->where('p.status', 'active')
                ->select('p.*')
                ->selectSub(clone $productImageQuery, 'product_image')
                ->orderByDesc('p.product_id')
                ->paginate(8)
                ->withQueryString();
        }


        /*
        |--------------------------------------------------------------------------
        | 7. XỬ LÝ HÌNH ẢNH SẢN PHẨM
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
        | 8. LẤY SẢN PHẨM FLASH SALE
        |--------------------------------------------------------------------------
        |
        | Điều kiện:
        | - Sản phẩm đang hoạt động.
        | - Có giá khuyến mãi.
        | - Giá khuyến mãi nhỏ hơn giá gốc.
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
        | 9. XỬ LÝ HÌNH ẢNH FLASH SALE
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
        | 10. TRẢ DỮ LIỆU VỀ TRANG HOME
        |--------------------------------------------------------------------------
        */

        return view('home', compact(
            'categories',
            'products',
            'flashSaleProducts'
        ));
    }
}
