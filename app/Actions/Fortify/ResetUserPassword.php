<?php

namespace App\Actions\Fortify;

use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\SecurityAlert;
use App\Sso\Sessions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and reset the user's forgotten password.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        $user->forceFill([
            'password' => Hash::make($input['password']),
            // Link đặt lại chỉ gửi tới email này, nên mở được link là đã chứng minh giữ email.
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        Sessions::endAll($user);
        AuditLog::record('password_reset', $user);
        $user->notify(new SecurityAlert('Mật khẩu đã được đặt lại', 'Mật khẩu tài khoản của bạn vừa được đặt lại qua email. Mọi thiết bị đã bị đăng xuất.'));
    }
}
