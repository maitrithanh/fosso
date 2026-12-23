<?php

use Laravel\Fortify\Features;

// Chỉ ghi các khoá khác mặc định; phần còn lại lấy từ cấu hình gốc của Fortify.
return [
    'home' => '/',
    'middleware' => ['web', 'throttle:60,1'],
    'limiters' => ['login' => null, 'two-factor' => 'two-factor'],
    'features' => array_values(array_filter([
        env('SSO_REGISTRATION', true) ? Features::registration() : null,
        Features::resetPasswords(),
        Features::emailVerification(),
        Features::updateProfileInformation(),
        Features::updatePasswords(),
        Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true]),
    ])),
];
