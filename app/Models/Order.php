<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Something a customer pays for: a course enrolment, a publication order or a consulting invoice.
 * Each order has a private pay link, /pay/{token}.
 */
class Order extends Model
{
    public const TYPES = ['enrolment' => 'Course enrolment', 'publication' => 'Publication order', 'invoice' => 'Consulting invoice', 'team' => 'Team package'];

    public const STATUSES = ['pending' => 'Awaiting payment', 'paid' => 'Paid', 'failed' => 'Payment failed', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded'];

    protected $fillable = [
        'type', 'course_id', 'publication_id', 'description', 'customer_name', 'customer_email', 'customer_phone',
        'organisation', 'amount', 'currency', 'status', 'gateway', 'gateway_reference', 'paid_at', 'refunded_at', 'fulfilled_at', 'coupon_code', 'discount', 'proof_path', 'proof_name', 'proof_uploaded_at', 'team_package_id', 'notes', 'contact_id', 'project_id', 'intake_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'refunded_at' => 'datetime',
        'fulfilled_at' => 'datetime',
        'proof_uploaded_at' => 'datetime',
        'discount' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->token = $order->token ?: Str::random(48);
            $order->currency = $order->currency ?: 'USD';
            $order->status = $order->status ?: 'pending';
            $order->contact_id ??= Contact::sync($order->customer_name, $order->customer_email, $order->customer_phone, $order->organisation, 'order')?->id;
        });

        static::created(function (Order $order) {
            $order->forceFill(['reference' => 'AFR-' . $order->created_at->format('Y') . '-' . str_pad((string) $order->id, 5, '0', STR_PAD_LEFT)])->saveQuietly();
        });
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    public function teamPurchase(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(TeamPurchase::class);
    }

    public function intake(): BelongsTo
    {
        return $this->belongsTo(Intake::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function canBePaid(): bool
    {
        return in_array($this->status, ['pending', 'failed'], true);
    }

    public function markPaid(string $gateway, ?string $gatewayReference = null): void
    {
        $this->update(['status' => 'paid', 'gateway' => $gateway, 'gateway_reference' => $gatewayReference, 'paid_at' => now()]);

        // A paid team package becomes a team purchase the buyer can hand out seats from.
        if ($this->type === 'team' && ! TeamPurchase::where('order_id', $this->id)->exists()) {
            $package = TeamPackage::find($this->team_package_id);
            // The number of seats is read from the order's own description when the package has since been deleted.
            $seats = $package?->seats ?? (preg_match('/: (\d+) seats on /', (string) $this->description, $match) ? (int) $match[1] : 0);
            $purchase = TeamPurchase::create(['order_id' => $this->id, 'team_package_id' => $package?->id, 'course_id' => $this->course_id, 'seats' => $seats]);

            try {
                \Illuminate\Support\Facades\Mail::to($this->customer_email)->send(new \App\Mail\StudentNotice(
                    'Your team package is ready: ' . $this->reference,
                    'Dear ' . $this->customer_name . ",\n\nThank you. Your payment for " . $this->description . " was received.\n\nUse your private team page to give each seat to a member of your team. Each person gets an email invitation to register, with nothing more to pay. Keep the link safe: anyone who has it can manage your seats.",
                    'Open my team page',
                    $purchase->manageUrl(),
                ));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Team package email could not be sent: ' . $e->getMessage());
            }
        }

        // A paid invoice for a student application enrols the student and switches on their portal account.
        Application::with('student')->where('order_id', $this->id)->where('status', 'approved')->get()->each(function (Application $application) {
            $application->update(['status' => 'enrolled']);
            $application->student->activate();

            try {
                \Illuminate\Support\Facades\Mail::to($application->student->email)->send(new \App\Mail\ApplicationMessage($application, 'welcome'));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Welcome email could not be sent: ' . $e->getMessage());
            }
        });
    }

    /** Record that the money was given back. This does not move any money; the refund itself is made at the bank or payment provider. */
    public function markRefunded(): void
    {
        $this->update(['status' => 'refunded', 'refunded_at' => now()]);
    }

    /** A paid book or magazine order that has not been sent to the customer yet. */
    public function needsSending(): bool
    {
        return $this->type === 'publication' && $this->isPaid() && $this->fulfilled_at === null;
    }

    public function scopeToSend(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('type', 'publication')->where('status', 'paid')->whereNull('fulfilled_at');
    }

    /** The price before any coupon. "amount" is always what is left to pay. */
    public function listAmount(): float
    {
        return (float) $this->amount + (float) $this->discount;
    }

    public function applyCoupon(Coupon $coupon): void
    {
        $discount = $coupon->discountOn($this->listAmount());
        $this->update(['amount' => $this->listAmount() - $discount, 'discount' => $discount, 'coupon_code' => $coupon->code]);
    }

    public function removeCoupon(): void
    {
        $this->update(['amount' => $this->listAmount(), 'discount' => 0, 'coupon_code' => null]);
    }

    /** A customer has uploaded proof of a bank transfer and staff have not checked it yet. */
    public function hasProofToCheck(): bool
    {
        return $this->proof_path !== null && $this->canBePaid();
    }

    public function scopeProofToCheck(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->whereNotNull('proof_path')->whereIn('status', ['pending', 'failed']);
    }

    public function amountLabel(): string
    {
        return ($this->currency === 'USD' ? 'US$' : $this->currency . ' ') . number_format((float) $this->amount, 2);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function payUrl(): string
    {
        return route('pay.show', ['order' => $this->token]);
    }
}
