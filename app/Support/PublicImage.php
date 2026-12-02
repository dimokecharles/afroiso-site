<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Pictures shown on the public website (article covers, photos).
 * They are saved straight into public/uploads so no storage link is needed on shared hosting.
 */
class PublicImage
{
    public const RULES = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

    public static function store(UploadedFile $file): string
    {
        $name = Str::random(24) . '.' . $file->extension();
        $file->move(public_path('uploads'), $name);

        return 'uploads/' . $name;
    }

    public static function remove(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/') && ! str_contains($path, '..') && is_file(public_path($path))) {
            @unlink(public_path($path));
        }
    }
}
