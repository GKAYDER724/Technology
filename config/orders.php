<?php

return [

    /*
    | Số ngày sau khi bàn giao vận chuyển (shipping) mà khách vẫn chưa bấm
    | "Đã nhận hàng" thì hệ thống tự hoàn tất đơn. Đặt 0 để TẮT tự động hoàn tất.
    */
    'auto_complete_days' => (int) env('ORDER_AUTO_COMPLETE_DAYS', 7),

    /*
    | Đơn vị vận chuyển cho nhân viên chọn khi bấm "Đang giao hàng".
    */
    'carriers' => [
        'Giao Hàng Nhanh (GHN)',
        'Giao Hàng Tiết Kiệm (GHTK)',
        'Viettel Post',
        'J&T Express',
        'Ninja Van',
        'Cửa hàng tự giao',
        'Khác',
    ],

    /*
    | Với đơn vị này, nhân viên không bắt buộc nhập mã vận đơn.
    */
    'self_delivery_carrier' => 'Cửa hàng tự giao',
];
