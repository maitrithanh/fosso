<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class AuditLog extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    /** Mọi sự kiện có thể ghi; nhãn hiển thị nằm ở resources/js/lib/events.ts. */
    public const EVENTS = [
        'login', 'login_failed', 'login_blocked', 'login_throttled', 'logout', 'registered', 'email_verified',
        'password_changed', 'password_reset', 'profile_updated', 'email_changed',
        'two_factor_enabled', 'two_factor_disabled', 'two_factor_failed', 'recovery_code_used',
        'app_login', 'app_disconnected', 'session_revoked', 'sessions_revoked',
        'user_created', 'user_locked', 'user_unlocked', 'admin_granted', 'admin_revoked', 'two_factor_reset',
        'app_created', 'app_updated', 'app_secret_rotated', 'app_deleted',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    /** @param  array<string, mixed>  $meta */
    public static function record(string $event, ?User $user = null, array $meta = [], ?string $clientId = null): void
    {
        self::create([
            'event' => $event,
            'user_id' => $user?->id,
            'actor_id' => Auth::guard('web')->id() ?? $user?->id,
            'client_id' => $clientId,
            'meta' => $meta ?: null,
            'ip' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 500) ?: null,
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function prunable(): Builder
    {
        return self::where('created_at', '<', now()->subDays(config('sso.audit_days')));
    }

    /** @return array<string, mixed> */
    public function toProps(): array
    {
        return [
            'id' => $this->id,
            'event' => $this->event,
            'meta' => $this->meta,
            'ip' => $this->ip,
            'userAgent' => $this->user_agent,
            'createdAt' => $this->created_at,
            'user' => $this->user?->only('id', 'name', 'email'),
            'actor' => $this->actor_id !== $this->user_id ? $this->actor?->only('id', 'name', 'email') : null,
            'client' => $this->client?->only('id', 'name'),
        ];
    }
}
