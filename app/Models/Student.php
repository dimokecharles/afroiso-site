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
        'address', 'country', 'employer', 'job_title', 'contact_id',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['is_active' => false];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'date_of_birth' => 'date', 'is_active' => 'boolean', 'activated_at' => 'datetime'];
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

    /** Enrolled means an application for the course that was approved and paid. */
    public function isEnrolledOn(Course $course): bool
    {
        return $this->is_active && $this->applications()->where('course_id', $course->id)->where('status', 'enrolled')->exists();
    }

    public function activate(): void
    {
        if (! $this->is_active) {
            $this->forceFill(['is_active' => true, 'activated_at' => now()])->save();
        }
    }
}
