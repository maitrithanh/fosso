<?php

// IP của reverse proxy, cách nhau bằng dấu phẩy. "*" chỉ dùng khi app không thể bị gọi thẳng từ ngoài.
return ['proxies' => env('TRUSTED_PROXIES')];
