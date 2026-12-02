@extends('layouts.admin')
@section('title', $course->exists ? 'Edit course' : 'Add a course')

@section('content')
<div class="head">
    <h1>{{ $course->exists ? 'Edit course' : 'Add a course' }}</h1>
    <div class="head__actions">
        <a class="btn btn--plain" href="{{ route('admin.courses.index') }}">Back to courses</a>
        @if ($course->exists)
            <a class="btn" href="{{ route('admin.content.index', $course) }}">Course content</a>
        @endif
    </div>
</div>
<div class="panel">
    <form method="post" action="{{ $course->exists ? route('admin.courses.update', $course) : route('admin.courses.store') }}" class="form">
        @csrf
        @if ($course->exists) @method('put') @endif
        <div class="field">
            <label for="title">Course title</label>
            <input id="title" name="title" type="text" value="{{ old('title', $course->title) }}" required>
        </div>
        <div class="field">
            <label for="slug">Web address name</label>
            <input id="slug" name="slug" type="text" value="{{ old('slug', $course->slug) }}">
            <small>Leave empty to create it from the title. It appears in the page link, for example /courses/lead-auditor.</small>
        </div>
        <div class="form__row">
            <div class="field">
                <label for="code">Homepage card heading</label>
                <input id="code" name="code" type="text" value="{{ old('code', $course->code) }}">
                <small>For example ISO 9001:2026. Leave empty to keep the course off the homepage cards.</small>
            </div>
            <div class="field">
                <label for="category">Category</label>
                <input id="category" name="category" type="text" list="category-list" value="{{ old('category', $course->category) }}">
                <datalist id="category-list">
                    @foreach (\App\Models\Course::whereNotNull('category')->distinct()->orderBy('category')->pluck('category') as $name)
                        <option value="{{ $name }}"></option>
                    @endforeach
                </datalist>
                <small>For example Quality management. It shows under the heading, and visitors can filter the courses page by it. Type it the same way on every course in the category.</small>
            </div>
        </div>
        <div class="field">
            <label for="summary">Short summary</label>
            <textarea id="summary" name="summary" rows="2" maxlength="500">{{ old('summary', $course->summary) }}</textarea>
        </div>
        <div class="field">
            <label for="description">Full description</label>
            <textarea id="description" name="description" rows="16">{{ old('description', $course->description) }}</textarea>
            <small>Start a line with ## to make it a heading, and with - to make it a bullet point. Leave an empty line between paragraphs.</small>
        </div>
        <div class="form__row">
            <div class="field">
                <label for="outcomes">What students will learn (optional)</label>
                <textarea id="outcomes" name="outcomes" rows="6">{{ old('outcomes', $course->outcomes) }}</textarea>
                <small>One outcome per line. Shown as a ticked list on the course page.</small>
            </div>
            <div class="field">
                <label for="requirements">Requirements (optional)</label>
                <textarea id="requirements" name="requirements" rows="6">{{ old('requirements', $course->requirements) }}</textarea>
                <small>One requirement per line, for example a prior course or a device with internet.</small>
            </div>
        </div>
        <div class="field">
            <label for="faqs">Questions and answers (optional)</label>
            <textarea id="faqs" name="faqs" rows="8">{{ old('faqs', $course->faqs) }}</textarea>
            <small>Type the question on one line and the answer on the next line or lines. Leave an empty line before the next question.</small>
        </div>
        <div class="form__row">
            <div class="field">
                <label for="fee">Fee in US dollars</label>
                <input id="fee" name="fee" type="number" step="0.01" min="0" value="{{ old('fee', $course->fee) }}">
                <small>The usual fee. An intake can have its own fee.</small>
            </div>
            <div class="field">
                <label for="delivery">Delivery</label>
                <input id="delivery" name="delivery" type="text" value="{{ old('delivery', $course->delivery) }}" required>
            </div>
            <div class="field">
                <label for="sort_order">Position in lists</label>
                <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $course->sort_order ?? 0) }}">
                <small>Lower numbers appear first.</small>
            </div>
        </div>
        <label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $course->is_published))> Show this course on the website</label>
        <label class="check"><input type="checkbox" name="is_sequential" value="1" @checked(old('is_sequential', $course->is_sequential))> Students must work through the lessons in order (each lesson opens when the one before it is completed, and quizzes and assignments open when their lessons are completed)</label>
        <div class="form__actions"><button class="btn" type="submit">Save course</button></div>
    </form>
</div>
@if ($course->exists)
    <div class="panel" id="intakes">
        <h2>Intakes</h2>
        <p class="muted">Each intake is one run of the course. The website shows the next open intake as the course's start date, and people choose an intake when they enrol.</p>
        @if ($intakes->isNotEmpty())
            <div class="table-wrap">
                <table class="table--compact intakes">
                    <thead><tr><th>Starts</th><th>Ends</th><th>Fee (US$)</th><th>Seats</th><th>Paid</th><th>Open</th><th><span class="vh">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($intakes as $intake)
                            <tr>
                                <td><input form="intake-{{ $intake->id }}" name="starts_on" type="date" value="{{ $intake->starts_on->format('Y-m-d') }}" aria-label="Start date" required></td>
                                <td><input form="intake-{{ $intake->id }}" name="ends_on" type="date" value="{{ $intake->ends_on?->format('Y-m-d') }}" aria-label="End date"></td>
                                <td><input form="intake-{{ $intake->id }}" name="fee" type="number" step="0.01" min="0" value="{{ $intake->fee }}" placeholder="{{ $course->fee }}" aria-label="Fee"></td>
                                <td><input form="intake-{{ $intake->id }}" name="seats" type="number" min="1" value="{{ $intake->seats }}" placeholder="No limit" aria-label="Seats"></td>
                                <td><a href="{{ route('admin.enrolments.index', ['course' => $course->id, 'intake' => $intake->id]) }}">{{ $intake->paid_count }}</a></td>
                                <td><input form="intake-{{ $intake->id }}" name="is_open" type="checkbox" value="1" @checked($intake->is_open) aria-label="Open for enrolment"></td>
                                <td class="actions">
                                    <form id="intake-{{ $intake->id }}" method="post" action="{{ route('admin.intakes.update', $intake) }}">
                                        @csrf @method('put')
                                        <button class="link" type="submit">Save</button>
                                    </form>
                                    <form method="post" action="{{ route('admin.intakes.destroy', $intake) }}" onsubmit="return confirm('Delete this intake? If people have enrolled on it, it is closed instead.')">
                                        @csrf @method('delete')
                                        <button class="link-danger" type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p>No intakes yet. Until one is added, the website shows the start date as "To be announced"{{ $course->start_date ? ' or the date saved earlier (' . $course->startLabel() . ')' : '' }}.</p>
        @endif
        <h3>Add an intake</h3>
        <form method="post" action="{{ route('admin.intakes.store', $course) }}" class="form">
            @csrf
            <div class="form__row">
                <div class="field">
                    <label for="new_starts_on">Start date</label>
                    <input id="new_starts_on" name="starts_on" type="date" required>
                </div>
                <div class="field">
                    <label for="new_ends_on">End date (optional)</label>
                    <input id="new_ends_on" name="ends_on" type="date">
                </div>
                <div class="field">
                    <label for="new_fee">Fee in US dollars (optional)</label>
                    <input id="new_fee" name="fee" type="number" step="0.01" min="0" placeholder="{{ $course->fee }}">
                    <small>Leave empty to use the course fee.</small>
                </div>
                <div class="field">
                    <label for="new_seats">Seats (optional)</label>
                    <input id="new_seats" name="seats" type="number" min="1">
                    <small>Leave empty for no limit.</small>
                </div>
            </div>
            <input type="hidden" name="is_open" value="1">
            <div class="form__actions"><button class="btn" type="submit">Add intake</button></div>
        </form>
    </div>
@endif
@endsection
