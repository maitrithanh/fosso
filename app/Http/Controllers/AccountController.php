<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Client;
use App\Sso\Sessions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Passport\Passport;

class AccountController extends Controller
{
    public function apps(Request $request): Response
    {
        $user = $request->user();
        // App đã từng đăng nhập và còn token hoặc còn phiên.
        $connected = Passport::token()->newQuery()->where('user_id', $user->id)->where('revoked', false)->distinct()->pluck('client_id')
            ->merge($user->loginSessions()->active()->with('clients')->get()->pluck('clients.*.id')->flatten())
            ->unique();

        return Inertia::render('account/Apps', [
            'apps' => Client::where('revoked', false)
                ->where(fn ($query) => $query->whereNotNull('home_url')->orWhereIn('id', $connected))
                ->orderBy('name')->get()
                ->map(fn (Client $client) => [
                    'id' => $client->id,
                    'name' => $client->name,
                    'homeUrl' => $client->home_url,
                    'connected' => $connected->contains($client->id),
                ]),
        ]);
    }

    public function disconnect(Request $request, Client $client): RedirectResponse
    {
        Sessions::disconnect($request->user(), $client);
        AuditLog::record('app_disconnected', $request->user(), clientId: $client->id);

        return back()->with('success', "Đã ngắt {$client->name}.");
    }

    public function profile(): Response
    {
        return Inertia::render('account/Profile');
    }

    public function security(Request $request): Response
    {
        $user = $request->user();
        $enabled = $user->hasEnabledTwoFactorAuthentication();
        $pending = ! $enabled && $user->two_factor_secret !== null;

        return Inertia::render('account/Security', [
            'twoFactor' => [
                'enabled' => $enabled,
                'qr' => $pending ? $user->twoFactorQrCodeSvg() : null,
                'secret' => $pending ? decrypt($user->two_factor_secret) : null,
            ],
            'sessions' => $user->loginSessions()->active()->with('clients')->latest('last_seen_at')->get()->map->toProps(),
        ]);
    }

    public function destroySession(Request $request, string $session): RedirectResponse
    {
        Sessions::end($request->user()->loginSessions()->findOrFail($session));
        // Không thì trình duyệt đó tự đăng nhập lại bằng cookie "ghi nhớ".
        Sessions::forgetRemembered($request->user());
        AuditLog::record('session_revoked', $request->user());

        return back()->with('success', 'Đã đăng xuất phiên đó.');
    }

    public function destroyOtherSessions(Request $request): RedirectResponse
    {
        Sessions::endAll($request->user(), exceptSid: $request->session()->get('sid'));
        AuditLog::record('sessions_revoked', $request->user());

        return back()->with('success', 'Đã đăng xuất mọi phiên khác.');
    }

    public function activity(Request $request): Response
    {
        return Inertia::render('account/Activity', [
            'logs' => AuditLog::where('user_id', $request->user()->id)->with('user', 'actor', 'client')
                ->latest('id')->simplePaginate(25)->through(fn (AuditLog $log) => $log->toProps()),
        ]);
    }
}
