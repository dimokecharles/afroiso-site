<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * One run of a course: its dates, and optionally its own fee and number of seats.
 * The course's "start date" on the website is always its next open intake.
 */
class Intake extends Model
{
    use Concerns\Audited;

    protected $fillable = ['course_id', 'starts_on', 'ends_on', 'fee', 'seats', 'is_open'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'fee' => 'decimal:2', 'seats' => 'integer', 'is_open' => 'boolean'];

    protected static function booted(): void
    {
        static::saved(fn (Intake $intake) => $intake->course?->syncStartDate());
        static::deleted(fn (Intake $intake) => $intake->course?->syncStartDate());
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function enrolments(): HasMany
    {
        return $this->hasMany(Order::class)->where('type', 'enrolment');
    }

    /** Intakes people can still enrol on: open, and not started yet. */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('is_open', true)->whereDate('starts_on', '>=', Carbon::today())->orderBy('starts_on');
    }

    public function label(): string
    {
        return $this->starts_on->format('j F Y').($this->ends_on ? ' to '.$this->ends_on->format('j F Y') : '');
    }

    /** Seats still free, counting paid enrolments only. Null when the intake has no limit. */
    public function seatsLeft(): ?int
    {
        if ($this->seats === null) {
            return null;
        }

        return max(0, $this->seats - $this->enrolments()->where('status', 'paid')->count());
    }

    public function isFull(): bool
    {
        return $this->seatsLeft() === 0;
    }

    public function canEnrol(): bool
    {
        return $this->is_open && $this->starts_on->gte(Carbon::today()) && ! $this->isFull();
    }

    /** Once a day, move every course's start date on to its next intake, so a date that has passed does not stay on the website. */
    public static function refreshStartDates(): void
    {
        if (Cache::add('intakes:start-dates:'.Carbon::today()->toDateString(), true, now()->addDay())) {
            Course::has('intakes')->get()->each->syncStartDate();
        }
    }
}
