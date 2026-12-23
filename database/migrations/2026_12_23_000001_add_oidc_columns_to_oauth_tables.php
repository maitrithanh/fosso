<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oauth_auth_codes', fn (Blueprint $table) => $table->unsignedBigInteger('auth_time')->nullable());
        Schema::table('oauth_clients', fn (Blueprint $table) => $table->text('post_logout_redirect_uris')->nullable());
    }

    public function down(): void
    {
        Schema::table('oauth_auth_codes', fn (Blueprint $table) => $table->dropColumn('auth_time'));
        Schema::table('oauth_clients', fn (Blueprint $table) => $table->dropColumn('post_logout_redirect_uris'));
    }
};
