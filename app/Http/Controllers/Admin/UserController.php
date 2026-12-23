<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\SecurityAlert;
use App\Sso\Sessions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public static function search(string $search): Builder
    {
        $like = '%'.addcslashes($search, '%_\\').'%';

        return User::where(fn ($query) => $query->where('name', 'like', $like)->orWhere('email', 'like', $like));
    }

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['locked', 'admin', 'unverified', 'no2fa'])],
        ]);
        $status = $filters['status'] ?? null;

        return Inertia::render('admin/Users', [
            'filters' => ['search' => $filters['search'] ?? null, 'status' => $status],
            'users' => (filled($filters['search'] ?? null) ? self::search($filters['search']) : User::query())
                ->when($status === 'locked', fn ($query) => $query->whereNotNull('locked_at'))
                ->when($status === 'admin', fn ($query) => $query->where('is_admin', true))
                ->when($status === 'unverified', fn ($query) => $query->whereNull('email_verified_at'))
                ->when($status === 'no2fa', fn ($query) => $query->whereNull('two_factor_confirmed_at'))
                ->latest('id')->paginate(25)->withQueryString()->through($this->props(...)),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
        ]);

        $user = User::create([...$data, 'password' => Str::random(64)]);
        AuditLog::record('user_created', $user);
        // Người dùng tự đặt mật khẩu; mở được link này cũng là bằng chứng họ giữ email đó.
        Password::sendResetLink(['email' => $user->email]);

        return redirect()->route('admin.users.show', $user)->with('success', 'Đã tạo tài khoản và gửi email đặt mật khẩu.');
    }

    public function show(User $user): Response
    {
        return Inertia::render('admin/User', [
            'user' => $this->props($user),
            'sessions' => $user->loginSessions()->active()->with('clients')->latest('last_seen_at')->get()->map->toProps(),
            'logs' => AuditLog::where('user_id', $user->id)->with('user', 'actor', 'client')->latest('id')->limit(20)->get()->map->toProps(),
        ]);
    }

    public function lock(Request $request, User $user): RedirectResponse
    {
        $this->denySelf($request, $user);
        $user->forceFill(['locked_at' => now()])->save();
        Sessions::endAll($user);
        AuditLog::record('user_locked', $user);

        return back()->with('success', 'Đã khoá tài khoản và đăng xuất khỏi mọi ứng dụng.');
    }

    public function unlock(User $user): RedirectResponse
    {
        $user->forceFill(['locked_at' => null])->save();
        AuditLog::record('user_unlocked', $user);

        return back()->with('success', 'Đã mở khoá tài khoản.');
    }

    public function logout(Request $request, User $user): RedirectResponse
    {
        $this->denySelf($request, $user);
        Sessions::endAll($user);
        AuditLog::record('sessions_revoked', $user);

        return back()->with('success', 'Đã đăng xuất người này khỏi mọi ứng dụng.');
    }

    public function admin(Request $request, User $user): RedirectResponse
    {
        // Không tự gỡ quyền của mình: nhờ vậy luôn còn ít nhất một quản trị viên.
        $this->denySelf($request, $user);
        $user->forceFill(['is_admin' => $request->validate(['is_admin' => ['required', 'boolean']])['is_admin']])->save();
        AuditLog::record($user->is_admin ? 'admin_granted' : 'admin_revoked', $user);

        return back()->with('success', $user->is_admin ? 'Đã cấp quyền quản trị.' : 'Đã gỡ quyền quản trị.');
    }

    public function resetTwoFactor(Request $request, User $user): RedirectResponse
    {
        $this->denySelf($request, $user);
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        AuditLog::record('two_factor_reset', $user);
        $user->notify(new SecurityAlert('Xác thực 2 bước đã được đặt lại', 'Quản trị viên vừa đặt lại xác thực 2 bước cho tài khoản của bạn.'));

        return back()->with('success', 'Đã đặt lại xác thực 2 bước.');
    }

    public function sendPasswordReset(User $user): RedirectResponse
    {
        $status = Password::sendResetLink(['email' => $user->email]);

        return back()->with($status === Password::ResetLinkSent ? 'success' : 'error', __($status));
    }

    private function denySelf(Request $request, User $user): void
    {
        abort_if($request->user()->is($user), 403, 'Không thể làm việc này với chính tài khoản của bạn.');
    }

    /** @return array<string, mixed> */
    private function props(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'isAdmin' => $user->is_admin,
            'verified' => $user->hasVerifiedEmail(),
            'twoFactor' => $user->hasEnabledTwoFactorAuthentication(),
            'lockedAt' => $user->locked_at,
            'lastLoginAt' => $user->last_login_at,
            'createdAt' => $user->created_at,
        ];
    }
}
