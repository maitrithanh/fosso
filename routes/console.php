<?php

use App\Models\AuditLog;
use App\Models\Client;
use App\Models\LoginSession;
use App\Models\User;
use App\Oidc\Keys;
use App\Sso\SafeUrl;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Laravel\Passport\Passport;

// Dọn mã, token hết hạn, phiên cũ và nhật ký quá hạn giữ.
Schedule::command('passport:purge')->daily()->onOneServer();
Schedule::command('model:prune', ['--model' => [AuditLog::class, LoginSession::class]])->daily()->onOneServer();
Schedule::command('auth:clear-resets')->daily()->onOneServer();

Artisan::command('sso:logout-uris {client : Client ID} {uri* : Các địa chỉ, thay toàn bộ danh sách cũ}', function (string $client, array $uri) {
    $validator = Validator::make(['uri' => $uri], ['uri.*' => [new SafeUrl]]);

    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }

    if (! $model = Client::find($client)) {
        $this->error('Không tìm thấy client.');

        return 1;
    }

    $model->update(['post_logout_redirect_uris' => $uri]);
    $this->info("Đã lưu cho {$model->name}.");
})->purpose('Đặt các địa chỉ được phép quay về sau khi đăng xuất');

Artisan::command('sso:admin {email}', function (string $email) {
    if (! $user = User::firstWhere('email', $email)) {
        $this->error('Chưa có tài khoản với email này. Hãy đăng ký trước.');

        return 1;
    }

    $user->forceFill(['is_admin' => true])->save();
    AuditLog::record('admin_granted', $user);
    $this->info("{$user->email} đã là quản trị viên. Cần bật xác thực 2 bước để vào /admin.");
})->purpose('Cấp quyền quản trị cho một tài khoản');

Artisan::command('sso:rotate-keys', function () {
    if (config('passport.private_key')) {
        $this->error('Khoá đang đặt bằng biến môi trường. Hãy chuyển PASSPORT_PUBLIC_KEY sang PASSPORT_PREVIOUS_PUBLIC_KEY rồi đặt cặp khoá mới.');

        return 1;
    }

    file_put_contents(Passport::keyPath(Keys::PREVIOUS), Keys::publicKey());
    $this->call('passport:keys', ['--force' => true]);
    $this->info('Đã đổi khoá. Khoá công khai cũ vẫn nằm trong JWKS tới lần đổi sau. Khởi động lại các tiến trình đang chạy.');
})->purpose('Đổi khoá ký token, vẫn giữ khoá công khai cũ để kiểm tra token đã phát');
