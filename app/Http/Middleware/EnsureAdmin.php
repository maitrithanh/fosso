<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Trang quản trị chỉ mở cho quản trị viên đã bật xác thực 2 bước. */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()->is_admin, 403);

        if (! $request->user()->hasEnabledTwoFactorAuthentication()) {
            return redirect()->route('account.security')->with('error', 'Hãy bật xác thực 2 bước trước khi vào trang quản trị.');
        }

        return $next($request);
    }
}
