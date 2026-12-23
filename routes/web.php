<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\OidcController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/oauth/logout', [OidcController::class, 'logout'])->name('oidc.logout');

Route::middleware('auth')->controller(AccountController::class)->name('account.')->group(function () {
    Route::get('/', 'apps')->name('apps');
    Route::delete('/apps/{client}', 'disconnect')->name('apps.disconnect');
    Route::get('/profile', 'profile')->name('profile');
    Route::get('/activity', 'activity')->name('activity');

    Route::middleware('password.confirm')->group(function () {
        Route::get('/security', 'security')->name('security');
        Route::delete('/sessions', 'destroyOtherSessions')->name('sessions.destroy-others');
        Route::delete('/sessions/{session}', 'destroySession')->name('sessions.destroy');
    });
});

Route::middleware(['auth', 'verified', EnsureAdmin::class, 'password.confirm'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::get('/audit', Admin\AuditController::class)->name('audit');

    Route::controller(Admin\UserController::class)->prefix('users')->name('users.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{user}', 'show')->name('show');
        Route::post('/{user}/lock', 'lock')->name('lock');
        Route::delete('/{user}/lock', 'unlock')->name('unlock');
        Route::post('/{user}/logout', 'logout')->name('logout');
        Route::put('/{user}/admin', 'admin')->name('admin');
        Route::delete('/{user}/two-factor', 'resetTwoFactor')->name('two-factor');
        Route::post('/{user}/password-reset', 'sendPasswordReset')->name('password-reset');
    });

    Route::controller(Admin\ClientController::class)->prefix('clients')->name('clients.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{client}', 'show')->name('show');
        Route::put('/{client}', 'update')->name('update');
        Route::post('/{client}/secret', 'rotateSecret')->name('secret');
        Route::delete('/{client}', 'destroy')->name('destroy');
    });
});
