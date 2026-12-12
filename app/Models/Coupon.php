<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A code that reduces the price of a course enrolment or a publication, by a percentage or a fixed amount.
 * It can be limited to one course, to a number of uses and to an end date.
 */
class Coupon extends Model
{
    use Concerns\Audited;

    protected $fillable = ['code', 'type', 'value', 'course_id', 'max_uses', 'expires_on', 'is_active'];

    protected $casts = ['value' => 'decimal:2', 'max_uses' => 'integer', 'expires_on' => 'date', 'is_active' => 'boolean'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function label(): string
    {
        return $this->type === 'percent' ? rtrim(rtrim(number_format((float) $this->value, 2), '0'), '.').'% off' : 'US$'.number_format((float) $this->value, 2).' off';
    }

    /** Orders that hold this code: paid ones, and unpaid ones still open. */
    public function uses(?Order $except = null): int
    {
        return Order::where('coupon_code', $this->code)->whereIn('status', ['paid', 'pending', 'failed'])->when($except, fn ($query) => $query->where('id', '!=', $except->id))->count();
    }

    /** Why this coupon cannot be used on the order, or null when it can. */
    public function problemFor(Order $order): ?string
    {
        return match (true) {
            ! $this->is_active => 'This coupon code is not active.',
            $this->expires_on && $this->expires_on->endOfDay()->isPast() => 'This coupon code has expired.',
            $order->type === 'invoice' => 'Coupon codes cannot be used on consulting invoices.',
            $order->type === 'team' => 'Coupon codes cannot be used on team packages.',
            $this->course_id && $this->course_id !== $order->course_id => 'This coupon code is for a different course.',
            $this->max_uses !== null && $this->uses($order) >= $this->max_uses => 'This coupon code has been used the maximum number of times.',
            default => null,
        };
    }

    /** The amount taken off a price. Never more than the price itself. */
    public function discountOn(float $price): float
    {
        $discount = $this->type === 'percent' ? round($price * (float) $this->value / 100, 2) : (float) $this->value;

        return max(0, min($price, $discount));
    }
}
