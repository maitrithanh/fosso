<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Oidc\Keys;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Laravel\Passport\Passport;

class OidcController extends Controller
{
    public function discovery(): JsonResponse
    {
        return response()->json([
            'issuer' => Keys::issuer(),
            'authorization_endpoint' => route('passport.authorizations.authorize'),
            'token_endpoint' => route('passport.token'),
            'userinfo_endpoint' => route('oidc.userinfo'),
            'jwks_uri' => route('oidc.jwks'),
            'end_session_endpoint' => route('oidc.logout'),
            'response_types_supported' => ['code'],
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'backchannel_logout_supported' => true,
            'backchannel_logout_session_supported' => true,
            'subject_types_supported' => ['public'],
            'id_token_signing_alg_values_supported' => ['RS256'],
            'token_endpoint_auth_methods_supported' => ['client_secret_basic', 'client_secret_post', 'none'],
            'code_challenge_methods_supported' => ['S256'],
            'scopes_supported' => Passport::scopeIds(),
            'claims_supported' => ['sub', 'iss', 'aud', 'exp', 'iat', 'auth_time', 'nonce', 'sid', 'name', 'email', 'email_verified'],
        ]);
    }

    public function jwks(): JsonResponse
    {
        return response()->json(['keys' => Keys::jwks()]);
    }

    public function userinfo(Request $request): JsonResponse
    {
        $user = $request->user('api');

        return response()->json($user->claims(array_values(array_filter(Passport::scopeIds(), $user->tokenCan(...)))));
    }

    /**
     * Trình duyệt không gửi cookie SameSite=Lax khi app khác POST sang, nên không biết ai đang đăng nhập.
     * Chuyển thành GET thì cookie được gửi và dùng chung một luồng xử lý.
     */
    public function logoutPost(Request $request): RedirectResponse
    {
        return redirect()->route('oidc.logout', $request->only('id_token_hint', 'post_logout_redirect_uri', 'state'), 303);
    }

    /** Đăng xuất do app khởi tạo (RP-initiated logout). */
    public function logout(Request $request): RedirectResponse
    {
        $request->validate([
            'id_token_hint' => ['nullable', 'string'],
            'post_logout_redirect_uri' => ['nullable', 'string'],
            'state' => ['nullable', 'string'],
        ]);

        $hint = Keys::readIdToken($request->string('id_token_hint')->value());

        // Không có id_token hợp lệ của đúng người đang đăng nhập thì không tự đăng xuất:
        // nếu không, trang nào cũng chèn được link này để đá người dùng ra. Về trang tài khoản để tự bấm.
        if (! $hint || (Auth::check() && (string) Auth::id() !== $hint->sub)) {
            return redirect('/');
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();

        $url = $request->string('post_logout_redirect_uri')->value();

        if ($url === '' || ! in_array($url, Client::find($hint->aud)?->post_logout_redirect_uris ?? [], true)) {
            return redirect()->route('login');
        }

        if ($request->filled('state')) {
            $url .= (str_contains($url, '?') ? '&' : '?').http_build_query(['state' => $request->input('state')]);
        }

        return redirect()->away($url);
    }
}
