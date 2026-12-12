<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A notice from staff to students: to everyone, or to the students of one course. Shown in the portal and sent by email. */
class Announcement extends Model
{
    use Concerns\Audited;

    protected $fillable = ['user_id', 'course_id', 'title', 'body', 'emailed_count'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** The announcements a student should see: those for everyone and those for the courses they are enrolled on. */
    public function scopeForStudent(Builder $query, Student $student): Builder
    {
        return $query->where(fn ($inner) => $inner->whereNull('course_id')->orWhereIn('course_id', $student->enrolledCourseIds()));
    }

    /** The students this announcement is for. */
    public function audience(): Builder
    {
        return Student::query()->where('is_active', true)->when($this->course_id, fn ($query) => $query->whereHas('applications', fn ($inner) => $inner->where('course_id', $this->course_id)->where('status', 'enrolled')));
    }
}
