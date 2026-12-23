<?php

use App\Http\Middleware\EnsureVerifiedForOAuth;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\LeaveInertia;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackLoginSession;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: '',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->authenticateSessions();
        $middleware->web(append: [
            LeaveInertia::class,
            HandleInertiaRequests::class,
            TrackLoginSession::class,
            EnsureVerifiedForOAuth::class,
        ]);
        // Phải chạy trước middleware auth, để phiên bị thu hồi không lọt qua.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: TrackLoginSession::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('oauth/userinfo', 'oauth/token', '.well-known/*') || $request->expectsJson(),
        );

        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();

            if ($status === 419 && ! $request->expectsJson()) {
                return back()->with('error', 'Trang đã mở quá lâu. Hãy thử lại.');
            }

            if ($response->headers->get('Content-Type') === 'application/json' || ! in_array($status, [403, 404, 429, 500, 503], true)
                || ($status >= 500 && config('app.debug'))) {
                return $response;
            }

            return Inertia::render('Error', ['status' => $status, 'message' => $status === 403 ? $e->getMessage() : null])
                ->toResponse($request)->setStatusCode($status);
        });
    })->create();
