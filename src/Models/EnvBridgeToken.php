<?php

namespace PrestaSafe\EnvBridge\Models;

use Illuminate\Database\Eloquent\Model;

class EnvBridgeToken extends Model
{
    protected $table = 'envbridge_tokens';

    protected $fillable = [
        'token',
        'sync_key',
        'user',
        'current_project',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'user' => 'array',
            'current_project' => 'array',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Get the current active token.
     */
    public static function current(): ?self
    {
        return static::query()
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->latest()
            ->first();
    }

    /**
     * Check if the token is expired.
     */
    public function isExpired(): bool
    {
        if ($this->expires_at === null) {
            return false;
        }

        return now()->gt($this->expires_at);
    }

    /**
     * Store a new token (removes previous tokens).
     */
    public static function store(array $data): self
    {
        static::query()->delete();

        return static::create($data);
    }
}
