<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A file a student uploaded with an application. Files are kept outside the public web folder and only staff can open them. */
class ApplicationDocument extends Model
{
    protected $fillable = ['application_id', 'kind', 'original_name', 'path', 'mime', 'size'];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function kindLabel(): string
    {
        return Application::DOCUMENTS[$this->kind] ?? ucfirst($this->kind);
    }

    public function sizeLabel(): string
    {
        return $this->size >= 1048576 ? round($this->size / 1048576, 1) . ' MB' : max(1, (int) round($this->size / 1024)) . ' KB';
    }
}
