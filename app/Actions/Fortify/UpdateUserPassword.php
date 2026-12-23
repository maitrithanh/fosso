<?php

namespace App\Actions\Fortify;

use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\SecurityAlert;
use App\Sso\Sessions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserPasswords;

class UpdateUserPassword implements UpdatesUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and update the user's password.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        Validator::make($input, [
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => $this->passwordRules(),
        ], [
            'current_password.current_password' => __('The provided password does not match your current password.'),
        ])->validate();

        $user->forceFill([
            'password' => Hash::make($input['password']),
        ])->save();

        Sessions::endAll($user, exceptSid: session('sid'));
        AuditLog::record('password_changed', $user);
        $user->notify(new SecurityAlert('Mật khẩu đã được đổi', 'Mật khẩu tài khoản của bạn vừa được đổi. Các thiết bị khác đã bị đăng xuất.'));
    }
}
