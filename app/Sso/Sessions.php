<?php

namespace App\Sso;

use App\Jobs\SendBackchannelLogout;
use App\Models\Client;
use App\Models\LoginSession;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;

/** Kết thúc phiên đăng nhập và báo cho các app liên quan. */
class Sessions
{
    /**
     * ponytail: refresh token của app không gắn với từng phiên nên không bị thu hồi ở đây,
     * chỉ bị thu hồi khi đăng xuất mọi nơi. Cần chặt hơn thì lưu sid theo access token.
     */
    public static function end(LoginSession $session): void
    {
        $session->clients->each(fn (Client $client) => self::notify($client, $session));
        $session->delete();
    }

    /** Đăng xuất mọi nơi và thu hồi mọi token. $exceptSid giữ lại trình duyệt đang dùng. */
    public static function endAll(User $user, ?string $exceptSid = null): void
    {
        $user->loginSessions()->with('clients')->get()
            ->reject(fn (LoginSession $session) => $session->id === $exceptSid)
            ->each(self::end(...));

        self::revokeTokens($user);
        self::forgetRemembered($user);
    }

    /** Ngắt một app khỏi tài khoản. */
    public static function disconnect(User $user, Client $client): void
    {
        foreach ($user->loginSessions()->whereRelation('clients', 'oauth_clients.id', $client->id)->get() as $session) {
            self::notify($client, $session);
            $session->clients()->detach($client->id);
        }

        self::revokeTokens($user, $client);
    }

    /** Vô hiệu cookie "ghi nhớ đăng nhập" trên mọi thiết bị. */
    public static function forgetRemembered(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
    }

    public static function revokeTokens(?User $user, ?Client $client = null): void
    {
        $scope = fn ($query) => $query->where('revoked', false)
            ->when($user, fn ($query) => $query->where('user_id', $user->id))
            ->when($client, fn ($query) => $query->where('client_id', $client->id));

        $scope(Passport::authCode()->newQuery())->update(['revoked' => true]);
        // Refresh token không có user_id, phải đi qua access token (kể cả access token đã hết hạn).
        Passport::refreshToken()->newQuery()->where('revoked', false)
            ->whereIn('access_token_id', Passport::token()->newQuery()
                ->when($user, fn ($query) => $query->where('user_id', $user->id))
                ->when($client, fn ($query) => $query->where('client_id', $client->id))
                ->select('id'))
            ->update(['revoked' => true]);
        $scope(Passport::token()->newQuery())->update(['revoked' => true]);
    }

    private static function notify(Client $client, LoginSession $session): void
    {
        if ($client->backchannel_logout_uri && ! $client->revoked) {
            SendBackchannelLogout::dispatch($client->backchannel_logout_uri, $client->id, (string) $session->user_id, $session->id)->afterCommit();
        }
    }
}
