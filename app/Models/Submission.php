<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One file a student handed in for an assignment, with the facilitator's mark and feedback once marked. */
class Submission extends Model
{
    use Concerns\Audited;

    public const STATUSES = ['submitted' => 'Waiting to be marked', 'marked' => 'Marked', 'resubmit' => 'Sent back to the student'];

    protected $fillable = ['assignment_id', 'student_id', 'original_name', 'path', 'mime', 'size', 'comment', 'status', 'mark', 'feedback', 'marked_by', 'marked_at'];

    protected $casts = ['mark' => 'integer', 'marked_at' => 'datetime'];

    protected $attributes = ['status' => 'submitted'];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function percent(): ?int
    {
        return $this->mark === null ? null : (int) round($this->mark / max(1, $this->assignment->max_mark) * 100);
    }

    public function passed(): bool
    {
        return $this->status === 'marked' && $this->percent() >= $this->assignment->pass_mark;
    }

    public function sizeLabel(): string
    {
        return $this->size >= 1048576 ? round($this->size / 1048576, 1).' MB' : max(1, (int) round($this->size / 1024)).' KB';
    }
}
