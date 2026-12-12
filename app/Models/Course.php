<?php

namespace App\Models;

use App\Support\SimpleText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use Concerns\Audited;

    protected $fillable = [
        'title', 'slug', 'code', 'category', 'summary', 'description',
        'fee', 'delivery', 'start_date', 'is_published', 'sort_order',
        'outcomes', 'requirements', 'faqs', 'is_sequential',
    ];

    protected $casts = [
        'start_date' => 'date',
        'is_published' => 'boolean',
        'is_sequential' => 'boolean',
        'fee' => 'decimal:2',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('sort_order')->orderBy('title');
    }

    /** A list typed one item per line (outcomes, requirements), as an array. A leading "- " is dropped. */
    public function lines(string $field): array
    {
        return array_values(array_filter(array_map(fn ($line) => trim(preg_replace('/^\s*[-*]\s+/', '', $line)), preg_split('/\R/', (string) $this->{$field})), fn ($line) => $line !== ''));
    }

    /**
     * The course's questions and answers. They are typed as blocks separated by an empty line:
     * the first line of a block is the question and the rest is the answer.
     */
    public function faqList(): array
    {
        $list = [];
        foreach (preg_split('/\R\s*\R/', trim((string) $this->faqs)) as $block) {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $block)), fn ($line) => $line !== ''));
            if (count($lines) >= 2) {
                $list[] = ['question' => array_shift($lines), 'answer' => implode("\n", $lines)];
            }
        }

        return $list;
    }

    public function modules(): HasMany
    {
        return $this->hasMany(Module::class)->orderBy('position')->orderBy('id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class)->orderBy('id');
    }

    public function facilitators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_facilitator');
    }

    public function teamPackages(): HasMany
    {
        return $this->hasMany(TeamPackage::class)->where('is_active', true)->orderBy('seats');
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class)->orderBy('id');
    }

    /** The lessons students can see, in order. Progress is counted against these. */
    public function publishedLessonIds(): array
    {
        return $this->modules()->with(['lessons' => fn ($query) => $query->where('is_published', true)])->get()->flatMap->lessons->pluck('id')->all();
    }

    public function intakes(): HasMany
    {
        return $this->hasMany(Intake::class)->orderBy('starts_on');
    }

    /** Intakes people can still enrol on. */
    public function upcomingIntakes(): HasMany
    {
        return $this->hasMany(Intake::class)->upcoming();
    }

    /** Keep the course's start date equal to its next open intake. Courses without intakes keep the date typed on the course. */
    public function syncStartDate(): void
    {
        if ($this->intakes()->exists()) {
            $next = $this->upcomingIntakes()->first();
            $this->forceFill(['start_date' => $next?->starts_on])->saveQuietly();
        }
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function feeLabel(): string
    {
        if ($this->fee === null) {
            return 'On request';
        }

        return 'US$'.rtrim(rtrim(number_format((float) $this->fee, 2), '0'), '.');
    }

    /**
     * The full description as safe HTML. The text is plain: a line starting with "## " is a heading,
     * lines starting with "- " form a bulleted list, and everything else is a paragraph.
     */
    public function descriptionHtml(): string
    {
        return SimpleText::toHtml($this->description);
    }

    public function startLabel(): string
    {
        return $this->start_date ? $this->start_date->format('j F Y') : 'To be announced';
    }
}
