<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * A student's portal account. Students log in separately from staff, at /student/login.
 * The account is created when they register and switched on once their first enrolment is paid.
 */
class Student extends Authenticatable
{
    protected $fillable = [
        'name', 'email', 'password', 'date_of_birth', 'nationality', 'phone', 'whatsapp',
        'address', 'country', 'employer', 'job_title', 'contact_id', 'notify_email',
        'id_type', 'id_number', 'qualification_level', 'qualification_institution', 'qualification_year',
    ];

    public const ID_TYPES = ['national_id' => 'National ID', 'passport' => 'Passport', 'other' => 'Other identity document'];

    public const QUALIFICATIONS = [
        'secondary' => 'Secondary school (O level, A level or Matric)',
        'certificate' => 'Certificate or diploma',
        'bachelor' => "Bachelor's degree",
        'honours' => 'Honours degree',
        'masters' => "Master's degree",
        'doctorate' => 'Doctorate (PhD)',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['is_active' => false, 'notify_email' => true];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'date_of_birth' => 'date', 'is_active' => 'boolean', 'activated_at' => 'datetime', 'last_seen_at' => 'datetime', 'last_reminded_at' => 'datetime', 'announcements_read_at' => 'datetime', 'notify_email' => 'boolean'];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class)->latest();
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /** Invoices and receipts raised for this student. */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_email', 'email')->latest();
    }

    public function idTypeLabel(): string
    {
        return self::ID_TYPES[$this->id_type] ?? 'Identity document';
    }

    public function qualificationLabel(): ?string
    {
        return self::QUALIFICATIONS[$this->qualification_level] ?? null;
    }

    /** Enrolled means an application for the course that was approved and paid. */
    public function isEnrolledOn(Course $course): bool
    {
        return $this->is_active && $this->applications()->where('course_id', $course->id)->where('status', 'enrolled')->exists();
    }

    /** The courses the student is enrolled on (paid), as course ids. */
    public function enrolledCourseIds(): array
    {
        return $this->applications()->where('status', 'enrolled')->pluck('course_id')->map(fn ($id) => (int) $id)->all();
    }

    /** Conversations the student started with their facilitator or the office. */
    public function conversations(): HasMany
    {
        return $this->hasMany(Enquiry::class)->orderByDesc('last_message_at');
    }

    public function unreadAnnouncements(): int
    {
        return Announcement::forStudent($this)->when($this->announcements_read_at, fn ($query) => $query->where('created_at', '>', $this->announcements_read_at))->count();
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class)->latest('issued_on');
    }

    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    /** The lessons of this course the student has completed, as lesson ids. */
    public function completedLessonIds(Course $course): array
    {
        return $this->progress()->whereIn('lesson_id', $course->publishedLessonIds())->pluck('lesson_id')->all();
    }

    /** How far the student is through a course: lessons done, lessons in total, and the percentage. */
    public function progressFor(Course $course): array
    {
        $total = count($course->publishedLessonIds());
        $done = count($this->completedLessonIds($course));

        return ['done' => $done, 'total' => $total, 'percent' => $total > 0 ? (int) round($done / $total * 100) : 0];
    }

    public function activate(): void
    {
        if (! $this->is_active) {
            $this->forceFill(['is_active' => true, 'activated_at' => now()])->save();
        }
    }
}
