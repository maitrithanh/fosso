<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

class SsoTest extends TestCase
{
    use RefreshDatabase;

    private const CALLBACK = 'http://app.test/auth/callback';

    private Client $client;

    private string $verifier;

    protected function setUp(): void
    {
        parent::setUp();

        openssl_pkey_export($key = openssl_pkey_new(['private_key_bits' => 2048]), $private);
        config(['passport.private_key' => $private, 'passport.public_key' => openssl_pkey_get_details($key)['key']]);

        $this->client = app(ClientRepository::class)->createAuthorizationCodeGrantClient('App', [self::CALLBACK]);
        $this->verifier = str_repeat('v', 64);
    }

    private function authorizeUrl(array $override = []): string
    {
        return '/oauth/authorize?'.http_build_query([
            'client_id' => $this->client->id,
            'redirect_uri' => self::CALLBACK,
            'response_type' => 'code',
            'scope' => 'openid profile email',
            'state' => 'st',
            'nonce' => 'n-1',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $this->verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
            ...$override,
        ]);
    }

    private function codeFrom($response): string
    {
        $location = $response->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith(self::CALLBACK.'?', $location);
        parse_str(parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('st', $query['state']);

        return $query['code'];
    }

    private function exchange(string $code, array $override = [])
    {
        return $this->post('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $this->client->id,
            'client_secret' => $this->client->plainSecret,
            'redirect_uri' => self::CALLBACK,
            'code' => $code,
            'code_verifier' => $this->verifier,
            ...$override,
        ]);
    }

    private function decode(string $idToken): object
    {
        return JWT::decode($idToken, JWK::parseKeySet($this->get('/.well-known/jwks.json')->json()));
    }

    public function test_guest_logs_in_and_app_receives_identity(): void
    {
        $user = User::factory()->create();

        $this->get($this->authorizeUrl())->assertRedirect(route('login'));
        $back = $this->post('/login', ['email' => $user->email, 'password' => 'password'])->headers->get('Location');
        $code = $this->codeFrom($this->get($back));

        $tokens = $this->exchange($code)->assertOk()->json();
        $claims = $this->decode($tokens['id_token']);
        $this->assertSame([(string) $user->id, $this->client->id, 'n-1', $user->email, true, rtrim(config('app.url'), '/')],
            [$claims->sub, $claims->aud, $claims->nonce, $claims->email, $claims->email_verified, $claims->iss]);

        $this->withToken($tokens['access_token'])->get('/oauth/userinfo')->assertOk()
            ->assertExactJson(['sub' => (string) $user->id, 'name' => $user->name, 'email' => $user->email, 'email_verified' => true]);

        // Mã chỉ dùng được một lần.
        $this->exchange($code)->assertStatus(400);
    }

    public function test_second_app_does_not_ask_to_log_in_again(): void
    {
        $this->actingAs(User::factory()->create());
        $this->codeFrom($this->get($this->authorizeUrl()));

        $this->client = app(ClientRepository::class)->createAuthorizationCodeGrantClient('App 2', [self::CALLBACK]);
        $this->exchange($this->codeFrom($this->get($this->authorizeUrl(['prompt' => 'none']))))->assertOk();
    }

    public function test_consent_screen_keeps_nonce_and_can_be_denied(): void
    {
        $this->actingAs(User::factory()->create());

        $consent = fn () => $this->get($this->authorizeUrl(['prompt' => 'consent']))->assertOk()->inertiaProps();
        $this->assertSame('/oauth/authorize?nonce=n-1', $consent()['action']);
        $token = $consent()['authToken'];
        $code = $this->codeFrom($this->post('/oauth/authorize?nonce=n-1', ['auth_token' => $token]));
        $this->assertSame('n-1', $this->decode($this->exchange($code)->json('id_token'))->nonce);

        $token = $consent()['authToken'];
        $denied = $this->post('/oauth/authorize', ['auth_token' => $token, '_method' => 'DELETE'])->headers->get('Location');
        $this->assertStringContainsString('error=access_denied', $denied);
    }

    public function test_unverified_email_cannot_enter_any_app(): void
    {
        Notification::fake();
        $this->get($this->authorizeUrl());
        $this->post('/register', ['name' => 'An', 'email' => 'an@example.com', 'password' => 'mat-khau-dai', 'password_confirmation' => 'mat-khau-dai']);

        $user = User::firstWhere('email', 'an@example.com');
        $this->get($this->authorizeUrl())->assertRedirect(route('verification.notice'));
        $this->get('/email/verify')->assertOk();

        // Bấm liên kết trong email thì quay lại đúng app đang vào dở.
        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $mail) use ($user, &$link) {
            return (bool) $link = $mail->toMail($user)->actionUrl;
        });
        $this->codeFrom($this->get($this->get($link)->headers->get('Location')));
    }

    public function test_bad_requests_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get($this->authorizeUrl(['redirect_uri' => 'http://evil.test/']))->assertStatus(401);
        $code = $this->codeFrom($this->get($this->authorizeUrl()));
        $this->exchange($code, ['client_secret' => 'sai'])->assertStatus(401);
        $this->exchange($code, ['code_verifier' => str_repeat('x', 64)])->assertStatus(400);

        $tokens = $this->exchange($code)->json();
        $this->app['auth']->forgetGuards();
        $this->get('/oauth/userinfo')->assertStatus(401);
        $this->withToken($tokens['id_token'])->get('/oauth/userinfo')->assertStatus(401);

        $plain = $this->exchange($this->codeFrom($this->get($this->authorizeUrl(['scope' => 'email']))))->assertOk()->json();
        $this->assertArrayNotHasKey('id_token', $plain);
        $this->app['auth']->forgetGuards();
        $this->withToken($plain['access_token'])->get('/oauth/userinfo')->assertStatus(403);
    }

    private function assertErrorAtCallback(string $error, array $override): void
    {
        $location = $this->get($this->authorizeUrl($override))->headers->get('Location');
        $this->assertStringStartsWith(self::CALLBACK.'?', $location);
        parse_str(parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame([$error, 'st'], [$query['error'], $query['state']]);
    }

    public function test_only_pkce_s256_is_accepted(): void
    {
        $this->actingAs(User::factory()->create());

        $this->assertErrorAtCallback('invalid_request', ['code_challenge' => null, 'code_challenge_method' => null]);
        $this->assertErrorAtCallback('invalid_request', ['code_challenge_method' => null]);
        $this->assertErrorAtCallback('invalid_request', ['code_challenge_method' => 'plain']);
    }

    public function test_prompt_none_never_shows_a_page(): void
    {
        $this->assertErrorAtCallback('login_required', ['prompt' => 'none']);

        $this->actingAs(User::factory()->unverified()->create());
        $this->assertErrorAtCallback('interaction_required', ['prompt' => 'none']);
    }

    public function test_max_age_and_prompt_login_ask_for_password_exactly_once(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        $login = fn () => $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => 'on'])->headers->get('Location');
        $claims = fn ($response) => $this->decode($this->exchange($this->codeFrom($response))->assertOk()->json('id_token'));

        // Khách: đăng nhập một lần là đủ, kể cả max_age=0 và có độ trễ.
        $this->get($this->authorizeUrl(['max_age' => 0]))->assertRedirect(route('login'));
        $loggedInAt = now()->timestamp;
        $back = $login();
        $this->travel(5)->seconds();
        $this->assertSame($loggedInAt, $claims($this->get($back))->auth_time);

        // Còn trong hạn thì vào thẳng, quá hạn thì hỏi lại hoặc báo lỗi nếu prompt=none.
        $this->travel(60)->seconds();
        $this->codeFrom($this->get($this->authorizeUrl(['max_age' => 100])));
        $this->assertErrorAtCallback('login_required', ['max_age' => 30, 'prompt' => 'none']);
        $this->assertAuthenticated('web');

        foreach ([['max_age' => 30], ['max_age' => 0], ['prompt' => 'login'], ['prompt' => 'login', 'max_age' => 0]] as $query) {
            $this->travel(40)->seconds();
            $this->get($this->authorizeUrl($query))->assertRedirect(route('login'));
            $this->assertGuest('web');
            $back = $login();
            $this->travel(5)->seconds();
            $this->assertSame(now()->timestamp - 5, $claims($this->get($back))->auth_time);
        }

        $this->assertErrorAtCallback('invalid_request', ['max_age' => 'abc']);
        // Link sai không được làm người dùng bị đăng xuất.
        $this->get($this->authorizeUrl(['prompt' => 'login', 'redirect_uri' => 'http://evil.test/']))->assertStatus(401);
        $this->assertAuthenticated('web');
    }

    public function test_remember_cookie_does_not_count_as_fresh_login(): void
    {
        $user = User::factory()->create();
        $login = $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => 'on']);
        $name = $this->app['auth']->guard('web')->getRecallerName();
        $cookie = $login->getCookie($name)->getValue();

        // Phiên hết hạn, chỉ còn cookie "ghi nhớ".
        $this->app['session']->flush();
        $this->app['auth']->forgetGuards();
        $this->withCookie($name, $cookie);

        $this->codeFrom($this->get($this->authorizeUrl()));
        $this->assertErrorAtCallback('login_required', ['max_age' => 1000, 'prompt' => 'none']);
    }

    public function test_refresh_token_works(): void
    {
        $this->actingAs(User::factory()->create());
        $tokens = $this->exchange($this->codeFrom($this->get($this->authorizeUrl())))->json();

        $this->post('/oauth/token', [
            'grant_type' => 'refresh_token', 'refresh_token' => $tokens['refresh_token'],
            'client_id' => $this->client->id, 'client_secret' => $this->client->plainSecret,
        ])->assertOk()->assertJsonStructure(['access_token', 'refresh_token']);
    }

    public function test_logout_needs_valid_hint_and_only_returns_to_registered_app(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $hint = $this->exchange($this->codeFrom($this->get($this->authorizeUrl())))->json('id_token');
        $logout = fn (array $query) => $this->get('/oauth/logout?'.http_build_query($query));

        $this->artisan('sso:logout-uris', ['client' => $this->client->id, 'uri' => ['https://app.test/bye']])->assertSuccessful();
        $this->artisan('sso:logout-uris', ['client' => $this->client->id, 'uri' => ['javascript:alert(1)']])->assertFailed();

        $logout(['post_logout_redirect_uri' => 'https://app.test/bye'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user, 'web');

        $this->travel(2)->days();
        // POST chuyển thành GET, giữ nguyên tham số.
        $get = $this->post('/oauth/logout', ['id_token_hint' => $hint, 'post_logout_redirect_uri' => 'https://app.test/bye', 'state' => 's'])
            ->assertStatus(303)->headers->get('Location');
        $this->assertAuthenticatedAs($user, 'web');
        $this->get($get)
            ->assertRedirect('https://app.test/bye?state=s');
        $this->assertGuest('web');

        foreach (['http://evil.test/', 'https://app.test/', 'https://app.test/bye/', 'https://app.test/bye?a=1', 'http://app.test@evil.test/', 'http://evil.test\\@app.test/', '//evil.test', 'javascript:alert(1)', 'http://app.test:81/'] as $url) {
            $logout(['id_token_hint' => $hint, 'post_logout_redirect_uri' => $url])->assertRedirect(route('login'));
        }
    }

    public function test_discovery_and_pages(): void
    {
        $this->get('/.well-known/openid-configuration')->assertOk()->assertJson([
            'issuer' => config('app.url'), 'token_endpoint' => config('app.url').'/oauth/token',
        ]);

        foreach (['/login', '/register', '/forgot-password', '/reset-password/abc'] as $page) {
            $this->get($page)->assertOk()->assertHeader('X-Frame-Options');
        }

        $this->get('/')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get('/')->assertOk();
    }
}
