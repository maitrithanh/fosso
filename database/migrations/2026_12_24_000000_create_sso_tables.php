<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->boolean('is_admin')->default(false);
            $table->timestamp('locked_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
        });

        // Mỗi dòng là một trình duyệt đang đăng nhập SSO; id chính là claim `sid`.
        Schema::create('login_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('last_seen_at')->index();
            $table->timestamps();
        });

        // App nào đã đăng nhập qua phiên nào, để báo đăng xuất cho đúng app.
        Schema::create('client_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('login_session_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('client_id')->constrained('oauth_clients')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['login_session_id', 'client_id']);
        });

        // Không đặt khoá ngoại: nhật ký phải còn lại khi người dùng hoặc app bị xoá.
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->uuid('client_id')->nullable();
            $table->string('event', 50);
            $table->json('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->index();
            $table->index(['user_id', 'created_at']);
            $table->index(['event', 'created_at']);
        });

        Schema::table('oauth_clients', function (Blueprint $table) {
            $table->string('home_url', 500)->nullable();
            $table->string('backchannel_logout_uri', 500)->nullable();
            $table->boolean('skip_consent')->default(true);
        });

        Schema::table('oauth_auth_codes', fn (Blueprint $table) => $table->uuid('sid')->nullable());
    }

    public function down(): void
    {
        Schema::table('oauth_auth_codes', fn (Blueprint $table) => $table->dropColumn('sid'));
        Schema::table('oauth_clients', fn (Blueprint $table) => $table->dropColumn(['home_url', 'backchannel_logout_uri', 'skip_consent']));
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('client_sessions');
        Schema::dropIfExists('login_sessions');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn([
            'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'is_admin', 'locked_at', 'last_login_at',
        ]));
    }
};
