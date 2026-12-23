<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Controllers\AuthorizationController;
use App\Http\Responses\LogoutResponse;
use App\Models\Client;
use App\Oidc\AuthCodeRepository;
use App\Oidc\IdTokenResponse;
use App\Sso\SecuritySubscriber;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Fortify;
use Laravel\Passport\Bridge\AuthCodeRepository as PassportAuthCodeRepository;
use Laravel\Passport\Http\Controllers\AuthorizationController as PassportAuthorizationController;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Passport::$deviceCodeGrantEnabled = false;
        $this->app->bind(PassportAuthCodeRepository::class, AuthCodeRepository::class);
        $this->app->bind(PassportAuthorizationController::class, AuthorizationController::class);
        $this->app->when(AuthorizationController::class)->needs(StatefulGuard::class)->give(fn () => Auth::guard('web'));

        config(['inertia.history.encrypt' => true, 'inertia.ssr.enabled' => false]);
    }

    public function boot(): void
    {
        // Link trong email và discovery luôn theo APP_URL, không theo header Host do bên gọi gửi lên.
        URL::forceRootUrl(config('app.url'));
        URL::forceHttps(str_starts_with(config('app.url'), 'https://'));

        // Production kiểm tra thêm mật khẩu đã lộ qua haveibeenpwned.com (chỉ gửi 5 ký tự đầu của mã băm).
        Password::defaults(fn () => $this->app->isProduction() ? Password::min(8)->uncompromised() : Password::min(8));

        Event::subscribe(SecuritySubscriber::class);

        $this->configurePassport();
        $this->configureFortify();
    }

    private function configurePassport(): void
    {
        Passport::useClientModel(Client::class);
        Passport::useAuthorizationServerResponseType(new IdTokenResponse);
        Passport::tokensCan(['openid' => 'Xác nhận danh tính của bạn', 'profile' => 'Xem tên của bạn', 'email' => 'Xem địa chỉ email của bạn']);
        Passport::tokensExpireIn(now()->addHour());
        Passport::refreshTokensExpireIn(now()->addDays(30));
        Passport::authorizationView(fn (array $params) => Inertia::render('auth/Consent', [
            'client' => $params['client']->name,
            'scopes' => array_map(fn ($scope) => $scope->description, $params['scopes']),
            'authToken' => $params['authToken'],
            'action' => route('passport.authorizations.approve', array_filter(['nonce' => $params['request']->query('nonce')]), false),
        ]));
    }

    private function configureFortify(): void
    {
        $this->app->singleton(LogoutResponseContract::class, LogoutResponse::class);

        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::loginView(fn () => Inertia::render('auth/Login', ['canRegister' => config('sso.registration')]));
        Fortify::registerView(fn () => Inertia::render('auth/Register'));
        Fortify::requestPasswordResetLinkView(fn () => Inertia::render('auth/ForgotPassword'));
        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/ResetPassword', [
            'token' => $request->route('token'),
            'email' => $request->string('email')->value(),
        ]));
        Fortify::verifyEmailView(fn () => Inertia::render('auth/VerifyEmail'));
        Fortify::confirmPasswordView(fn () => Inertia::render('auth/ConfirmPassword'));
        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/TwoFactorChallenge'));

        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by($request->session()->get('login.id') ?? $request->ip()));
    }
}
