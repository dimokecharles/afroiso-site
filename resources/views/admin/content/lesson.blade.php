@extends('layouts.admin')
@section('title', $lesson->exists ? 'Edit lesson' : 'Add a lesson')

@section('content')
<div class="head">
    <div>
        <h1>{{ $lesson->exists ? 'Edit lesson' : 'Add a lesson' }}</h1>
        <p class="sub">{{ $module->course->title }}: {{ $module->title }}</p>
    </div>
    <a class="btn btn--plain" href="{{ route('admin.content.index', $module->course) }}">Back to course content</a>
</div>
<div class="panel">
    <form method="post" action="{{ $lesson->exists ? route('admin.lessons.update', $lesson) : route('admin.lessons.store', $module) }}" class="form" style="max-width: none" enctype="multipart/form-data">
        @csrf
        @if ($lesson->exists) @method('put') @endif
        <div class="field">
            <label for="title">Lesson title</label>
            <input id="title" name="title" type="text" value="{{ old('title', $lesson->title) }}" required>
        </div>
        <div class="field">
            <label for="video_url">Video link (optional)</label>
            <input id="video_url" name="video_url" type="url" value="{{ old('video_url', $lesson->video_url) }}" placeholder="https://www.youtube.com/watch?v=...">
            <small>Paste the link to the video on YouTube or Vimeo. It plays inside the lesson page. Set the video to "Unlisted" there so only students with the lesson can find it.</small>
        </div>
        <div class="field">
            <label for="body">Lesson text</label>
            <textarea id="body" name="body" rows="18">{{ old('body', $lesson->body) }}</textarea>
            <small>Start a line with ## for a heading and ### for a smaller heading. Start lines with - for a bulleted list, or with 1. 2. 3. for a numbered list. Leave an empty line between paragraphs.</small>
        </div>
        <div class="form__row">
            <div class="field">
                <label for="minutes">Time needed, in minutes (optional)</label>
                <input id="minutes" name="minutes" type="number" min="1" value="{{ old('minutes', $lesson->minutes) }}">
            </div>
            <div class="field">
                <label for="position">Position in the module</label>
                <input id="position" name="position" type="number" min="0" value="{{ old('position', $lesson->position) }}">
                <small>Lower numbers come first. Leave empty to put a new lesson last.</small>
            </div>
        </div>
        <label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $lesson->is_published))> Show this lesson to students</label>

        <h2 style="margin-top: 26px">Add a file for download (optional)</h2>
        <div class="form__row">
            <div class="field">
                <label for="file">File</label>
                <input id="file" name="file" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.jpg,.jpeg,.png">
                <small>PDF, Word, Excel, PowerPoint, zip or a picture, up to 10 MB. Add one file each time you save.</small>
            </div>
            <div class="field">
                <label for="file_title">Name shown to students (optional)</label>
                <input id="file_title" name="file_title" type="text" maxlength="255" placeholder="For example: Audit checklist template">
            </div>
        </div>
        <div class="form__actions"><button class="btn" type="submit">Save lesson</button></div>
    </form>
</div>
@if ($lesson->exists)
    <div class="panel">
        <h2>Files for download</h2>
        <ul class="doc-list">
            @forelse ($lesson->files as $file)
                <li>
                    <i class="fa-solid {{ $file->icon() }}" aria-hidden="true"></i>
                    <span><a href="{{ route('admin.lesson-files.show', $file) }}">{{ $file->title }}</a>
                    <small>{{ $file->original_name }}, {{ $file->sizeLabel() }}</small></span>
                    <form method="post" action="{{ route('admin.lesson-files.destroy', $file) }}" onsubmit="return confirm('Remove this file from the lesson?')" style="margin-left: auto">
                        @csrf @method('delete')
                        <button class="link-danger" type="submit">Remove</button>
                    </form>
                </li>
            @empty
                <li>No files yet.</li>
            @endforelse
        </ul>
    </div>
@endif
@endsection
