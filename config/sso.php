<?php

return [
    // Cho phép tự đăng ký. Tắt thì chỉ quản trị viên tạo được tài khoản.
    'registration' => (bool) env('SSO_REGISTRATION', true),

    // Số ngày giữ nhật ký hoạt động.
    'audit_days' => (int) env('SSO_AUDIT_DAYS', 180),
];
