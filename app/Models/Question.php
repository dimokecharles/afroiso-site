<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One multiple-choice question. Exactly one of its options is correct. */
class Question extends Model
{
    protected $fillable = ['quiz_id', 'text', 'explanation', 'position'];

    protected $casts = ['position' => 'integer'];

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('position')->orderBy('id');
    }
}
