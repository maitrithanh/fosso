<?php

use App\Http\Controllers\OidcController;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\Http\Middleware\CheckToken;

// Các địa chỉ app gọi trực tiếp, không dùng session. Không có tiền tố /api.
Route::get('/.well-known/openid-configuration', [OidcController::class, 'discovery'])->name('oidc.discovery');
Route::get('/.well-known/jwks.json', [OidcController::class, 'jwks'])->name('oidc.jwks');
// POST từ app khác không có CSRF token nên để ngoài nhóm web.
Route::post('/oauth/logout', [OidcController::class, 'logoutPost']);
Route::match(['get', 'post'], '/oauth/userinfo', [OidcController::class, 'userinfo'])
    ->middleware(['auth:api', CheckToken::using('openid')])->name('oidc.userinfo');
