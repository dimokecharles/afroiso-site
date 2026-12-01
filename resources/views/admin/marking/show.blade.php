@extends('layouts.admin')
@section('title', 'Mark assignment')

@php $assignment = $submission->assignment; @endphp

@section('content')
<div class="head">
    <div>
        <h1>{{ $assignment->title }}</h1>
        <p class="sub"><span @class(['tag', 'tag--new' => $submission->status === 'submitted', 'tag--ok' => $submission->status === 'marked', 'tag--off' => $submission->status === 'resubmit'])>{{ $submission->statusLabel() }}</span> {{ $assignment->course?->title }}</p>
    </div>
    <a class="btn btn--plain" href="{{ route('admin.marking.index') }}">Back to marking</a>
</div>
<div class="two-col">
    <div>
        <div class="panel">
            <h2>Handed in</h2>
            <dl class="detail">
                <div><dt>Student</dt><dd>{{ $submission->student?->name }} (<a href="mailto:{{ $submission->student?->email }}">{{ $submission->student?->email }}</a>)</dd></div>
                <div><dt>Date</dt><dd>{{ $submission->created_at->format('j F Y, H:i') }}</dd></div>
                <div><dt>File</dt><dd><a href="{{ route('admin.marking.file', $submission) }}">{{ $submission->original_name }}</a> ({{ $submission->sizeLabel() }})</dd></div>
                @if ($submission->comment)
                    <div><dt>Note from the student</dt><dd>{!! nl2br(e($submission->comment)) !!}</dd></div>
                @endif
            </dl>
            <p class="muted">The file comes from a student. Open it only with up-to-date software, as you would any email attachment.</p>
        </div>
        <div class="panel">
            <h2>The assignment</h2>
            <p class="muted">Marked out of {{ $assignment->max_mark }}. Pass mark {{ $assignment->pass_mark }}%.</p>
            <div class="brief">{!! $assignment->instructionsHtml() !!}</div>
        </div>
    </div>
    <div>
        <div class="panel">
            <h2>Mark and feedback</h2>
            @if ($submission->status === 'submitted')
                <form method="post" action="{{ route('admin.marking.update', $submission) }}" class="form">
                    @csrf @method('put')
                    <div class="field">
                        <label for="mark">Mark out of {{ $assignment->max_mark }}</label>
                        <input id="mark" name="mark" type="number" min="0" max="{{ $assignment->max_mark }}" value="{{ old('mark') }}">
                    </div>
                    <div class="field">
                        <label for="feedback">Feedback for the student</label>
                        <textarea id="feedback" name="feedback" rows="8">{{ old('feedback') }}</textarea>
                        <small>The student reads this in the portal. It is required when you send the work back.</small>
                    </div>
                    <div class="form__actions">
                        <button class="btn" type="submit" name="action" value="mark">Save mark</button>
                        <button class="btn btn--plain" type="submit" name="action" value="resubmit">Send back to resubmit</button>
                    </div>
                </form>
            @else
                <dl class="detail">
                    @if ($submission->status === 'marked')
                        <div><dt>Mark</dt><dd>{{ $submission->mark }} out of {{ $assignment->max_mark }} ({{ $submission->percent() }}%), {{ $submission->passed() ? 'passed' : 'not passed' }}</dd></div>
                    @endif
                    <div><dt>{{ $submission->status === 'marked' ? 'Marked by' : 'Sent back by' }}</dt><dd>{{ $submission->marker?->name ?? 'Staff' }}, {{ $submission->marked_at?->format('j F Y, H:i') }}</dd></div>
                    @if ($submission->feedback)
                        <div><dt>Feedback</dt><dd>{!! nl2br(e($submission->feedback)) !!}</dd></div>
                    @endif
                </dl>
            @endif
        </div>
        @if ($earlier->isNotEmpty())
            <div class="panel">
                <h2>Other submissions by this student</h2>
                <ul class="doc-list">
                    @foreach ($earlier as $other)
                        <li><i class="fa-solid fa-file" aria-hidden="true"></i><span><a href="{{ route('admin.marking.show', $other) }}">{{ $other->created_at->format('j M Y, H:i') }}</a><small>{{ $other->statusLabel() }}{{ $other->mark !== null ? ', ' . $other->mark . ' / ' . $assignment->max_mark : '' }}</small></span></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</div>
@endsection
