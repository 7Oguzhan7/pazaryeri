<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PersonalAccessToken extends Model
{
    protected $fillable = [
        'name',
        'token',
        'abilities',
        'last_used_at',
        'expires_at',
    ];

    protected $hidden = [
        'token',
    ];

    protected function casts(): array
    {
        return [
            'abilities' => 'json',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function tokenable(): MorphTo
    {
        return $this->morphTo('tokenable');
    }

    public static function findToken(string $plainTextToken): ?self
    {
        $plainTextToken = trim($plainTextToken);

        if ($plainTextToken === '') {
            return null;
        }

        if (! str_contains($plainTextToken, '|')) {
            $candidate = static::query()
                ->where('token', hash('sha256', $plainTextToken))
                ->first();

            return $candidate && ! $candidate->isExpired() ? $candidate : null;
        }

        [$id, $rawToken] = explode('|', $plainTextToken, 2);

        if (! ctype_digit($id) || $rawToken === '') {
            return null;
        }

        $instance = static::query()->find((int) $id);

        if (! $instance || $instance->isExpired()) {
            return null;
        }

        return hash_equals($instance->token, hash('sha256', $rawToken)) ? $instance : null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
