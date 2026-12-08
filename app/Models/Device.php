<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * A piket-desk phone or tablet, identified by a secret kept in its (encrypted, HttpOnly) cookie.
 */
#[Fillable(['name', 'token_hash', 'last_used_at'])]
#[Hidden(['token_hash'])]
class Device extends Model
{
    public const COOKIE = 'piket_device';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['last_used_at' => 'datetime'];
    }

    /**
     * @return array{self, string} The stored device and the plain token to put in its cookie.
     */
    public static function register(string $name): array
    {
        $token = Str::random(64);

        return [self::query()->create(['name' => $name, 'token_hash' => hash('sha256', $token)]), $token];
    }

    public static function fromRequest(Request $request): ?self
    {
        $token = $request->cookie(self::COOKIE);

        return is_string($token) && $token !== ''
            ? self::query()->where('token_hash', hash('sha256', $token))->first()
            : null;
    }
}
