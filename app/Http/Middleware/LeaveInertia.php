<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Trang Vue gửi form bằng XHR, mà XHR không đi theo được chuyển hướng sang app khác.
 * Gặp chuyển hướng về luồng OAuth hoặc ra ngoài thì bảo trình duyệt mở trang như bình thường.
 */
class LeaveInertia
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->header('X-Inertia') || ! $response->isRedirection()) {
            return $response;
        }

        $target = parse_url((string) $response->headers->get('Location'));
        $external = isset($target['host']) && $target['host'] !== $request->getHost()
            || isset($target['port']) && $target['port'] !== $request->getPort();

        if (! $external && ! str_starts_with($target['path'] ?? '', '/oauth/')) {
            return $response;
        }

        $leave = Inertia::location($response->headers->get('Location'));

        foreach ($response->headers->getCookies() as $cookie) {
            $leave->headers->setCookie($cookie);
        }

        return $leave;
    }
}
