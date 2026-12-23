<div align="center">

<img src="public/favicon.svg" width="72" height="72" alt="">

# FOSSO

**Một tài khoản cho mọi ứng dụng.**<br>
Ứng dụng web mã nguồn mở để đăng nhập một lần (SSO), tự cài trên máy chủ riêng, theo chuẩn OpenID Connect.

[![CI](https://github.com/maitrithanh/fosso/actions/workflows/ci.yml/badge.svg)](https://github.com/maitrithanh/fosso/actions/workflows/ci.yml)
[![Giấy phép: MIT](https://img.shields.io/badge/gi%E1%BA%A5y%20ph%C3%A9p-MIT-b71724)](LICENSE)
![Laravel 13](https://img.shields.io/badge/Laravel-13-b71724)
![Vue 3](https://img.shields.io/badge/Vue-3-0b4650)

[English](README.md) · **Tiếng Việt**

<img src=".github/login.webp" width="860" alt="Trang đăng nhập FOSSO với mặt trống đồng Đông Sơn">

</div>

FOSSO là một máy chủ định danh hoàn chỉnh, có giao diện web riêng. Người dùng có một tài khoản và trang để tự quản lý, quản trị viên có trang quản trị, còn ứng dụng nào hỗ trợ OpenID Connect đều dùng FOSSO để đăng nhập được.

- **Dùng được ngay:** có sẵn trang đăng nhập, trang tài khoản và trang quản trị.
- **Theo chuẩn:** ứng dụng kết nối bằng thư viện OpenID Connect thông thường.
- **Của bạn:** chạy trên máy chủ của bạn, dữ liệu nằm trong MySQL của bạn.

Giao diện bằng tiếng Việt. Đặt `APP_NAME` để hiện tên thương hiệu riêng.

## Tính năng

| Cho người dùng | Cho quản trị viên | Cho ứng dụng |
|---|---|---|
| Đăng ký, đăng nhập, quên mật khẩu, xác minh email | Tạo, khoá, đăng xuất người dùng từ xa | Luồng Authorization Code kèm PKCE `S256` |
| Xác thực 2 bước kèm mã khôi phục | Đặt lại 2 bước, cấp quyền quản trị | `id_token` ký RS256, discovery, JWKS |
| Xem và đăng xuất từng thiết bị | Thêm ứng dụng, đổi secret | Userinfo và refresh token |
| Ngắt ứng dụng, xem lịch sử hoạt động | Tìm trong nhật ký | `max_age`, `prompt`, đăng xuất từ ứng dụng |
| Email báo khi có thiết bị mới hoặc thay đổi quan trọng | | Back-channel logout |

Hiện chưa hỗ trợ SAML, đăng nhập bằng mạng xã hội, passkey và giới hạn người dùng theo từng ứng dụng.

## Cách hoạt động

```mermaid
sequenceDiagram
    actor U as Người dùng
    participant A as Ứng dụng
    participant S as FOSSO
    U->>A: Bấm "Đăng nhập"
    A->>S: /oauth/authorize (PKCE, state, nonce)
    S->>U: Hỏi đăng nhập, chỉ khi chưa có phiên
    S->>A: Chuyển về kèm mã
    A->>S: POST /oauth/token
    S->>A: id_token, access_token, refresh_token
    A->>U: Đã đăng nhập
```

## Chạy trên máy

Cần PHP 8.4+, Composer, Node 24+ và Docker.

```bash
git clone https://github.com/maitrithanh/fosso.git && cd fosso
cp .env.example .env        # rồi đặt DB_PASSWORD
docker compose up -d        # MySQL ở cổng 3307
composer setup
composer dev                # http://sso.localhost:8001
```

Mở <http://sso.localhost:8001>. Khi phát triển, email được ghi vào `storage/logs/laravel.log`.

Để có quản trị viên đầu tiên, hãy đăng ký như bình thường rồi chạy lệnh dưới. Sau đó bật xác thực 2 bước ở trang **Bảo mật** thì mới vào được `/admin`.

```bash
php artisan sso:admin ban@example.com
```

## Kết nối một ứng dụng

Vào **Quản trị → Ứng dụng kết nối → Thêm ứng dụng**, chép client ID, secret và địa chỉ discovery vào thư viện OpenID Connect của ứng dụng.

| Bước | Địa chỉ |
|---|---|
| Cấu hình tự động | `GET /.well-known/openid-configuration` |
| Đăng nhập | `GET /oauth/authorize` với scope `openid profile email`, `state`, `nonce` và PKCE `S256` (bắt buộc) |
| Đổi mã lấy token | `POST /oauth/token` |
| Thông tin người dùng | `GET /oauth/userinfo` |
| Đăng xuất | `GET` hoặc `POST /oauth/logout?id_token_hint=…&post_logout_redirect_uri=…` |

### Lưu ý khi tích hợp

- **Nhận diện người dùng bằng `sub`,** không dùng email. Email có thể đổi, `sub` thì không.
- **Chỉ tin email khi `email_verified` là `true`.**
- **Kiểm tra `state` và `nonce`.** Nếu gửi `max_age` thì kiểm tra cả `auth_time`.
- **Quản lý vai trò trong ứng dụng.** FOSSO xác nhận người đó là ai, mỗi ứng dụng tự quyết định họ được làm gì.
- **Hỗ trợ back-channel logout** để phiên của ứng dụng kết thúc cùng phiên FOSSO:
  1. Khai báo địa chỉ nhận tin đăng xuất ở FOSSO, lưu `sid` cùng phiên của ứng dụng.
  2. Khi FOSSO gửi `logout_token` tới, kiểm tra chữ ký, `iss`, `aud`, `exp` và `events`.
  3. Xoá phiên có `sid` tương ứng.

  Nếu không làm bước này, phiên của ứng dụng sống tới khi tự hết hạn.

## Đưa lên máy chủ

1. Tạo khoá ký, rồi viết mỗi khoá trên một dòng với `\n`:

   ```bash
   openssl genrsa -out private.pem 4096 && openssl rsa -in private.pem -pubout -out public.pem
   awk 'BEGIN{ORS="\\n"}1' private.pem
   awk 'BEGIN{ORS="\\n"}1' public.pem
   ```

2. Chép file cấu hình, điền `APP_KEY`, `APP_URL`, khoá ký, `DB_PASSWORD` và `MAIL_*`:

   ```bash
   cp .env.production.example .env.production
   ```

3. Chạy bốn dịch vụ web, worker, scheduler và MySQL, rồi cấp quyền quản trị cho một tài khoản đã đăng ký:

   ```bash
   docker compose -f compose.prod.yaml --env-file .env.production up -d --build
   docker compose -f compose.prod.yaml --env-file .env.production exec web php artisan sso:admin ban@example.com
   ```

4. Đặt một reverse proxy có HTTPS như Caddy hoặc Nginx trước `127.0.0.1:8080`. Chuyển tiếp `Host` và `X-Forwarded-Proto`, đồng thời **ghi đè** `X-Forwarded-For` bằng IP thật. Giới hạn số lần đăng nhập và nhật ký dựa vào IP này.

### Vận hành

- **Worker phải luôn chạy.** Tin đăng xuất và email cảnh báo đi qua hàng đợi.
- **Sao lưu** database, `APP_KEY` và khoá ký. Mất `APP_KEY` thì xác thực 2 bước của mọi người hỏng.
- **Theo dõi** `GET /up` và bảng `failed_jobs`.
- **Đổi khoá ký:** chuyển khoá công khai cũ sang `PASSPORT_PREVIOUS_PUBLIC_KEY`, đặt cặp khoá mới rồi khởi động lại. `id_token` cũ vẫn kiểm tra được. Access token cũ hết hiệu lực nên ứng dụng phải dùng refresh token. Nếu không chạy bằng Docker, dùng `php artisan sso:rotate-keys`.
- **Giới hạn:** `POST /oauth/token` nhận 60 lần mỗi phút từ mỗi IP.

## Phát triển

```bash
composer test               # dùng database sso_test
npm run types
vendor/bin/pint --test
```

Xây bằng Laravel 13, Passport, Fortify, Inertia, Vue 3, shadcn-vue, Tailwind CSS và MySQL.

## Giấy phép

[MIT](LICENSE) © 2026 maitrithanh
