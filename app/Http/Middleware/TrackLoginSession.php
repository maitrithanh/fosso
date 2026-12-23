<?php

namespace App\Http\Middleware;

use App\Models\LoginSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** Phiên bị thu hồi từ nơi khác hoặc tài khoản bị khoá thì coi như khách ngay ở request kế tiếp. */
class TrackLoginSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($user = Auth::guard('web')->user()) {
            // Phiên có từ trước khi có bảng login_sessions thì tạo bổ sung.
            if (! $request->session()->has('sid')) {
                $request->session()->put('sid', LoginSession::start($user)->id);
            }

            $session = $user->loginSessions()->find($request->session()->get('sid'));

            if (! $session || $user->locked_at) {
                Auth::guard('web')->logoutCurrentDevice();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                Inertia::clearHistory();
            } elseif ($session->last_seen_at->lt(now()->subMinute())) {
                $session->update(['last_seen_at' => now(), 'ip' => $request->ip()]);
            }
        }

        return $next($request);
    }
}
