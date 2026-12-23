<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class LoginSession extends Model
{
    use HasUuids, MassPrunable;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime'];
    }

    public static function start(User $user): self
    {
        return self::create([
            'user_id' => $user->id,
            'ip' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 500),
            'last_seen_at' => now(),
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function clients(): BelongsToMany
    {
        return $this->belongsToMany(Client::class, 'client_sessions')->withTimestamps();
    }

    /** Phiên cookie đã hết hạn thì không còn tính là đang đăng nhập. */
    public function scopeActive(Builder $query): void
    {
        $query->where('last_seen_at', '>', now()->subMinutes((int) config('session.lifetime')));
    }

    public function prunable(): Builder
    {
        return self::where('last_seen_at', '<', now()->subDays(30));
    }

    /** @return array<string, mixed> */
    public function toProps(): array
    {
        return [
            'id' => $this->id,
            'ip' => $this->ip,
            'userAgent' => $this->user_agent,
            'lastSeenAt' => $this->last_seen_at,
            'createdAt' => $this->created_at,
            'current' => $this->id === session('sid'),
            'apps' => $this->clients->pluck('name'),
        ];
    }
}
