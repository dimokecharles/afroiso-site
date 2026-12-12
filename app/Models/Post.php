<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A blog article. */
class Post extends Model
{
    use Concerns\Audited;

    protected $fillable = ['title', 'slug', 'excerpt', 'body', 'cover_path', 'author', 'is_published', 'published_at'];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    /** Articles the public can read: switched on, and their date has arrived. Newest first. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->whereNotNull('published_at')->where('published_at', '<=', now())
            ->orderByDesc('published_at')->orderByDesc('id');
    }

    public function isLive(): bool
    {
        return $this->is_published && $this->published_at !== null && $this->published_at->lte(now());
    }

    public function statusLabel(): string
    {
        if (! $this->is_published) {
            return 'Draft';
        }

        return $this->isLive() ? 'Published' : 'Scheduled';
    }

    /** The short text under the title in lists: the summary typed by staff, or the start of the article. */
    public function summary(): string
    {
        return $this->excerpt ?: Str::limit(trim(preg_replace('/\s+/', ' ', preg_replace('/^\s*(#{2,3}|-|\d+\.)\s+/m', '', (string) $this->body))), 180);
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count((string) $this->body) / 200));
    }
}
