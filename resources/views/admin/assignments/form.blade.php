@extends('layouts.admin')
@section('title', $assignment->exists ? 'Edit assignment' : 'Add an assignment')

@section('content')
<div class="head">
    <div>
        <h1>{{ $assignment->exists ? 'Edit assignment' : 'Add an assignment' }}</h1>
        <p class="sub">{{ $course->title }}</p>
    </div>
    <a class="btn btn--plain" href="{{ route('admin.content.index', $course) }}">Back to course content</a>
</div>
<div class="panel">
    <form method="post" action="{{ $assignment->exists ? route('admin.assignments.update', $assignment) : route('admin.assignments.store', $course) }}" class="form" style="max-width: none">
        @csrf
        @if ($assignment->exists) @method('put') @endif
        <div class="field">
            <label for="title">Assignment title</label>
            <input id="title" name="title" type="text" value="{{ old('title', $assignment->title) }}" required>
        </div>
        <div class="form__row">
            <div class="field">
                <label for="module_id">Where it appears</label>
                <select id="module_id" name="module_id">
                    <option value="">At the end of the course (final assignment)</option>
                    @foreach ($course->modules as $module)
                        <option value="{{ $module->id }}" @selected((int) old('module_id', $assignment->module_id) === $module->id)>After {{ $module->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="max_mark">Marked out of</label>
                <input id="max_mark" name="max_mark" type="number" min="1" max="1000" value="{{ old('max_mark', $assignment->max_mark) }}" required>
            </div>
            <div class="field">
                <label for="pass_mark">Pass mark (%)</label>
                <input id="pass_mark" name="pass_mark" type="number" min="1" max="100" value="{{ old('pass_mark', $assignment->pass_mark) }}" required>
            </div>
        </div>
        <div class="field">
            <label for="instructions">What the student must do</label>
            <textarea id="instructions" name="instructions" rows="14">{{ old('instructions', $assignment->instructions) }}</textarea>
            <small>Start a line with ## for a heading. Start lines with - for a bulleted list, or with 1. 2. 3. for a numbered list. Leave an empty line between paragraphs.</small>
        </div>
        <label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $assignment->is_published))> Show this assignment to students</label>
        <div class="form__actions"><button class="btn" type="submit">Save assignment</button></div>
    </form>
</div>
@if ($assignment->exists)
    <div class="panel">
        <form method="post" action="{{ route('admin.assignments.destroy', $assignment) }}" onsubmit="return confirm('Delete this assignment and all the work students handed in for it? This cannot be undone.')">
            @csrf @method('delete')
            <button class="btn btn--plain" type="submit">Delete this assignment</button>
        </form>
    </div>
@endif
@endsection
