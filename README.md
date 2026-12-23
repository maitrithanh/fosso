<div align="center">

<img src="public/favicon.svg" width="72" height="72" alt="">

# FOSSO

**One account for every app.**<br>
An open-source, self-hosted web app for single sign-on, built on OpenID Connect.

[![CI](https://github.com/maitrithanh/fosso/actions/workflows/ci.yml/badge.svg)](https://github.com/maitrithanh/fosso/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-b71724)](LICENSE)
![Laravel 13](https://img.shields.io/badge/Laravel-13-b71724)
![Vue 3](https://img.shields.io/badge/Vue-3-0b4650)

**English** · [Tiếng Việt](README.vi.md)

<img src=".github/login.webp" width="860" alt="FOSSO sign-in page with a Đông Sơn bronze drum">

</div>

FOSSO is a complete identity server with its own web interface. People get one account and a page to manage it, administrators get a console, and any app that speaks OpenID Connect can use it for sign-in.

- **Ready to use:** sign-in, account and admin pages are included.
- **Standard:** apps connect through a regular OpenID Connect client library.
- **Yours:** runs on your own server, with your data in your own MySQL database.

The interface is in Vietnamese. Set `APP_NAME` to show your own brand name.

## Features

| For people | For administrators | For apps |
|---|---|---|
| Sign up, sign in, password reset, email verification | Create, lock and sign out users | Authorization Code flow with PKCE `S256` |
| Two-factor authentication with recovery codes | Reset two-factor, grant admin access | `id_token` signed with RS256, discovery, JWKS |
| See and sign out each device | Register apps and rotate secrets | Userinfo and refresh tokens |
| Disconnect apps, review account activity | Search the audit log | `max_age`, `prompt`, app-initiated logout |
| Email alerts for new devices and key changes | | Back-channel logout |

SAML, social sign-in, passkeys and per-app access rules are not supported yet.

## How it works

```mermaid
sequenceDiagram
    actor U as User
    participant A as App
    participant S as FOSSO
    U->>A: Choose "Sign in"
    A->>S: /oauth/authorize (PKCE, state, nonce)
    S->>U: Ask for sign-in, only if there is no session
    S->>A: Redirect back with a code
    A->>S: POST /oauth/token
    S->>A: id_token, access_token, refresh_token
    A->>U: Signed in
```

## Quick start

You need PHP 8.4+, Composer, Node 24+ and Docker.

```bash
git clone https://github.com/maitrithanh/fosso.git && cd fosso
cp .env.example .env        # then set DB_PASSWORD
docker compose up -d        # MySQL on port 3307
composer setup
composer dev                # http://sso.localhost:8001
```

Open <http://sso.localhost:8001>. In development, emails are written to `storage/logs/laravel.log`.

To create the first administrator, sign up as usual and run the command below. Then turn on two-factor authentication on the **Bảo mật** (Security) page, which is required to open `/admin`.

```bash
php artisan sso:admin you@example.com
```

## Connect an app

Go to **Quản trị → Ứng dụng kết nối → Thêm ứng dụng** (Admin → Connected apps → Add app). Copy the client ID, secret and discovery URL into the app's OpenID Connect library.

| Step | Endpoint |
|---|---|
| Discovery | `GET /.well-known/openid-configuration` |
| Sign in | `GET /oauth/authorize` with scope `openid profile email`, `state`, `nonce` and PKCE `S256` (required) |
| Exchange the code | `POST /oauth/token` |
| User details | `GET /oauth/userinfo` |
| Sign out | `GET` or `POST /oauth/logout?id_token_hint=…&post_logout_redirect_uri=…` |

### Integration guidelines

- **Identify users by `sub`,** not by email. Emails can change; `sub` does not.
- **Trust an email only when `email_verified` is `true`.**
- **Check `state` and `nonce`.** If you send `max_age`, check `auth_time` as well.
- **Manage roles in the app.** FOSSO confirms who someone is; each app decides what they can do.
- **Support back-channel logout** to end app sessions together with the FOSSO session:
  1. Register the app's logout URL in FOSSO and store `sid` with the app's session.
  2. When FOSSO posts a `logout_token`, verify its signature, `iss`, `aud`, `exp` and `events`.
  3. Delete the session with that `sid`.

  Without this, app sessions last until they expire.

## Deploy

1. Create the signing keys, then write each one on a single line with `\n`:

   ```bash
   openssl genrsa -out private.pem 4096 && openssl rsa -in private.pem -pubout -out public.pem
   awk 'BEGIN{ORS="\\n"}1' private.pem
   awk 'BEGIN{ORS="\\n"}1' public.pem
   ```

2. Copy the settings file and fill in `APP_KEY`, `APP_URL`, the signing keys, `DB_PASSWORD` and `MAIL_*`:

   ```bash
   cp .env.production.example .env.production
   ```

3. Start the web, worker, scheduler and MySQL services, then create an administrator from an account that has signed up:

   ```bash
   docker compose -f compose.prod.yaml --env-file .env.production up -d --build
   docker compose -f compose.prod.yaml --env-file .env.production exec web php artisan sso:admin you@example.com
   ```

4. Put an HTTPS reverse proxy such as Caddy or Nginx in front of `127.0.0.1:8080`. Forward `Host` and `X-Forwarded-Proto`, and **overwrite** `X-Forwarded-For` with the real client IP. Sign-in limits and the audit log rely on it.

### Operations

- **Keep the worker running.** Logout notices and alert emails go through the queue.
- **Back up** the database, `APP_KEY` and the signing keys. Losing `APP_KEY` breaks two-factor authentication for everyone.
- **Monitor** `GET /up` and the `failed_jobs` table.
- **Rotate signing keys** by moving the old public key to `PASSPORT_PREVIOUS_PUBLIC_KEY`, setting the new pair and restarting. Old `id_token`s still verify. Old access tokens stop working, so apps must use their refresh tokens. Without Docker, run `php artisan sso:rotate-keys`.
- **Rate limit:** `POST /oauth/token` accepts 60 requests per minute from each IP.

## Development

```bash
composer test               # uses the sso_test database
npm run types
vendor/bin/pint --test
```

Built with Laravel 13, Passport, Fortify, Inertia, Vue 3, shadcn-vue, Tailwind CSS and MySQL.

## License

[MIT](LICENSE) © 2026 maitrithanh
