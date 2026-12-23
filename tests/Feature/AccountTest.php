<?php

namespace Tests\Feature;

use App\Jobs\SendBackchannelLogout;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\LoginSession;
use App\Models\User;
use App\Notifications\SecurityAlert;
use App\Oidc\Keys;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        openssl_pkey_export($key = openssl_pkey_new(['private_key_bits' => 2048]), $private);
        config(['passport.private_key' => $private, 'passport.public_key' => openssl_pkey_get_details($key)['key']]);
    }

    private function login(User $user, string $agent = 'Chrome/1')
    {
        return $this->withHeader('User-Agent', $agent)->post('/login', ['email' => $user->email, 'password' => 'password']);
    }

    private function connect(User $user, string $name = 'App'): Client
    {
        $client = app(ClientRepository::class)->createAuthorizationCodeGrantClient($name, ['https://app.test/cb']);
        $client->update(['backchannel_logout_uri' => 'https://app.test/logout']);
        $this->get('/oauth/authorize?'.http_build_query([
            'client_id' => $client->id, 'redirect_uri' => 'https://app.test/cb', 'response_type' => 'code', 'scope' => 'openid',
            'code_challenge' => str_repeat('a', 43), 'code_challenge_method' => 'S256',
        ]))->assertRedirectContains('https://app.test/cb?code=');

        return $client;
    }

    public function test_logout_notifies_connected_apps(): void
    {
        Queue::fake();
        $this->login($user = User::factory()->create());
        $sid = session('sid');
        $client = $this->connect($user);

        $this->post('/logout')->assertRedirect('/login');

        Queue::assertPushed(SendBackchannelLogout::class, fn ($job) => [$job->clientId, $job->sub, $job->sid] === [$client->id, (string) $user->id, $sid]);
        $this->assertDatabaseEmpty('login_sessions');
    }

    public function test_reauthentication_keeps_apps_signed_in_but_switching_user_does_not(): void
    {
        Queue::fake();
        $this->login($user = User::factory()->create());
        $sid = session('sid');
        $client = $this->connect($user);
        $url = '/oauth/authorize?'.http_build_query([
            'client_id' => $client->id, 'redirect_uri' => 'https://app.test/cb', 'response_type' => 'code', 'scope' => 'openid',
            'code_challenge' => str_repeat('a', 43), 'code_challenge_method' => 'S256', 'prompt' => 'login',
        ]);

        $this->get($url)->assertRedirect('/login');
        $this->login($user);
        $this->assertSame($sid, session('sid'));
        Queue::assertNothingPushed();

        $this->get(str_replace('scope=openid', 'scope=openid&state=2', $url));
        $this->get($url)->assertRedirect();
        $this->app['auth']->guard('web')->logoutCurrentDevice();
        session(['reauth' => ['sid' => $sid, 'url' => $url, 'at' => 0]]);
        $this->login(User::factory()->create());
        $this->assertNotSame($sid, session('sid'));
        Queue::assertPushed(SendBackchannelLogout::class, 1);
    }

    public function test_logout_token_is_valid_and_not_usable_as_id_token(): void
    {
        Http::fake();
        (new SendBackchannelLogout('https://app.test/logout', 'client-1', '7', 'sid-1'))->handle();

        Http::assertSent(function ($request) {
            [$header, $payload] = array_map(fn ($part) => json_decode(base64_decode(strtr($part, '-_', '+/'))), array_slice(explode('.', $request['logout_token']), 0, 2));
            $this->assertSame('logout+jwt', $header->typ);
            $this->assertSame(['client-1', '7', 'sid-1'], [$payload->aud, $payload->sub, $payload->sid]);
            $this->assertEquals((object) [], $payload->events->{'http://schemas.openid.net/event/backchannel-logout'});
            $this->assertObjectNotHasProperty('nonce', $payload);

            return Keys::readIdToken($request['logout_token']) === null;
        });
    }

    public function test_two_factor_full_cycle(): void
    {
        $user = User::factory()->create();
        $this->login($user);
        $this->post('/user/two-factor-authentication');
        $secret = $this->get('/security')->assertOk()->inertiaProps('twoFactor.secret');
        $code = fn () => app(Google2FA::class)->getCurrentOtp($secret);

        $this->post('/user/confirmed-two-factor-authentication', ['code' => '000000'])->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', 'code');
        $this->post('/user/confirmed-two-factor-authentication', ['code' => $code()])->assertSessionHasNoErrors();
        $this->assertTrue($user->refresh()->hasEnabledTwoFactorAuthentication());
        $recovery = $this->getJson('/user/two-factor-recovery-codes')->json(0);
        $this->post('/logout');

        $this->login($user)->assertRedirect('/two-factor-challenge');
        $this->assertGuest('web');
        $this->get('/two-factor-challenge')->assertOk();
        $this->post('/two-factor-challenge', ['code' => '000000']);
        $this->assertGuest('web');
        $this->assertDatabaseHas('audit_logs', ['event' => 'two_factor_failed', 'user_id' => $user->id]);

        $this->login($user);
        $this->post('/two-factor-challenge', ['recovery_code' => $recovery])->assertRedirect('/');
        $this->assertAuthenticatedAs($user, 'web');
        $this->post('/logout');

        // Mã khôi phục chỉ dùng được một lần.
        $this->login($user);
        $this->post('/two-factor-challenge', ['recovery_code' => $recovery]);
        $this->assertGuest('web');
    }

    public function test_account_pages_render(): void
    {
        $this->login(User::factory()->create());
        foreach (['/' => 'account/Apps', '/profile' => 'account/Profile', '/security' => 'account/Security', '/activity' => 'account/Activity'] as $url => $component) {
            $this->get($url)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component($component));
        }
    }

    public function test_revoked_session_is_logged_out_on_next_request(): void
    {
        $this->login($user = User::factory()->create());
        $this->get('/')->assertOk();

        LoginSession::query()->delete();
        $this->app['auth']->forgetGuards();
        $this->get('/')->assertRedirect('/login');
        $this->assertGuest('web');
    }

    public function test_user_can_only_end_own_sessions(): void
    {
        $this->login(User::factory()->create());
        $other = LoginSession::start(User::factory()->create());

        $this->delete("/sessions/{$other->id}")->assertNotFound();
        $this->assertModelExists($other);
    }

    public function test_changing_password_ends_other_sessions_and_revokes_tokens(): void
    {
        Queue::fake();
        $this->login($user = User::factory()->create());
        $other = LoginSession::start($user);
        $other->clients()->attach($this->connect($user));

        $this->put('/user/password', ['current_password' => 'password', 'password' => 'mat-khau-moi', 'password_confirmation' => 'mat-khau-moi'])->assertSessionHasNoErrors();

        $this->assertModelMissing($other);
        $this->assertDatabaseHas('login_sessions', ['id' => session('sid')]);
        $this->assertSame(0, Passport::authCode()->where('revoked', false)->count());
        Queue::assertPushed(SendBackchannelLogout::class, 1);
        $this->get('/')->assertOk();
        Notification::assertSentTo($user, SecurityAlert::class);
    }

    public function test_changing_email_needs_password_and_warns_old_address(): void
    {
        $this->login($user = User::factory()->create(['email' => 'cu@example.com']));
        $this->put('/user/profile-information', ['name' => 'An', 'email' => 'moi@example.com'])->assertSessionHasErrors('current_password');
        $this->put('/user/profile-information', ['name' => 'An', 'email' => 'moi@example.com', 'current_password' => 'password'])->assertSessionHasNoErrors();

        $this->assertFalse($user->refresh()->hasVerifiedEmail());
        Notification::assertSentOnDemand(SecurityAlert::class, fn ($n, $channels, $to) => $to->routes['mail'] === 'cu@example.com');
        $this->put('/user/profile-information', ['name' => 'Bình', 'email' => 'moi@example.com'])->assertSessionHasNoErrors();
    }

    public function test_password_reset_ends_sessions_and_verifies_email(): void
    {
        $user = User::factory()->unverified()->create();
        $session = LoginSession::start($user);

        $this->post('/reset-password', ['token' => Password::createToken($user), 'email' => $user->email, 'password' => 'mat-khau-moi', 'password_confirmation' => 'mat-khau-moi'])->assertRedirect('/login');

        $this->assertModelMissing($session);
        $this->assertTrue($user->refresh()->hasVerifiedEmail());
    }

    public function test_new_device_alert_is_sent_only_for_unknown_devices(): void
    {
        $user = User::factory()->create();
        foreach (['Chrome/1', 'Chrome/1'] as $agent) {
            $this->login($user, $agent);
            $this->post('/logout');
        }
        Notification::assertNothingSent();

        $this->login($user, 'Firefox/9');
        Notification::assertSentToTimes($user, SecurityAlert::class, 1);
    }

    public function test_disconnecting_an_app(): void
    {
        Queue::fake();
        $this->login($user = User::factory()->create());
        $client = $this->connect($user);
        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->component('account/Apps')->where('apps.0.connected', true));

        $this->delete("/apps/{$client->id}")->assertRedirect();

        Queue::assertPushed(SendBackchannelLogout::class, 1);
        $this->assertSame(0, Passport::authCode()->where('revoked', false)->count());
        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->has('apps', 0));
    }

    public function test_failed_logins_are_recorded_and_throttled(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'sai']);
        }

        $this->assertSame(5, AuditLog::where('event', 'login_failed')->where('user_id', $user->id)->count());
        $this->assertDatabaseHas('audit_logs', ['event' => 'login_throttled']);
        $this->assertStringNotContainsString('sai', AuditLog::all()->toJson());
    }

    public function test_xhr_login_leaves_the_spa_to_reach_the_app(): void
    {
        $user = User::factory()->create();
        $client = app(ClientRepository::class)->createAuthorizationCodeGrantClient('App', ['https://app.test/cb']);
        $this->get('/oauth/authorize?'.http_build_query(['client_id' => $client->id, 'redirect_uri' => 'https://app.test/cb', 'response_type' => 'code', 'code_challenge' => str_repeat('a', 43), 'code_challenge_method' => 'S256']));

        $response = $this->withHeader('X-Inertia', 'true')->post('/login', ['email' => $user->email, 'password' => 'password']);
        $response->assertStatus(409);
        $this->assertStringContainsString('/oauth/authorize?', $response->headers->get('X-Inertia-Location'));
    }

    public function test_pages_send_security_headers_and_friendly_errors(): void
    {
        $response = $this->get('/login')->assertOk()->assertHeader('X-Frame-Options', 'DENY');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        $this->get('/khong-co')->assertNotFound()->assertInertia(fn (AssertableInertia $page) => $page->component('Error'));
        $this->get('/oauth/authorize?client_id=sai')->assertInertia(fn (AssertableInertia $page) => $page->component('Error'));
    }
}
