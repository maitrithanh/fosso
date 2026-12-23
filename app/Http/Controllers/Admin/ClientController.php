<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\LoginSession;
use App\Sso\SafeUrl;
use App\Sso\Sessions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Passport\ClientRepository;

class ClientController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/Clients', [
            'clients' => Client::where('revoked', false)->orderBy('name')->get()->map(fn (Client $client) => [
                ...$this->props($client),
                'activeUsers' => LoginSession::active()->whereRelation('clients', 'oauth_clients.id', $client->id)->distinct()->count('user_id'),
            ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/Client', ['client' => null, 'secret' => null, 'issuer' => config('app.url')]);
    }

    public function store(Request $request, ClientRepository $clients): RedirectResponse
    {
        $data = $this->validated($request);
        $confidential = $request->validate(['confidential' => ['required', 'boolean']])['confidential'];

        $client = $clients->createAuthorizationCodeGrantClient($data['name'], $data['redirect_uris'], $confidential);
        $secret = $client->plainSecret;
        $client->forceFill($data)->save();
        AuditLog::record('app_created', clientId: $client->id);

        return redirect()->route('admin.clients.show', $client)->with('secret', $secret)->with('success', "Đã tạo {$client->name}.");
    }

    public function show(Request $request, Client $client): Response
    {
        abort_if($client->revoked, 404);

        return Inertia::render('admin/Client', [
            'client' => $this->props($client),
            // Chỉ có ngay sau khi tạo hoặc đổi secret.
            'secret' => $request->session()->get('secret'),
            'issuer' => config('app.url'),
        ]);
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $client->forceFill($this->validated($request))->save();
        AuditLog::record('app_updated', clientId: $client->id, meta: ['fields' => array_values(array_diff(array_keys($client->getChanges()), ['updated_at']))]);

        return back()->with('success', 'Đã lưu thay đổi.');
    }

    public function rotateSecret(Client $client, ClientRepository $clients): RedirectResponse
    {
        abort_unless($client->confidential(), 403);
        $clients->regenerateSecret($client);
        AuditLog::record('app_secret_rotated', clientId: $client->id);

        return back()->with('secret', $client->plainSecret)->with('success', 'Đã đổi secret. Secret cũ không dùng được nữa.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        Sessions::revokeTokens(null, $client);
        $client->forceFill(['revoked' => true])->save();
        AuditLog::record('app_deleted', clientId: $client->id);

        return redirect()->route('admin.clients.index')->with('success', "Đã xoá {$client->name}.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $url = ['string', 'max:500', new SafeUrl];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'home_url' => ['nullable', ...$url],
            'redirect_uris' => ['required', 'array', 'min:1', 'max:20'],
            'redirect_uris.*' => ['required', 'distinct', ...$url],
            'post_logout_redirect_uris' => ['present', 'array', 'max:20'],
            'post_logout_redirect_uris.*' => ['required', 'distinct', ...$url],
            'backchannel_logout_uri' => ['nullable', ...$url],
            'skip_consent' => ['required', 'boolean'],
        ]);

        return [...$data, 'home_url' => $data['home_url'] ?? null, 'backchannel_logout_uri' => $data['backchannel_logout_uri'] ?? null];
    }

    /** @return array<string, mixed> */
    private function props(Client $client): array
    {
        return [
            'id' => $client->id,
            'name' => $client->name,
            'confidential' => $client->confidential(),
            'homeUrl' => $client->home_url,
            'redirectUris' => $client->redirect_uris,
            'postLogoutRedirectUris' => $client->post_logout_redirect_uris ?? [],
            'backchannelLogoutUri' => $client->backchannel_logout_uri,
            'skipConsent' => $client->skip_consent,
            'createdAt' => $client->created_at,
        ];
    }
}
