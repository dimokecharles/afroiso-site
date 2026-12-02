<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One try at a quiz by one student, with the answers given and the mark. */
class QuizAttempt extends Model
{
    protected $fillable = ['quiz_id', 'student_id', 'score', 'total', 'percent', 'passed', 'answers', 'timed_out'];

    protected $casts = ['passed' => 'boolean', 'timed_out' => 'boolean', 'answers' => 'array', 'score' => 'integer', 'total' => 'integer', 'percent' => 'integer'];

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
