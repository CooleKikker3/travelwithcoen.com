<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** A login of the Android app (one per phone). Only the hash is stored; the phone keeps the token itself. */
#[Fillable(['user_id', 'name', 'token', 'last_used_at'])]
class AppToken extends Model
{
    protected function casts(): array
    {
        return ['last_used_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Creates a token for this user and returns the plain text (shown to the phone once). */
    public static function issue(User $user, string $name): string
    {
        $plain = Str::random(48);
        static::create(['user_id' => $user->id, 'name' => $name, 'token' => hash('sha256', $plain)]);

        return $plain;
    }

    public static function findByPlain(?string $plain): ?self
    {
        return filled($plain) ? static::where('token', hash('sha256', $plain))->first() : null;
    }
}
