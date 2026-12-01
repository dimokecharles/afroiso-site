@extends('layouts.app')
@section('title', $assignment->title)
@section('robots', 'noindex, nofollow')

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">Assignment</div>
        <h1>{{ $assignment->title }}</h1>
        <p>Marked out of {{ $assignment->max_mark }}, pass mark {{ $assignment->pass_mark }}%</p>
    </div>
</section>
@include('student._nav')
<section class="section">
    <div class="container narrow lesson">
        <a class="text-link text-link--back" href="{{ route('student.course', $course) }}">{{ $course->title }}: all lessons</a>
        @if (session('status'))
            <div class="form-ok" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="form-error" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($assignment->instructions)
            <div class="prose">{!! $assignment->instructionsHtml() !!}</div>
        @endif

        @foreach ($submissions as $submission)
            <div @class(['handin', 'handin--marked' => $submission->status === 'marked', 'handin--back' => $submission->status === 'resubmit'])>
                <p class="handin__head">
                    <strong>{{ $submission->statusLabel() === 'Sent back to the student' ? 'Please resubmit' : $submission->statusLabel() }}</strong>
                    <span>Handed in on {{ $submission->created_at->format('j F Y, H:i') }}</span>
                </p>
                <p><i class="fa-solid fa-paperclip" aria-hidden="true"></i><a href="{{ route('student.submission.file', $submission) }}">{{ $submission->original_name }}</a> ({{ $submission->sizeLabel() }})</p>
                @if ($submission->status === 'marked')
                    <p class="handin__mark"><strong>{{ $submission->mark }} out of {{ $assignment->max_mark }}</strong> ({{ $submission->percent() }}%), {{ $submission->passed() ? 'passed' : 'not passed' }}</p>
                @endif
                @if ($submission->feedback)
                    <div class="handin__feedback"><strong>Feedback from your facilitator</strong><p>{!! nl2br(e($submission->feedback)) !!}</p></div>
                @endif
            </div>
        @endforeach

        @if ($canSubmit)
            <div class="lesson__files">
                <h2>{{ $submissions->isEmpty() ? 'Hand in your work' : 'Hand in your work again' }}</h2>
                <form method="post" action="{{ route('student.assignment.submit', $assignment) }}" class="form handin__form" enctype="multipart/form-data">
                    @csrf
                    <div class="field field--file">
                        <label for="file">Your file <em>PDF, Word, Excel, PowerPoint, zip or a picture, up to 10 MB. Put several files in one zip.</em></label>
                        <input id="file" name="file" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.jpg,.jpeg,.png" required>
                    </div>
                    <div class="field">
                        <label for="comment">Note to your facilitator (optional)</label>
                        <textarea id="comment" name="comment" rows="3" maxlength="2000">{{ old('comment') }}</textarea>
                    </div>
                    <button class="btn btn--accent btn--cut" type="submit" onclick="return confirm('Hand in this file? You cannot change it afterwards unless your facilitator sends it back.')">Hand in<i class="fa-solid fa-arrow-up-from-bracket" aria-hidden="true"></i></button>
                </form>
            </div>
        @endif
    </div>
</section>
@endsection
