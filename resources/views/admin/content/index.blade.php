@extends('layouts.admin')
@section('title', 'Course content')

@section('content')
<div class="head">
    <div>
        <h1>Course content</h1>
        <p class="sub">{{ $course->title }}</p>
    </div>
    <div class="head__actions">
        <a class="btn btn--plain" href="{{ route('admin.courses.index') }}">Back to courses</a>
        <a class="btn btn--plain" href="{{ route('admin.courses.edit', $course) }}">Course details</a>
    </div>
</div>
<p class="muted" style="margin-bottom: 20px">Enrolled students see these modules and lessons in the student portal, in this order. A lesson marked "Hidden" is not shown to students.</p>

@forelse ($modules as $module)
    <div class="panel module">
        <form method="post" action="{{ route('admin.modules.update', $module) }}" class="module__head">
            @csrf @method('put')
            <div class="field module__title">
                <label for="module-title-{{ $module->id }}">Module title</label>
                <input id="module-title-{{ $module->id }}" name="title" type="text" value="{{ $module->title }}" required>
            </div>
            <div class="field module__position">
                <label for="module-position-{{ $module->id }}">Position</label>
                <input id="module-position-{{ $module->id }}" name="position" type="number" min="0" value="{{ $module->position }}">
            </div>
            <div class="field module__summary">
                <label for="module-summary-{{ $module->id }}">Short summary (optional)</label>
                <input id="module-summary-{{ $module->id }}" name="summary" type="text" maxlength="500" value="{{ $module->summary }}">
            </div>
            <button class="btn btn--plain" type="submit">Save module</button>
        </form>
        <div class="table-wrap">
            <table class="table--compact">
                <thead><tr><th>Position</th><th>Lesson</th><th>Video</th><th>Files</th><th>Shown</th><th><span class="vh">Actions</span></th></tr></thead>
                <tbody>
                    @forelse ($module->lessons as $lesson)
                        <tr>
                            <td>{{ $lesson->position }}</td>
                            <td><a href="{{ route('admin.lessons.edit', $lesson) }}">{{ $lesson->title }}</a></td>
                            <td>{{ $lesson->video_url ? 'Yes' : 'No' }}</td>
                            <td>{{ $lesson->files->count() }}</td>
                            <td><span @class(['tag', 'tag--ok' => $lesson->is_published, 'tag--off' => ! $lesson->is_published])>{{ $lesson->is_published ? 'Shown' : 'Hidden' }}</span></td>
                            <td class="actions">
                                <a href="{{ route('admin.lessons.edit', $lesson) }}">Edit</a>
                                <form method="post" action="{{ route('admin.lessons.destroy', $lesson) }}" onsubmit="return confirm('Delete this lesson and its files?')">
                                    @csrf @method('delete')
                                    <button class="link-danger" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No lessons in this module yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @foreach ($module->assignments as $assignment)
            <p class="quiz-row"><i class="fa-solid fa-file-arrow-up" aria-hidden="true"></i><a href="{{ route('admin.assignments.edit', $assignment) }}">Assignment: {{ $assignment->title }}</a> <span @class(['tag', 'tag--ok' => $assignment->is_published, 'tag--off' => ! $assignment->is_published])>{{ $assignment->is_published ? 'Shown' : 'Hidden' }}</span></p>
        @endforeach
        @foreach ($module->quizzes as $quiz)
            <p class="quiz-row"><i class="fa-solid fa-list-check" aria-hidden="true"></i><a href="{{ route('admin.quizzes.edit', $quiz) }}">Quiz: {{ $quiz->title }}</a> <span @class(['tag', 'tag--ok' => $quiz->is_published, 'tag--off' => ! $quiz->is_published])>{{ $quiz->is_published ? 'Shown' : 'Hidden' }}</span></p>
        @endforeach
        <div class="form__actions" style="margin-top: 16px">
            <a class="btn" href="{{ route('admin.lessons.create', $module) }}">Add a lesson</a>
            <a class="btn btn--plain" href="{{ route('admin.quizzes.create', [$course, 'module' => $module->id]) }}">Add a quiz</a>
            <a class="btn btn--plain" href="{{ route('admin.assignments.create', [$course, 'module' => $module->id]) }}">Add an assignment</a>
            <form method="post" action="{{ route('admin.modules.destroy', $module) }}" onsubmit="return confirm('Delete this module with all its lessons and files? This cannot be undone.')">
                @csrf @method('delete')
                <button class="btn btn--plain" type="submit">Delete module</button>
            </form>
        </div>
    </div>
@empty
    <div class="panel"><p>This course has no content yet. Add the first module below.</p></div>
@endforelse

<div class="panel">
    <h2>Final quiz</h2>
    <p class="muted">A quiz at the end of the course, after all the modules.</p>
    @foreach ($finalQuizzes as $quiz)
        <p class="quiz-row"><i class="fa-solid fa-list-check" aria-hidden="true"></i><a href="{{ route('admin.quizzes.edit', $quiz) }}">{{ $quiz->title }}</a> ({{ $quiz->questions_count }} {{ $quiz->questions_count === 1 ? 'question' : 'questions' }}) <span @class(['tag', 'tag--ok' => $quiz->is_published, 'tag--off' => ! $quiz->is_published])>{{ $quiz->is_published ? 'Shown' : 'Hidden' }}</span></p>
    @endforeach
    <div class="form__actions"><a class="btn btn--plain" href="{{ route('admin.quizzes.create', $course) }}">Add a final quiz</a></div>
</div>
<div class="panel">
    <h2>Final assignment</h2>
    <p class="muted">An assignment at the end of the course, after all the modules. Work handed in is marked under Marking.</p>
    @foreach ($finalAssignments as $assignment)
        <p class="quiz-row"><i class="fa-solid fa-file-arrow-up" aria-hidden="true"></i><a href="{{ route('admin.assignments.edit', $assignment) }}">{{ $assignment->title }}</a> <span @class(['tag', 'tag--ok' => $assignment->is_published, 'tag--off' => ! $assignment->is_published])>{{ $assignment->is_published ? 'Shown' : 'Hidden' }}</span></p>
    @endforeach
    <div class="form__actions"><a class="btn btn--plain" href="{{ route('admin.assignments.create', $course) }}">Add a final assignment</a></div>
</div>
<div class="panel">
    <h2>Add a module</h2>
    <form method="post" action="{{ route('admin.modules.store', $course) }}" class="form">
        @csrf
        <div class="field">
            <label for="title">Module title</label>
            <input id="title" name="title" type="text" value="{{ old('title') }}" required>
            <small>For example: Module 1: Introduction to quality management.</small>
        </div>
        <div class="field">
            <label for="summary">Short summary (optional)</label>
            <input id="summary" name="summary" type="text" maxlength="500" value="{{ old('summary') }}">
        </div>
        <div class="form__actions"><button class="btn" type="submit">Add module</button></div>
    </form>
</div>
@endsection
