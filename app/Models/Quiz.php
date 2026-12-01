<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A set of multiple-choice questions with a pass mark. With a module it is that module's quiz; without one it is the course's final quiz. */
class Quiz extends Model
{
    protected $fillable = ['course_id', 'module_id', 'title', 'instructions', 'pass_mark', 'max_attempts', 'is_published'];

    protected $casts = ['pass_mark' => 'integer', 'max_attempts' => 'integer', 'is_published' => 'boolean'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('position')->orderBy('id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    /** What a student has done with this quiz: attempts so far, best result, whether passed, and whether another try is allowed. */
    public function standingFor(Student $student): array
    {
        $attempts = $this->attempts()->where('student_id', $student->id)->get();
        $passed = $attempts->contains('passed', true);
        $left = $this->max_attempts === null ? null : max(0, $this->max_attempts - $attempts->count());

        return [
            'attempts' => $attempts->count(),
            'best' => $attempts->max('percent'),
            'passed' => $passed,
            'left' => $left,
            'canTry' => ! $passed && $left !== 0,
        ];
    }
}
