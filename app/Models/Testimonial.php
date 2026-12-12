<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A quote from a client or a learner, shown on the homepage. */
class Testimonial extends Model
{
    use Concerns\Audited;

    protected $fillable = ['name', 'role', 'quote', 'photo_path', 'is_published', 'sort_order'];

    protected $casts = ['is_published' => 'boolean'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }
}
