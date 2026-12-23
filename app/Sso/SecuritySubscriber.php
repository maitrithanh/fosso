<?php

namespace App\Sso;

use App\Models\AuditLog;
use App\Models\LoginSession;
use App\Models\User;
use App\Notifications\SecurityAlert;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;

/** Gắn mỗi lần đăng nhập với một phiên SSO, ghi nhật ký và báo cho chủ tài khoản. */
class SecuritySubscriber
{
    public function subscribe(Dispatcher $events): void
    {
        $events->listen(Login::class, $this->login(...));
        $events->listen(Logout::class, $this->logout(...));
        $events->listen(Failed::class, fn (Failed $e) => $e->guard === 'web'
            && AuditLog::record('login_failed', $e->user, ['email' => Str::limit((string) ($e->credentials['email'] ?? ''), 255, '')]));
        $events->listen(Lockout::class, fn (Lockout $e) => AuditLog::record('login_throttled', null, ['email' => Str::limit((string) $e->request->input('email'), 255, '')]));
        $events->listen(Registered::class, fn (Registered $e) => AuditLog::record('registered', $e->user));
        $events->listen(Verified::class, fn (Verified $e) => AuditLog::record('email_verified', $e->user));
        $events->listen(TwoFactorAuthenticationFailed::class, fn ($e) => AuditLog::record('two_factor_failed', $e->user));
        $events->listen(RecoveryCodeReplaced::class, function ($e) {
            AuditLog::record('recovery_code_used', $e->user);
            $e->user->notify(new SecurityAlert('Mã khôi phục đã được dùng', 'Một mã khôi phục vừa được dùng để đăng nhập tài khoản của bạn.'));
        });
        $events->listen(TwoFactorAuthenticationConfirmed::class, function ($e) {
            AuditLog::record('two_factor_enabled', $e->user);
            $e->user->notify(new SecurityAlert('Đã bật xác thực 2 bước', 'Xác thực 2 bước vừa được bật cho tài khoản của bạn.'));
        });
        $events->listen(TwoFactorAuthenticationDisabled::class, function ($e) {
            AuditLog::record('two_factor_disabled', $e->user);
            $e->user->notify(new SecurityAlert('Đã tắt xác thực 2 bước', 'Xác thực 2 bước vừa bị tắt cho tài khoản của bạn.'));
        });
    }

    private function login(Login $event): void
    {
        if ($event->guard !== 'web' || ! $event->user instanceof User) {
            return;
        }

        $user = $event->user;
        $guard = Auth::guard('web');

        if ($user->locked_at) {
            $guard->logoutCurrentDevice();
            AuditLog::record('login_blocked', $user);

            throw ValidationException::withMessages(['email' => 'Tài khoản đã bị khoá. Hãy liên hệ quản trị viên.']);
        }

        // Nhập lại mật khẩu theo yêu cầu của app thì giữ nguyên phiên cũ, để các app khác không bị đăng xuất.
        $previous = LoginSession::find(session('reauth.sid'));

        if ($previous && $previous->user_id !== $user->id) {
            Sessions::end($previous);
            $previous = null;
        }

        if (! $previous) {
            $this->alertOnNewDevice($user);
        }

        session(['sid' => ($previous ?? LoginSession::start($user))->id]);

        // Vào lại nhờ cookie "ghi nhớ" thì không tính là vừa nhập mật khẩu.
        if (! $guard->viaRemember()) {
            session(['auth_time' => now()->timestamp]);
            session()->passwordConfirmed();
        }

        User::withoutTimestamps(fn () => $user->forceFill(['last_login_at' => now()])->saveQuietly());
        AuditLog::record('login', $user, $guard->viaRemember() ? ['remembered' => true] : []);
    }

    private function logout(Logout $event): void
    {
        if ($event->guard !== 'web' || ! $event->user) {
            return;
        }

        if ($session = LoginSession::find(session('sid'))) {
            Sessions::end($session);
        }

        AuditLog::record('logout', $event->user);
    }

    private function alertOnNewDevice(User $user): void
    {
        $logins = AuditLog::where('user_id', $user->id)->where('event', 'login');
        $agent = mb_substr((string) request()->userAgent(), 0, 500);

        if ((clone $logins)->exists() && ! $logins->where('user_agent', $agent)->exists()) {
            $user->notify(new SecurityAlert('Đăng nhập từ thiết bị mới', 'Tài khoản của bạn vừa đăng nhập từ một trình duyệt chưa từng dùng, địa chỉ IP '.request()->ip().'.'));
        }
    }
}
