<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\LoginSession;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->admin = User::factory()->create();
        $this->admin->forceFill(['is_admin' => true, 'two_factor_secret' => encrypt('x'), 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($this->admin)->withSession(['auth.password_confirmed_at' => time()]);
    }

    private function clientData(array $override = []): array
    {
        return ['name' => 'FoUp', 'home_url' => 'https://foup.test', 'redirect_uris' => ['http://localhost:8000/cb'], 'post_logout_redirect_uris' => [], 'backchannel_logout_uri' => null, 'skip_consent' => true, 'confidential' => true, ...$override];
    }

    public function test_every_admin_route_is_closed_to_others(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();
        $routes = collect(app('router')->getRoutes())->filter(fn ($route) => str_starts_with((string) $route->getName(), 'admin.'));
        $this->assertGreaterThan(14, $routes->count());

        $this->actingAs($user);
        foreach ($routes as $route) {
            $url = str_replace(['{user}', '{client}'], [$user->id, $client->id], $route->uri());
            $this->call($route->methods()[0], $url)->assertForbidden();
        }

        // Quản trị viên chưa bật 2 bước thì phải bật trước.
        $user->forceFill(['is_admin' => true])->save();
        $this->get('/admin')->assertRedirect('/security');

        // Quá lâu chưa nhập mật khẩu thì phải nhập lại.
        $this->actingAs($this->admin)->withSession(['auth.password_confirmed_at' => 0, 'sid' => LoginSession::start($this->admin)->id]);
        $this->get('/admin')->assertRedirect('/user/confirm-password');
    }

    public function test_pages_render(): void
    {
        $user = User::factory()->create(['name' => 'Nguyễn An']);
        foreach (['/admin' => 'admin/Dashboard', '/admin/users' => 'admin/Users', "/admin/users/{$user->id}" => 'admin/User', '/admin/clients' => 'admin/Clients', '/admin/clients/create' => 'admin/Client', '/admin/audit?search=an' => 'admin/Audit'] as $url => $component) {
            $this->get($url)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component($component));
        }
        $this->get('/admin/users?search=nguyễn')->assertInertia(fn (AssertableInertia $page) => $page->has('users.data', 1));
        $this->get('/admin/users?search=%25')->assertInertia(fn (AssertableInertia $page) => $page->has('users.data', 0));
        $this->assertStringNotContainsString($this->admin->password, $this->get('/admin/users')->getContent());
    }

    public function test_locking_ends_sessions_and_blocks_login(): void
    {
        $user = User::factory()->create();
        $session = LoginSession::start($user);

        $this->post("/admin/users/{$user->id}/lock")->assertSessionHas('success');
        $this->assertModelMissing($session);
        $this->assertDatabaseHas('audit_logs', ['event' => 'user_locked', 'user_id' => $user->id, 'actor_id' => $this->admin->id]);

        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest('web');

        $user->forceFill(['locked_at' => null])->save();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
    }

    public function test_admin_cannot_act_on_self(): void
    {
        $this->post("/admin/users/{$this->admin->id}/lock")->assertForbidden();
        $this->put("/admin/users/{$this->admin->id}/admin", ['is_admin' => false])->assertForbidden();
        $this->delete("/admin/users/{$this->admin->id}/two-factor")->assertForbidden();
        $this->assertTrue($this->admin->refresh()->is_admin);
    }

    public function test_creating_user_sends_password_link(): void
    {
        $this->post('/admin/users', ['name' => 'An', 'email' => 'an@example.com', 'is_admin' => true])->assertRedirect();
        $user = User::firstWhere('email', 'an@example.com');
        $this->assertFalse($user->is_admin);
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_client_lifecycle(): void
    {
        $response = $this->post('/admin/clients', $this->clientData());
        $client = Client::firstWhere('name', 'FoUp');
        $secret = session('secret');
        $this->assertTrue(Hash::check($secret, $client->secret));
        $this->get($response->headers->get('Location'))->assertInertia(fn (AssertableInertia $page) => $page->where('secret', $secret));
        $this->get("/admin/clients/{$client->id}")->assertInertia(fn (AssertableInertia $page) => $page->where('secret', null));

        $this->put("/admin/clients/{$client->id}", $this->clientData(['name' => 'FoUp 2']))->assertSessionHasNoErrors();
        $this->post("/admin/clients/{$client->id}/secret");
        $this->assertFalse(Hash::check($secret, $client->refresh()->secret));

        $this->delete("/admin/clients/{$client->id}")->assertRedirect('/admin/clients');
        $this->get("/admin/clients/{$client->id}")->assertNotFound();
    }

    public function test_unsafe_client_urls_are_rejected(): void
    {
        foreach (['http://foup.test/cb', 'https://*.foup.test/cb', 'https://foup.test/cb#x', 'javascript:alert(1)', 'https://a@foup.test/cb', 'http://localhost.evil.test/cb'] as $url) {
            $this->post('/admin/clients', $this->clientData(['redirect_uris' => [$url]]))->assertSessionHasErrors('redirect_uris.0');
        }
        $this->post('/admin/clients', $this->clientData(['redirect_uris' => ['http://app.localhost:3000/cb', 'https://foup.test/cb']]))->assertSessionHasNoErrors();
    }

    public function test_rotating_keys_keeps_old_tokens_verifiable(): void
    {
        $new = fn () => openssl_pkey_get_details(openssl_pkey_new(['private_key_bits' => 2048]))['key'];
        config(['passport.public_key' => $new(), 'passport.previous_public_key' => $new()]);
        $keys = $this->get('/.well-known/jwks.json')->json('keys');
        $this->assertCount(2, array_unique(array_column($keys, 'kid')));
    }
}
