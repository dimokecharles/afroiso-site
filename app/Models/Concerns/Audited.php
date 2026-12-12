<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;

/**
 * Adds a line to the activity log whenever a signed-in staff member creates, edits or deletes this kind of record.
 */
trait Audited
{
    public static function bootAudited(): void
    {
        static::created(fn ($model) => ActivityLog::recordChange($model, 'created'));
        static::updated(fn ($model) => ActivityLog::recordChange($model, 'updated'));
        static::deleted(fn ($model) => ActivityLog::recordChange($model, 'deleted'));
    }
}
