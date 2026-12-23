<?php

namespace App\Sso;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/** Địa chỉ của app: bắt buộc HTTPS, trừ máy của lập trình viên. */
class SafeUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $parts = is_string($value) && Str::isUrl($value, ['http', 'https']) ? parse_url($value) : false;

        if (! $parts || isset($parts['fragment']) || isset($parts['user']) || str_contains($value, '*')) {
            $fail('Hãy nhập địa chỉ đầy đủ, không có dấu # hoặc *.');

            return;
        }

        $local = in_array($parts['host'], ['localhost', '127.0.0.1'], true) || str_ends_with($parts['host'], '.localhost');

        if ($parts['scheme'] !== 'https' && ! $local) {
            $fail('Địa chỉ phải dùng https://, trừ localhost.');
        }
    }
}
