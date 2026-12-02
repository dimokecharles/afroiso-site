@extends('layouts.app')
@section('title', 'Quiz result')
@section('robots', 'noindex, nofollow')

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">Quiz result</div>
        <h1>{{ $quiz->title }}</h1>
        <p>Taken on {{ $attempt->created_at->format('j F Y, H:i') }}</p>
    </div>
</section>
@include('student._nav')
<section class="section">
    <div class="container narrow lesson">
        <a class="text-link text-link--back" href="{{ route('student.course', $course) }}">{{ $course->title }}: all lessons</a>
        @if (session('status'))
            <div class="form-error" role="status">{{ session('status') }}</div>
        @endif

        <div @class(['result', 'result--pass' => $attempt->passed, 'result--fail' => ! $attempt->passed]) role="status">
            <i class="fa-solid {{ $attempt->passed ? 'fa-circle-check' : 'fa-circle-xmark' }}" aria-hidden="true"></i>
            <div>
                <h2>{{ $attempt->passed ? 'You passed' : 'Not passed this time' }}</h2>
                <p><strong>{{ $attempt->percent }}%</strong> ({{ $attempt->score }} of {{ $attempt->total }} {{ $attempt->total === 1 ? 'mark' : 'marks' }}). The pass mark is {{ $quiz->pass_mark }}%.</p>
                @if (! $attempt->passed && $standing['canTry'])
                    <a class="btn btn--accent btn--cut" href="{{ route('student.quiz', $quiz) }}">Try again<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                @elseif (! $attempt->passed && ! $standing['passed'])
                    <p>You have no attempts left. Contact our office if you need another attempt.</p>
                @endif
            </div>
        </div>

        <h2 class="result__title">Your answers</h2>
        @unless ($attempt->passed)
            <p class="quiz__left">The correct answers are shown once you pass the quiz.</p>
        @endunless
        @foreach ($quiz->questions as $question)
            @php
                $answer = $attempt->answers[$question->id] ?? null;
                $right = $question->isCorrect($answer);
            @endphp
            <div @class(['answer', 'answer--right' => $right, 'answer--wrong' => ! $right])>
                <p class="answer__question"><i class="fa-solid {{ $right ? 'fa-check' : 'fa-xmark' }}" aria-hidden="true"></i><span>{{ $loop->iteration }}. {{ $question->text }}</span><em>{{ $right ? 'Correct' : 'Incorrect' }}</em></p>
                <p>Your answer: {{ $question->answerText($answer) }}</p>
                @if ($attempt->passed)
                    @unless ($right)
                        <p>Correct answer: {{ $question->correctAnswerText() }}</p>
                    @endunless
                    @if ($question->explanation)
                        <p class="answer__why">{{ $question->explanation }}</p>
                    @endif
                @endif
            </div>
        @endforeach
    </div>
</section>
@endsection
