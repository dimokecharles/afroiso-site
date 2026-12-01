<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A student's registration for one course. It moves from submitted, through the office's review,
 * to approved (an invoice is raised) and enrolled (the invoice is paid).
 */
class Application extends Model
{
    public const STATUSES = [
        'submitted' => 'Waiting for review',
        'needs-info' => 'More information needed',
        'approved' => 'Approved, awaiting payment',
        'enrolled' => 'Enrolled',
        'rejected' => 'Not accepted',
    ];

    /** The documents a student can upload. The first two are always required; the company letter is required for sponsored students. */
    public const DOCUMENTS = [
        'id' => 'Copy of national ID or passport',
        'qualification' => 'Highest qualification or academic certificate',
        'company_letter' => 'Company letter or purchase order',
        'prerequisite' => 'Prerequisite certificate',
        'proof_of_payment' => 'Proof of payment',
    ];

    protected $fillable = ['student_id', 'course_id', 'intake_id', 'is_sponsored', 'status', 'review_note', 'reviewed_by', 'reviewed_at', 'accepted_terms_at', 'order_id'];

    protected $casts = ['is_sponsored' => 'boolean', 'reviewed_at' => 'datetime', 'accepted_terms_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(function (Application $application) {
            $application->token = $application->token ?: Str::random(48);
            $application->status = $application->status ?: 'submitted';
        });
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function intake(): BelongsTo
    {
        return $this->belongsTo(Intake::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    /** The office still has to act on it. */
    public function isOpen(): bool
    {
        return in_array($this->status, ['submitted', 'needs-info'], true);
    }

    public function reference(): string
    {
        return 'APP-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    /** The student's private page for this application: its status, and where missing documents are added. */
    public function statusUrl(): string
    {
        return route('register.status', ['application' => $this->token]);
    }

    public function fee(): ?string
    {
        return $this->intake?->fee ?? $this->course?->fee;
    }

    /** Document kinds that are required but not uploaded yet. */
    public function missingDocuments(): array
    {
        $required = ['id', 'qualification'];
        if ($this->is_sponsored) {
            $required[] = 'company_letter';
        }

        return array_values(array_diff($required, $this->documents->pluck('kind')->all()));
    }
}
