@extends('layouts.admin')
@section('title', 'Quiz answers')

@section('content')
<div class="head">
    <div>
        <h1>{{ $quiz->title }}</h1>
        <p class="sub">{{ $attempt->student?->name }}, {{ $attempt->created_at->format('j F Y, H:i') }}</p>
    </div>
    <a class="btn btn--plain" href="{{ route('admin.quizzes.results', $quiz) }}">Back to results</a>
</div>
<div class="stats">
    <div class="stat"><strong>{{ $attempt->percent }}%</strong><span>{{ $attempt->score }} of {{ $attempt->total }} marks</span></div>
    <div class="stat"><strong>{{ $attempt->passed ? 'Passed' : 'Not passed' }}</strong><span>Pass mark {{ $quiz->pass_mark }}%</span></div>
    @if ($attempt->timed_out)
        <div class="stat"><strong>Out of time</strong><span>The answers were not sent before the time limit</span></div>
    @endif
</div>
<div class="panel">
    <h2>Answers</h2>
    <p class="muted">Questions are shown as they are now. If a question was edited after this attempt, the answer shown may not match what the student saw.</p>
    @foreach ($quiz->questions as $question)
        @php $answer = $attempt->answers[$question->id] ?? null; $right = $question->isCorrect($answer); @endphp
        <div class="question">
            <div class="question__head">
                <strong>{{ $loop->iteration }}. {{ $question->text }}</strong>
                <span @class(['tag', 'tag--ok' => $right, 'tag--bad' => ! $right])><i class="fa-solid {{ $right ? 'fa-check' : 'fa-xmark' }}" aria-hidden="true"></i> {{ $right ? 'Correct' : 'Incorrect' }}, {{ $right ? $question->marks : 0 }} of {{ $question->marks }}</span>
            </div>
            <ul>
                <li>Student's answer: {{ $question->answerText($answer) }}</li>
                @unless ($right)
                    <li class="is-correct"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>Correct answer: {{ $question->correctAnswerText() }}</li>
                @endunless
            </ul>
        </div>
    @endforeach
</div>
@endsection
