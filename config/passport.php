<?php

// Phần còn lại lấy từ cấu hình gốc của Passport.
return [
    // Khoá công khai cũ, giữ trong JWKS sau khi đổi khoá để token đã phát vẫn kiểm tra được.
    'previous_public_key' => env('PASSPORT_PREVIOUS_PUBLIC_KEY'),
];
