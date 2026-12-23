<?php

namespace App\Oidc;

use App\Models\AuditLog;
use App\Models\LoginSession;
use Illuminate\Support\Facades\Auth;
use Laravel\Passport\Bridge\AuthCodeRepository as PassportAuthCodeRepository;
use Laravel\Passport\Passport;
use League\OAuth2\Server\Entities\AuthCodeEntityInterface;

/** Giữ lại nonce, phiên và lúc nhập mật khẩu để đưa vào id_token khi đổi mã; ghi nhận app đã đăng nhập. */
class AuthCodeRepository extends PassportAuthCodeRepository
{
    public function persistNewAuthCode(AuthCodeEntityInterface $authCodeEntity): void
    {
        parent::persistNewAuthCode($authCodeEntity);

        $nonce = request()->query('nonce');
        $clientId = $authCodeEntity->getClient()->getIdentifier();

        Passport::authCode()->newQuery()->whereKey($authCodeEntity->getIdentifier())->update([
            'nonce' => is_string($nonce) ? $nonce : null,
            'auth_time' => session('auth_time'),
            'sid' => session('sid'),
        ]);

        LoginSession::find(session('sid'))?->clients()->syncWithoutDetaching([$clientId]);
        AuditLog::record('app_login', Auth::guard('web')->user(), clientId: $clientId);
    }
}
