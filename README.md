# SSO

Máy chủ đăng nhập chung cho các ứng dụng, theo chuẩn OpenID Connect. Laravel 13, Passport (OAuth2), Fortify (tài khoản), Vue 3 + Inertia + shadcn-vue, MySQL.

SSO chỉ trả lời "người này là ai". Vai trò và quyền (quản lý quán, thành viên workspace…) vẫn nằm ở từng app.

## Có gì

- **Người dùng:** đăng ký, đăng nhập, quên mật khẩu, xác minh email, xác thực 2 bước kèm mã khôi phục, xem và đăng xuất từng thiết bị, ngắt ứng dụng, lịch sử hoạt động, email cảnh báo khi có thay đổi quan trọng hoặc thiết bị mới.
- **Quản trị (`/admin`):** người dùng (tạo, khoá, đăng xuất từ xa, đặt lại 2 bước, cấp quyền), ứng dụng (địa chỉ, secret, xoá), nhật ký.
- **OpenID Connect:** Authorization Code + PKCE S256, `id_token` RS256, discovery, JWKS, userinfo, refresh token, `max_age`, `prompt`, đăng xuất do app khởi tạo và back-channel logout.

Chưa có: SAML, đăng nhập qua Google/Facebook, passkey, giới hạn ai được vào app nào.

## Chạy trên máy

Cần PHP 8.4+, Composer, Node 24+, Docker.

```bash
cp .env.example .env        # rồi đặt DB_PASSWORD
docker compose up -d        # MySQL ở cổng 3307
composer setup
composer dev                # http://sso.localhost:8001
```

Dùng `sso.localhost` thay vì `localhost` để cookie không lẫn với app chạy ở cổng khác. Email được ghi vào `storage/logs/laravel.log`.

Quản trị viên đầu tiên: đăng ký như bình thường, chạy lệnh dưới, rồi bật xác thực 2 bước ở trang Bảo mật.

```bash
php artisan sso:admin ban@example.com
```

Kiểm tra: `composer test` (database `sso_test`), `npm run types`, `vendor/bin/pint --test`.

## Kết nối một app

Vào **Quản trị → Ứng dụng kết nối → Thêm ứng dụng**, chép client ID, secret và địa chỉ discovery vào thư viện OIDC của app.

| Bước | Địa chỉ |
|---|---|
| Cấu hình tự động | `GET /.well-known/openid-configuration` |
| Đăng nhập | `GET /oauth/authorize`, scope `openid profile email`, kèm `state`, `nonce` và PKCE `S256` (bắt buộc) |
| Đổi mã lấy token | `POST /oauth/token` |
| Thông tin người dùng | `GET /oauth/userinfo` |
| Đăng xuất | `GET` hoặc `POST /oauth/logout?id_token_hint=…&post_logout_redirect_uri=…` |

Quy tắc phía app:

- Lưu `sub` vào một cột riêng (ví dụ `sso_id`, unique) và tìm người dùng theo cột này. Email có thể đổi, `sub` thì không.
- Chỉ ghép tài khoản cũ theo email ở lần đăng nhập SSO đầu tiên, khi `email_verified` là `true` và email ở app cũng đã xác minh.
- Kiểm tra `state` và `nonce`. Nếu gửi `max_age` thì kiểm tra cả `auth_time`.
- Muốn người dùng bị đăng xuất khỏi app khi đăng xuất SSO hoặc bị khoá: khai báo "Địa chỉ nhận tin đăng xuất", lưu `sid` cùng phiên của app. SSO sẽ `POST` tới đó một `logout_token`; kiểm tra chữ ký, `iss`, `aud`, `exp`, `events` rồi xoá phiên có `sid` tương ứng. App không khai báo thì phiên của nó sống tới khi tự hết hạn.

## Đưa lên máy chủ

```bash
cp .env.production.example .env.production   # điền APP_KEY, APP_URL, khoá ký, DB_PASSWORD, MAIL_*
docker compose -f compose.prod.yaml --env-file .env.production up -d --build
docker compose -f compose.prod.yaml --env-file .env.production exec web php artisan sso:admin ban@example.com
```

Tạo khoá ký, rồi viết mỗi khoá trên một dòng với `\n`:

```bash
openssl genrsa -out private.pem 4096 && openssl rsa -in private.pem -pubout -out public.pem
awk 'BEGIN{ORS="\\n"}1' private.pem
```

Lệnh trên chạy bốn dịch vụ: web (cổng 8080, chỉ nghe trên `127.0.0.1`), worker, scheduler và MySQL. Đặt một reverse proxy có HTTPS (Caddy, Nginx) phía trước, chuyển tiếp `Host`, `X-Forwarded-For` và `X-Forwarded-Proto`. Proxy phải **ghi đè** `X-Forwarded-For` bằng IP thật, vì giới hạn số lần đăng nhập và nhật ký dựa vào nó.

- **Worker bắt buộc phải chạy**: tin đăng xuất và email cảnh báo đi qua hàng đợi.
- **Sao lưu** database, `APP_KEY` và khoá ký. Mất `APP_KEY` thì xác thực 2 bước của mọi người hỏng.
- **Theo dõi** `GET /up` và bảng `failed_jobs`.
- **Đổi khoá ký**: chuyển khoá công khai cũ sang `PASSPORT_PREVIOUS_PUBLIC_KEY`, đặt cặp khoá mới, khởi động lại. `id_token` cũ vẫn kiểm tra được; access token cũ hết hiệu lực, app dùng refresh token để lấy cái mới. Chạy không có Docker thì dùng `php artisan sso:rotate-keys`.
- `POST /oauth/token` giới hạn 60 lần mỗi phút cho mỗi IP máy chủ gọi tới.
# fosso
