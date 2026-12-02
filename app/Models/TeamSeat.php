<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/** One seat of a team purchase, given to a named person. Their invitation link lets them register without paying. */
class TeamSeat extends Model
{
    protected $fillable = ['team_purchase_id', 'name', 'email'];

    protected static function booted(): void
    {
        static::creating(fn (TeamSeat $seat) => $seat->token = $seat->token ?: Str::random(48));
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(TeamPurchase::class, 'team_purchase_id');
    }

    /** The registration this seat was used for. A declined registration frees the seat again. */
    public function application(): HasOne
    {
        return $this->hasOne(Application::class)->where('status', '!=', 'rejected')->latestOfMany();
    }

    public function isUsed(): bool
    {
        return $this->application()->where('status', '!=', 'unverified')->exists();
    }

    public function registerUrl(): string
    {
        return route('register.create', ['seat' => $this->token]);
    }

    public function statusLabel(): string
    {
        $application = $this->application;

        return match ($application?->status) {
            null, 'unverified' => 'Invited, not registered yet',
            'enrolled' => $application->completed_at ? 'Completed the course' : 'Enrolled',
            'submitted', 'needs-info' => 'Registered, being reviewed',
            default => $application->statusLabel(),
        };
    }
}
