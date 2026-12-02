<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One quiz question. Three types:
 *  - choice: several answers, one of them correct;
 *  - truefalse: a statement that is true or false (kept as two answers, "True" and "False");
 *  - blank: the student types the answer, which is compared with the accepted answers.
 */
class Question extends Model
{
    public const TYPES = ['choice' => 'Multiple choice', 'truefalse' => 'True or false', 'blank' => 'Fill in the blank'];

    protected $fillable = ['quiz_id', 'text', 'explanation', 'position', 'type', 'marks', 'accepted'];

    protected $casts = ['position' => 'integer', 'marks' => 'integer'];

    protected $attributes = ['type' => 'choice', 'marks' => 1];

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('position')->orderBy('id');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? self::TYPES['choice'];
    }

    /** The accepted answers of a fill-in-the-blank question. */
    public function acceptedAnswers(): array
    {
        return array_values(array_filter(array_map('trim', explode('|', (string) $this->accepted)), fn ($answer) => $answer !== ''));
    }

    /**
     * Is this answer right? For choice and true-or-false questions the answer is an option id; for a
     * blank it is what the student typed, compared without regard to capitals, extra spaces or a final full stop.
     */
    public function isCorrect(mixed $answer): bool
    {
        if ($this->type === 'blank') {
            $clean = fn ($text) => mb_strtolower(rtrim(trim(preg_replace('/\s+/', ' ', (string) $text)), '.'));

            return $answer !== null && $clean($answer) !== '' && in_array($clean($answer), array_map($clean, $this->acceptedAnswers()), true);
        }

        return (bool) $this->options->firstWhere('id', (int) $answer)?->is_correct;
    }

    /** The right answer in words, for showing after the quiz. */
    public function correctAnswerText(): string
    {
        return $this->type === 'blank' ? implode(' or ', $this->acceptedAnswers()) : (string) $this->options->firstWhere('is_correct', true)?->text;
    }

    /** What the student answered, in words. */
    public function answerText(mixed $answer): string
    {
        if ($answer === null || $answer === '') {
            return 'No answer';
        }

        return $this->type === 'blank' ? (string) $answer : ($this->options->firstWhere('id', (int) $answer)?->text ?? 'No answer');
    }
}
