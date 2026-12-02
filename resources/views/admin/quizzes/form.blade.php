@extends('layouts.admin')
@section('title', $quiz->exists ? 'Edit quiz' : 'Add a quiz')

@section('content')
<div class="head">
    <div>
        <h1>{{ $quiz->exists ? 'Edit quiz' : 'Add a quiz' }}</h1>
        <p class="sub">{{ $course->title }}</p>
    </div>
    <div class="head__actions">
        <a class="btn btn--plain" href="{{ route('admin.content.index', $course) }}">Back to course content</a>
        @if ($quiz->exists && auth()->user()->canAccess('enrolments'))
            <a class="btn" href="{{ route('admin.quizzes.results', $quiz) }}">Results</a>
        @endif
    </div>
</div>
<div class="panel">
    <h2>Settings</h2>
    <form method="post" action="{{ $quiz->exists ? route('admin.quizzes.update', $quiz) : route('admin.quizzes.store', $course) }}" class="form">
        @csrf
        @if ($quiz->exists) @method('put') @endif
        <div class="field">
            <label for="title">Quiz title</label>
            <input id="title" name="title" type="text" value="{{ old('title', $quiz->title) }}" required>
        </div>
        <div class="form__row">
            <div class="field">
                <label for="module_id">Where it appears</label>
                <select id="module_id" name="module_id">
                    <option value="">At the end of the course (final quiz)</option>
                    @foreach ($course->modules as $module)
                        <option value="{{ $module->id }}" @selected((int) old('module_id', $quiz->module_id) === $module->id)>After {{ $module->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="pass_mark">Pass mark (%)</label>
                <input id="pass_mark" name="pass_mark" type="number" min="1" max="100" value="{{ old('pass_mark', $quiz->pass_mark) }}" required>
            </div>
            <div class="field">
                <label for="max_attempts">Attempts allowed</label>
                <input id="max_attempts" name="max_attempts" type="number" min="1" max="50" value="{{ old('max_attempts', $quiz->max_attempts) }}" placeholder="No limit">
                <small>Leave empty for no limit.</small>
            </div>
            <div class="field">
                <label for="time_limit">Time limit (minutes)</label>
                <input id="time_limit" name="time_limit" type="number" min="1" max="600" value="{{ old('time_limit', $quiz->time_limit) }}" placeholder="No limit">
                <small>The clock starts when the student presses Start and cannot be paused.</small>
            </div>
        </div>
        <div class="field">
            <label for="instructions">Instructions for students (optional)</label>
            <textarea id="instructions" name="instructions" rows="3">{{ old('instructions', $quiz->instructions) }}</textarea>
        </div>
        @if ($quiz->exists)
            <label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $quiz->is_published))> Show this quiz to students</label>
        @endif
        <div class="form__actions"><button class="btn" type="submit">{{ $quiz->exists ? 'Save quiz' : 'Create quiz' }}</button></div>
    </form>
</div>
@if ($quiz->exists)
    <div class="panel">
        <h2>Questions ({{ $quiz->questions->count() }}), {{ $quiz->questions->sum('marks') }} {{ $quiz->questions->sum('marks') === 1 ? 'mark' : 'marks' }} in total</h2>
        @forelse ($quiz->questions as $question)
            <div class="question">
                <div class="question__head">
                    <strong>{{ $loop->iteration }}. {{ $question->text }}</strong>
                    <span class="actions">
                        <a href="{{ route('admin.questions.edit', $question) }}">Edit</a>
                        <form method="post" action="{{ route('admin.questions.destroy', $question) }}" onsubmit="return confirm('Delete this question?')">
                            @csrf @method('delete')
                            <button class="link-danger" type="submit">Delete</button>
                        </form>
                    </span>
                </div>
                <p class="muted">{{ $question->typeLabel() }}, {{ $question->marks }} {{ $question->marks === 1 ? 'mark' : 'marks' }}</p>
                <ul>
                    @if ($question->type === 'blank')
                        <li class="is-correct"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>Accepted: {{ implode(' or ', $question->acceptedAnswers()) }}</li>
                    @else
                        @foreach ($question->options as $option)
                            <li @class(['is-correct' => $option->is_correct])><i class="fa-solid {{ $option->is_correct ? 'fa-circle-check' : 'fa-circle' }}" aria-hidden="true"></i>{{ $option->text }}@if ($option->is_correct) <span class="tag tag--ok">Correct</span>@endif</li>
                        @endforeach
                    @endif
                </ul>
            </div>
        @empty
            <p>No questions yet. Add the first one below.</p>
        @endforelse
    </div>
    <div class="panel" id="add-question">
        <h2>Add a question</h2>
        <form method="post" action="{{ route('admin.questions.store', $quiz) }}" class="form" style="max-width: none">
            @csrf
            @include('admin.quizzes._question-fields', ['question' => null, 'prefix' => 'new'])
            <div class="form__actions"><button class="btn" type="submit">Add question</button></div>
        </form>
    </div>
    <div class="panel">
        <form method="post" action="{{ route('admin.quizzes.destroy', $quiz) }}" onsubmit="return confirm('Delete this quiz with all its questions and every student\'s results? This cannot be undone.')">
            @csrf @method('delete')
            <button class="btn btn--plain" type="submit">Delete this quiz</button>
        </form>
    </div>
@endif
@endsection
