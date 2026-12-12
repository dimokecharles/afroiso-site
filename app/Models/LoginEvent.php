<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use LogicException;

/**
 * A sign-in attempt on the admin panel, successful or not. Like the activity log it is read-only.
 */
class LoginEvent extends Model
{
    public const UPDATED_AT = null;

    public const RESULTS = [
        'success' => 'Signed in',
        'failed' => 'Wrong email or password',
        'code_failed' => 'Wrong two-step code',
        'logout' => 'Signed out',
    ];

    protected $fillable = ['user_id', 'email', 'result', 'ip_address', 'user_agent'];

    protected $casts = ['created_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('The login history cannot be changed.'));
        static::deleting(fn () => throw new LogicException('The login history cannot be deleted from.'));
    }

    public static function record(string $result, ?User $user, ?string $email, Request $request): void
    {
        static::create([
            'user_id' => $user?->id,
            'email' => $email !== null ? mb_substr($email, 0, 160) : $user?->email,
            'result' => $result,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
        ]);
    }

    public function resultLabel(): string
    {
        return self::RESULTS[$this->result] ?? $this->result;
    }
}
