<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** A paid team package. The buyer manages it from a private page, inviting one person for each seat. */
class TeamPurchase extends Model
{
    protected $fillable = ['order_id', 'team_package_id', 'course_id', 'seats'];

    protected $casts = ['seats' => 'integer'];

    protected static function booted(): void
    {
        static::creating(fn (TeamPurchase $purchase) => $purchase->token = $purchase->token ?: Str::random(48));
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(TeamSeat::class)->orderBy('id');
    }

    /** The same seats under the name the page addresses use. */
    public function seats(): HasMany
    {
        return $this->hasMany(TeamSeat::class);
    }

    public function seatsLeft(): int
    {
        return max(0, $this->seats - $this->members()->count());
    }

    public function manageUrl(): string
    {
        return route('team.manage', ['purchase' => $this->token]);
    }
}
