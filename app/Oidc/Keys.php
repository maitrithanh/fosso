<?php

namespace App\Oidc;

use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Laravel\Passport\Passport;
use Throwable;

class Keys
{
    public const PREVIOUS = 'oauth-previous-public.key';

    public static function issuer(): string
    {
        return rtrim(config('app.url'), '/');
    }

    /** @param  array<string, mixed>  $claims */
    public static function sign(array $claims, string $type = 'JWT'): string
    {
        $private = self::read('private', 'oauth-private.key');

        return JWT::encode($claims, $private, 'RS256', self::jwk(self::publicKey())['kid'], ['typ' => $type]);
    }

    /**
     * Khoá đang dùng và khoá vừa thay (nếu có), để token ký trước lúc đổi khoá vẫn kiểm tra được.
     *
     * @return list<array<string, string>>
     */
    public static function jwks(): array
    {
        return array_map(self::jwk(...), self::publicKeys());
    }

    /** Đọc id_token do chính máy chủ này ký. Chấp nhận token hết hạn vì chỉ dùng làm gợi ý lúc đăng xuất. */
    public static function readIdToken(string $token): ?object
    {
        $keys = [];
        foreach (self::publicKeys() as $pem) {
            $keys[self::jwk($pem)['kid']] = new Key($pem, 'RS256');
        }

        try {
            $claims = JWT::decode($token, $keys);
        } catch (ExpiredException $e) {
            $claims = $e->getPayload();
        } catch (Throwable) {
            return null;
        }

        // Access token và logout token cũng ký bằng khoá này nhưng không phải id_token.
        $isIdToken = ($claims->iss ?? null) === self::issuer() && is_string($claims->aud ?? null) && ! isset($claims->events);

        return $isIdToken ? $claims : null;
    }

    public static function publicKey(): string
    {
        return self::read('public', 'oauth-public.key');
    }

    /** @return list<string> */
    private static function publicKeys(): array
    {
        $previous = self::fromEnv('previous_public')
            ?: (is_file($path = Passport::keyPath(self::PREVIOUS)) ? file_get_contents($path) : null);

        return array_values(array_unique(array_filter([self::publicKey(), $previous])));
    }

    private static function read(string $type, string $file): string
    {
        return self::fromEnv($type) ?: file_get_contents(Passport::keyPath($file));
    }

    private static function fromEnv(string $type): string
    {
        return str_replace('\\n', "\n", config("passport.{$type}_key") ?? '');
    }

    /** @return array<string, string> */
    private static function jwk(string $pem): array
    {
        $rsa = openssl_pkey_get_details(openssl_pkey_get_public($pem))['rsa'];
        $key = ['e' => JWT::urlsafeB64Encode($rsa['e']), 'kty' => 'RSA', 'n' => JWT::urlsafeB64Encode($rsa['n'])];

        // kid theo RFC 7638: đổi khoá thì kid tự đổi.
        return $key + ['alg' => 'RS256', 'use' => 'sig', 'kid' => JWT::urlsafeB64Encode(hash('sha256', json_encode($key), true))];
    }
}
