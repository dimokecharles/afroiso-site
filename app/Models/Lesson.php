<?php

namespace App\Models;

use App\Support\SimpleText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One lesson: text, optionally a video (a YouTube or Vimeo link) and files to download. */
class Lesson extends Model
{
    protected $fillable = ['module_id', 'title', 'body', 'video_url', 'minutes', 'position', 'is_published'];

    protected $casts = ['position' => 'integer', 'minutes' => 'integer', 'is_published' => 'boolean'];

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(LessonFile::class)->orderBy('id');
    }

    public function bodyHtml(): string
    {
        return SimpleText::toHtml($this->body);
    }

    /**
     * The address that plays the video inside the lesson page, for YouTube and Vimeo links.
     * Null for any other link, which is then shown as an ordinary link.
     */
    public function videoEmbedUrl(): ?string
    {
        $url = trim((string) $this->video_url);

        if (preg_match('~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{6,20})~', $url, $match)) {
            return 'https://www.youtube-nocookie.com/embed/' . $match[1] . '?rel=0';
        }

        if (preg_match('~^https?://(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d{5,15})(?:/([a-f0-9]{6,20}))?~', $url, $match)) {
            return 'https://player.vimeo.com/video/' . $match[1] . (isset($match[2]) ? '?h=' . $match[2] : '');
        }

        return null;
    }
}
