<?php

namespace App\Http\Controllers;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Passport\Contracts\AuthorizationViewResponse;
use Laravel\Passport\Exceptions\OAuthServerException;
use Laravel\Passport\Http\Controllers\AuthorizationController as PassportAuthorizationController;
use League\OAuth2\Server\Exception\OAuthServerException as LeagueException;
use League\OAuth2\Server\RequestTypes\AuthorizationRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\HttpFoundation\Response;

/** Bổ sung cho Passport các yêu cầu của OIDC: PKCE S256, max_age, prompt=login và email phải xác minh. */
class AuthorizationController extends PassportAuthorizationController
{
    public function authorize(
        ServerRequestInterface $psrRequest,
        Request $request,
        ResponseInterface $psrResponse,
        AuthorizationViewResponse $viewResponse
    ): Response|AuthorizationViewResponse {
        // Kiểm tra client và redirect_uri trước tiên: link sai không được làm ai bị đăng xuất hay chuyển hướng.
        try {
            $authRequest = $this->server->validateAuthorizationRequest($psrRequest);
        } catch (LeagueException $e) {
            // Có địa chỉ quay về hợp lệ thì trả lỗi cho app, không thì giải thích cho người dùng.
            throw $e->hasRedirect() ? new OAuthServerException($e) : new HttpResponseException(
                Inertia::render('Error', ['status' => $e->getHttpStatusCode(), 'message' => 'Ứng dụng gửi yêu cầu đăng nhập không hợp lệ. Hãy báo cho người quản lý ứng dụng đó.', 'detail' => $e->getErrorType()])
                    ->toResponse($request)->setStatusCode($e->getHttpStatusCode())
            );
        }

        if ($authRequest->getCodeChallenge() === null || $authRequest->getCodeChallengeMethod() !== 'S256') {
            $this->reject($authRequest, 'invalid_request', 'PKCE with code_challenge_method=S256 is required.');
        }

        $maxAge = $request->query('max_age');

        if ($maxAge !== null && ! (is_string($maxAge) && ctype_digit($maxAge))) {
            $this->reject($authRequest, 'invalid_request', 'max_age must be a non-negative integer.');
        }

        $prompt = $request->string('prompt')->explode(' ');
        $silent = $prompt->contains('none');
        $session = $request->session();
        $url = $request->fullUrl();

        if ($this->guard->guest()) {
            if (! $silent) {
                $session->put('reauth', ['url' => $url, 'at' => now()->timestamp]);
            }

            return parent::authorize($psrRequest, $request, $psrResponse, $viewResponse);
        }

        // Vừa nhập mật khẩu cho chính yêu cầu này thì không hỏi lại, kể cả khi max_age=0.
        $authTime = $session->get('auth_time');
        $justLoggedIn = $authTime !== null && $session->get('reauth.url') === $url && $authTime >= $session->get('reauth.at');
        $tooOld = $maxAge !== null && ($authTime === null || now()->timestamp - $authTime > (int) $maxAge);

        if (! $justLoggedIn && ($tooOld || (! $silent && $prompt->contains('login')))) {
            if ($silent) {
                throw OAuthServerException::loginRequired($authRequest);
            }

            // Giữ sid để đăng nhập lại vẫn là phiên cũ, các app khác không bị đăng xuất.
            $sid = $session->get('sid');
            $this->guard->logoutCurrentDevice();
            $session->invalidate();
            $session->regenerateToken();
            $session->put('reauth', ['url' => $url, 'at' => now()->timestamp, 'sid' => $sid]);

            return redirect()->guest(route('login'));
        }

        // Các app ghép tài khoản theo email, nên email chưa xác minh có thể là của người khác.
        if (! $this->guard->user()->hasVerifiedEmail()) {
            if ($silent) {
                $this->reject($authRequest, 'interaction_required', 'The user must verify their email address.');
            }

            return redirect()->guest(route('verification.notice'));
        }

        $session->forget('reauth');
        // prompt=login đã xử lý ở trên, báo Passport không bắt đăng nhập thêm lần nữa.
        $session->put('promptedForLogin', true);

        return parent::authorize($psrRequest, $request, $psrResponse, $viewResponse);
    }

    /** Trả lỗi về redirect_uri của app, kèm state. */
    private function reject(AuthorizationRequestInterface $authRequest, string $error, string $description): never
    {
        $redirectUri = $authRequest->getRedirectUri() ?? collect($authRequest->getClient()->getRedirectUri())->first();
        $exception = new LeagueException($description, 3, $error, 400, null, $redirectUri);
        $exception->setPayload(['state' => $authRequest->getState(), ...$exception->getPayload()]);

        throw new OAuthServerException($exception);
    }
}
