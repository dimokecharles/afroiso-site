<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A bundle of seats on one course, sold to a company at one price. */
class TeamPackage extends Model
{
    use Concerns\Audited;

    protected $fillable = ['course_id', 'title', 'seats', 'price', 'is_active'];

    protected $casts = ['seats' => 'integer', 'price' => 'decimal:2', 'is_active' => 'boolean'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(TeamPurchase::class);
    }

    public function priceLabel(): string
    {
        return 'US$'.number_format((float) $this->price, 2);
    }

    public function perSeatLabel(): string
    {
        return 'US$'.number_format((float) $this->price / max(1, $this->seats), 2);
    }
}
