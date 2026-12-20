<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AccountController
{
    /**
     * Xem hồ sơ cá nhân và sổ địa chỉ.
     */
    public function profile(Request $request)
    {
        $user = $request->user();

        $addresses = UserAddress::where('user_id', $user->user_id)
            ->orderByDesc('is_default')
            ->orderByDesc('address_id')
            ->get();

        // Tổng số đơn đã mua, không tính đơn đã hủy.
        $totalOrders = DB::table('orders')
            ->where('user_id', $user->user_id)
            ->where('status', '!=', 'cancelled')
            ->count();

        // Tổng số đơn đang xử lý.
        $processingOrders = DB::table('orders')
            ->where('user_id', $user->user_id)
            ->whereIn('status', [
                'pending',
                'processing',
                'confirmed',
                'shipping',
            ])
            ->count();

        // Tổng số đánh giá sản phẩm khách hàng đã gửi.
        // Bao gồm cả đánh giá đang chờ duyệt.
        $totalReviews = DB::table('reviews')
            ->where('user_id', $user->user_id)
            ->count();

        return view('account.profile', [
            'user' => $user,
            'cartCount' => 0,
            'addresses' => $addresses,
            'totalOrders' => $totalOrders,
            'processingOrders' => $processingOrders,
            'totalReviews' => $totalReviews,
        ]);
    }

    /**
     * Cập nhật hồ sơ cá nhân.
     */
    public function update(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('update', $user);

        $request->merge([
            'fullname' => trim((string) $request->input('fullname', '')),
            'phone' => trim((string) $request->input('phone', '')),
        ]);

        $validated = $request->validate([
            'fullname' => [
                'required',
                'string',
                'max:120',
                'regex:/^[\p{L}\p{M}]+(?:[[:space:]][\p{L}\p{M}]+)*$/u',
            ],

            'phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^[0-9]{10,11}$/',
            ],

            // Ngày sinh không bắt buộc.
            'date_of_birth' => [
                'nullable',
                'date',
                'before_or_equal:today',
            ],

            'gender' => [
                'nullable',
                'in:male,female,other',
            ],
        ], [
            'fullname.required' => 'Vui lòng nhập họ và tên.',
            'fullname.max' => 'Họ và tên không được vượt quá 120 ký tự.',
            'fullname.regex' => 'Họ tên chỉ được chứa chữ cái và khoảng trắng.',

            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
            'phone.regex' => 'Số điện thoại phải gồm 10–11 chữ số, không chứa chữ cái hoặc ký tự đặc biệt.',

            'date_of_birth.date' => 'Ngày sinh không hợp lệ.',
            'date_of_birth.before_or_equal' => 'Ngày sinh không được ở tương lai.',

            'gender.in' => 'Giới tính không hợp lệ.',
        ]);

        $user->update($validated);

        return redirect()
            ->route('account.profile')
            ->with('success', 'Cập nhật hồ sơ thành công.');
    }

    /**
     * Thêm địa chỉ giao hàng.
     */
    public function storeAddress(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'receiver_name' => [
                'required',
                'string',
                'max:120',
            ],

            'receiver_phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^[0-9]{10,11}$/',
            ],

            'province_city' => [
                'required',
                'string',
                'max:120',
            ],

            'ward' => [
                'required',
                'string',
                'max:120',
            ],

            'address_detail' => [
                'required',
                'string',
                'max:500',
            ],

            'is_default' => [
                'nullable',
                'boolean',
            ],
        ], [
            'receiver_name.required' => 'Vui lòng nhập họ tên người nhận.',
            'receiver_name.max' => 'Tên người nhận không được vượt quá 120 ký tự.',

            'receiver_phone.required' => 'Vui lòng nhập số điện thoại người nhận.',
            'receiver_phone.regex' => 'Số điện thoại phải gồm 10–11 chữ số.',

            'province_city.required' => 'Vui lòng chọn tỉnh/thành phố.',
            'province_city.max' => 'Tên tỉnh/thành phố không hợp lệ.',

            'ward.required' => 'Vui lòng chọn phường/xã.',
            'ward.max' => 'Tên phường/xã không hợp lệ.',

            'address_detail.required' => 'Vui lòng nhập địa chỉ cụ thể.',
            'address_detail.max' => 'Địa chỉ không được vượt quá 500 ký tự.',
        ]);

        $hasAddress = UserAddress::where('user_id', $user->user_id)
            ->exists();

        // Nếu chưa có địa chỉ nào thì địa chỉ đầu tiên tự động mặc định.
        $makeDefault = !$hasAddress || $request->boolean('is_default');

        DB::transaction(function () use ($user, $validated, $makeDefault) {

            if ($makeDefault) {
                UserAddress::where('user_id', $user->user_id)
                    ->update(['is_default' => false]);
            }

            UserAddress::create([
                'user_id' => $user->user_id,
                'receiver_name' => trim($validated['receiver_name']),
                'receiver_phone' => trim($validated['receiver_phone']),
                'province_city' => trim($validated['province_city']),
                'ward' => trim($validated['ward']),
                'address_detail' => trim($validated['address_detail']),
                'is_default' => $makeDefault,
            ]);
        });

        return redirect()
            ->route('account.profile')
            ->with('success', 'Thêm địa chỉ giao hàng thành công.');
    }

    /**
     * Cập nhật địa chỉ giao hàng.
     */
    public function updateAddress(Request $request, $addressId)
    {
        $user = $request->user();

        $address = UserAddress::where('user_id', $user->user_id)
            ->where('address_id', $addressId)
            ->firstOrFail();

        $validated = $request->validate([
            'receiver_name' => [
                'required',
                'string',
                'max:120',
            ],

            'receiver_phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^[0-9]{10,11}$/',
            ],

            'province_city' => [
                'required',
                'string',
                'max:120',
            ],

            'ward' => [
                'required',
                'string',
                'max:120',
            ],

            'address_detail' => [
                'required',
                'string',
                'max:500',
            ],

            'is_default' => [
                'nullable',
                'boolean',
            ],
        ], [
            'receiver_name.required' => 'Vui lòng nhập tên người nhận.',
            'receiver_name.max' => 'Tên người nhận không được vượt quá 120 ký tự.',

            'receiver_phone.required' => 'Vui lòng nhập số điện thoại người nhận.',
            'receiver_phone.regex' => 'Số điện thoại phải gồm 10–11 chữ số.',

            'province_city.required' => 'Vui lòng chọn tỉnh/thành phố.',
            'province_city.max' => 'Tên tỉnh/thành phố không hợp lệ.',

            'ward.required' => 'Vui lòng chọn phường/xã.',
            'ward.max' => 'Tên phường/xã không hợp lệ.',

            'address_detail.required' => 'Vui lòng nhập địa chỉ cụ thể.',
            'address_detail.max' => 'Địa chỉ không được vượt quá 500 ký tự.',
        ]);

        DB::transaction(function () use ($user, $address, $validated, $request) {

            if ($request->boolean('is_default')) {
                UserAddress::where('user_id', $user->user_id)
                    ->update(['is_default' => false]);

                $address->is_default = true;
            }

            $address->receiver_name = trim($validated['receiver_name']);
            $address->receiver_phone = trim($validated['receiver_phone']);
            $address->province_city = trim($validated['province_city']);
            $address->ward = trim($validated['ward']);
            $address->address_detail = trim($validated['address_detail']);

            $address->save();
        });

        return redirect()
            ->route('account.profile')
            ->with('success', 'Cập nhật địa chỉ giao hàng thành công.');
    }

    /**
     * Đặt địa chỉ mặc định.
     */
    public function setDefaultAddress(Request $request, $addressId)
    {
        $user = $request->user();

        $address = UserAddress::where('user_id', $user->user_id)
            ->where('address_id', $addressId)
            ->firstOrFail();

        DB::transaction(function () use ($user, $address) {

            UserAddress::where('user_id', $user->user_id)
                ->update(['is_default' => false]);

            $address->update([
                'is_default' => true,
            ]);
        });

        return redirect()
            ->route('account.profile')
            ->with('success', 'Đã đặt địa chỉ giao hàng mặc định.');
    }

    /**
     * Xóa địa chỉ giao hàng.
     */
    public function destroyAddress(Request $request, $addressId)
    {
        $user = $request->user();

        $address = UserAddress::where('user_id', $user->user_id)
            ->where('address_id', $addressId)
            ->firstOrFail();

        DB::transaction(function () use ($user, $address) {

            $wasDefault = $address->is_default;

            $address->delete();

            // Nếu xóa địa chỉ mặc định, tự chọn địa chỉ còn lại đầu tiên.
            if ($wasDefault) {
                $nextAddress = UserAddress::where('user_id', $user->user_id)
                    ->orderByDesc('address_id')
                    ->first();

                if ($nextAddress) {
                    $nextAddress->update([
                        'is_default' => true,
                    ]);
                }
            }
        });

        return redirect()
            ->route('account.profile')
            ->with('success', 'Đã xóa địa chỉ giao hàng.');
    }

    /**
     * Đổi mật khẩu.
     */
    public function changePassword(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => [
                'required',
                'current_password',
            ],

            'new_password' => [
                'required',
                'string',
                'min:6',
            ],

            'confirm_password' => [
                'required',
                'same:new_password',
            ],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'current_password.current_password' => 'Mật khẩu hiện tại không chính xác.',

            'new_password.required' => 'Vui lòng nhập mật khẩu mới.',
            'new_password.string' => 'Mật khẩu mới không hợp lệ.',
            'new_password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự.',

            'confirm_password.required' => 'Vui lòng xác nhận mật khẩu mới.',
            'confirm_password.same' => 'Mật khẩu xác nhận không khớp.',
        ]);

        $user->password = $validated['new_password'];
        $user->save();

        return redirect()
            ->route('account.profile')
            ->with('password_success', 'Đổi mật khẩu thành công.');
    }
}
