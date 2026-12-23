<?php

namespace App\Oidc;

use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\ResponseTypes\BearerTokenResponse;

/** Thêm id_token vào phản hồi khi app đổi mã lấy token với scope `openid`. */
class IdTokenResponse extends BearerTokenResponse
{
    protected function getExtraParams(AccessTokenEntityInterface $accessToken): array
    {
        $scopes = array_map(fn (ScopeEntityInterface $scope) => $scope->getIdentifier(), $accessToken->getScopes());

        if (request()->input('grant_type') !== 'authorization_code' || ! in_array('openid', $scopes, true)) {
            return [];
        }

        // Mã đã được máy chủ OAuth kiểm tra xong ở bước trước, ở đây chỉ đọc lại id của nó.
        $code = json_decode($this->decrypt(request()->input('code')));
        $saved = Passport::authCode()->newQuery()->findOrFail($code->auth_code_id);

        return ['id_token' => Keys::sign([
            'iss' => Keys::issuer(),
            'aud' => $accessToken->getClient()->getIdentifier(),
            // jti không trùng access token nào, nên gửi nhầm id_token làm bearer token sẽ bị từ chối 401.
            'jti' => (string) Str::uuid(),
            'iat' => time(),
            'exp' => $accessToken->getExpiryDateTime()->getTimestamp(),
            ...User::findOrFail($accessToken->getUserIdentifier())->claims($scopes),
            ...array_filter($saved->only('nonce', 'auth_time', 'sid'), fn ($value) => $value !== null),
        ])];
    }
}
