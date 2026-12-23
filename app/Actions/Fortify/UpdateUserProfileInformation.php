<?php

namespace App\Actions\Fortify;

use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\SecurityAlert;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /** @param  array<string, string>  $input */
    public function update(User $user, array $input): void
    {
        $emailChanged = ($input['email'] ?? null) !== $user->email;

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            // Đổi email là đổi luôn nơi nhận link đặt lại mật khẩu, nên phải nhập mật khẩu.
            'current_password' => $emailChanged ? ['required', 'string', 'current_password:web'] : ['nullable'],
        ])->validate();

        $oldEmail = $user->email;
        $user->forceFill(['name' => $data['name'], 'email' => $data['email']]);

        if (! $emailChanged) {
            $user->save();
            AuditLog::record('profile_updated', $user);

            return;
        }

        $user->forceFill(['email_verified_at' => null])->save();
        $user->sendEmailVerificationNotification();
        AuditLog::record('email_changed', $user, ['from' => $oldEmail, 'to' => $user->email]);
        Notification::route('mail', $oldEmail)
            ->notify(new SecurityAlert('Email tài khoản đã được đổi', "Email đăng nhập vừa được đổi sang {$user->email}."));
    }
}
