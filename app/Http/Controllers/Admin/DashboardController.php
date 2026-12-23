<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\LoginSession;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/Dashboard', [
            'stats' => [
                'users' => User::count(),
                'activeUsers' => LoginSession::active()->distinct()->count('user_id'),
                'clients' => Client::where('revoked', false)->count(),
                'failedLogins' => AuditLog::whereIn('event', ['login_failed', 'login_blocked', 'two_factor_failed'])->where('created_at', '>', now()->subDay())->count(),
                'withoutTwoFactor' => User::whereNull('two_factor_confirmed_at')->count(),
                'locked' => User::whereNotNull('locked_at')->count(),
            ],
            'logs' => AuditLog::with('user', 'actor', 'client')->latest('id')->limit(12)->get()->map->toProps(),
        ]);
    }
}
