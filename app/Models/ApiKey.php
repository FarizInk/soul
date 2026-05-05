<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'key',
        'key_prefix',
        'last_used_at',
        'revoked_at',
    ];

    protected $hidden = [
        'key',
    ];

    protected $casts = [
        'last_used_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public static function generateKey(): array
    {
        $plainKey = 'sk_live_' . Str::random(40);
        $hashedKey = hash('sha256', $plainKey);
        $prefix = substr($plainKey, 0, 12);

        return [
            'plain' => $plainKey,
            'hashed' => $hashedKey,
            'prefix' => $prefix,
        ];
    }

    public static function findByKey(string $plainKey): ?self
    {
        $hashedKey = hash('sha256', $plainKey);

        return static::where('key', $hashedKey)
            ->whereNull('revoked_at')
            ->first();
    }

    public function markAsUsed(): void
    {
        $this->update(['last_used_at' => now()]);
    }
}
