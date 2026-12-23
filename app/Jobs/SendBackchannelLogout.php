<?php

namespace App\Jobs;

use App\Oidc\Keys;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Báo cho app biết phiên đã kết thúc (OpenID Connect Back-Channel Logout 1.0). */
class SendBackchannelLogout implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var int[] */
    public array $backoff = [10, 60, 300, 900];

    public function __construct(public string $url, public string $clientId, public string $sub, public string $sid) {}

    public function handle(): void
    {
        // Ký ngay lúc gửi, vì token chỉ sống 2 phút còn lần thử lại có thể muộn hơn.
        $token = Keys::sign([
            'iss' => Keys::issuer(),
            'aud' => $this->clientId,
            'iat' => time(),
            'exp' => time() + 120,
            'jti' => (string) Str::uuid(),
            'sub' => $this->sub,
            'sid' => $this->sid,
            'events' => ['http://schemas.openid.net/event/backchannel-logout' => (object) []],
        ], 'logout+jwt');

        Http::asForm()->timeout(5)->withoutRedirecting()->post($this->url, ['logout_token' => $token])->throw();
    }
}
