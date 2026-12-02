<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A set of multiple-choice questions with a pass mark. With a module it is that module's quiz; without one it is the course's final quiz. */
class Quiz extends Model
{
    protected $fillable = ['course_id', 'module_id', 'title', 'instructions', 'pass_mark', 'max_attempts', 'is_published', 'time_limit'];

    protected $casts = ['pass_mark' => 'integer', 'max_attempts' => 'integer', 'is_published' => 'boolean', 'time_limit' => 'integer'];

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

    /** Seconds allowed after the time limit before late answers are refused, to allow for a slow connection. */
    public const GRACE_SECONDS = 60;

    /** When this student started the quiz, for a timed quiz. Null when they have not started. */
    public function startedAt(Student $student): ?\Illuminate\Support\Carbon
    {
        $value = \Illuminate\Support\Facades\DB::table('quiz_starts')->where('quiz_id', $this->id)->where('student_id', $student->id)->value('started_at');

        return $value ? \Illuminate\Support\Carbon::parse($value) : null;
    }

    public function start(Student $student): void
    {
        \Illuminate\Support\Facades\DB::table('quiz_starts')->insertOrIgnore(['quiz_id' => $this->id, 'student_id' => $student->id, 'started_at' => now()]);
    }

    public function clearStart(Student $student): void
    {
        \Illuminate\Support\Facades\DB::table('quiz_starts')->where('quiz_id', $this->id)->where('student_id', $student->id)->delete();
    }

    public function totalMarks(): int
    {
        return (int) $this->questions()->sum('marks');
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
