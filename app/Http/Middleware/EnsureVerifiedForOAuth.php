<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chặn bước bấm "Cho phép" khi email không còn được xác minh (vừa đổi email ở tab khác).
 * Bước mở trang do AuthorizationController kiểm tra.
 */
class EnsureVerifiedForOAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('passport.authorizations.approve') && $request->user()?->hasVerifiedEmail() === false) {
            return redirect()->guest(route('verification.notice'));
        }

        return $next($request);
    }
}
