<?php

namespace App\Models;

use App\Support\SimpleText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A piece of work the student uploads for a facilitator to mark. */
class Assignment extends Model
{
    protected $fillable = ['course_id', 'module_id', 'title', 'instructions', 'max_mark', 'pass_mark', 'is_published'];

    protected $casts = ['max_mark' => 'integer', 'pass_mark' => 'integer', 'is_published' => 'boolean'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function instructionsHtml(): string
    {
        return SimpleText::toHtml($this->instructions);
    }

    /** The student's latest submission, or null when nothing has been handed in. */
    public function latestFor(Student $student): ?Submission
    {
        return $this->submissions()->where('student_id', $student->id)->latest('id')->first();
    }

    /** Work can be handed in when nothing has been handed in yet, or when the facilitator asked for it again. */
    public function canSubmit(Student $student): bool
    {
        $latest = $this->latestFor($student);

        return $latest === null || $latest->status === 'resubmit';
    }
}
