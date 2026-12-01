@extends('layouts.app')
@section('title', $quiz->title)
@section('robots', 'noindex, nofollow')

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">Quiz</div>
        <h1>{{ $quiz->title }}</h1>
        <p>{{ $quiz->questions->count() }} {{ $quiz->questions->count() === 1 ? 'question' : 'questions' }}, pass mark {{ $quiz->pass_mark }}%</p>
    </div>
</section>
@include('student._nav')
<section class="section">
    <div class="container narrow lesson">
        <a class="text-link text-link--back" href="{{ route('student.course', $course) }}">{{ $course->title }}: all lessons</a>

        @if ($standing['attempts'] > 0)
            <div class="lesson__complete">
                <p>
                    @if ($standing['passed'])
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>You passed this quiz with {{ $standing['best'] }}%.
                    @else
                        Your best mark so far is {{ $standing['best'] }}%. You need {{ $quiz->pass_mark }}% to pass.
                    @endif
                </p>
                <a class="text-link" href="{{ route('student.quiz.result', $attempts->first()) }}">See my last result</a>
            </div>
        @endif

        @if ($standing['canTry'])
            @if ($quiz->instructions)
                <div class="prose">{!! \App\Support\SimpleText::toHtml($quiz->instructions) !!}</div>
            @endif
            @if ($standing['left'] !== null)
                <p class="quiz__left">You have {{ $standing['left'] }} {{ $standing['left'] === 1 ? 'attempt' : 'attempts' }} left. Sending your answers uses one attempt.</p>
            @endif
            <form method="post" action="{{ route('student.quiz.submit', $quiz) }}" class="quiz">
                @csrf
                @foreach ($quiz->questions as $question)
                    <fieldset class="quiz__question">
                        <legend><span>{{ $loop->iteration }}</span>{{ $question->text }}</legend>
                        @foreach ($question->options as $option)
                            <label class="quiz__option">
                                <input type="radio" name="answers[{{ $question->id }}]" value="{{ $option->id }}" required>
                                <span>{{ $option->text }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                @endforeach
                <button class="btn btn--accent btn--cut" type="submit">Send my answers<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
            </form>
        @elseif (! $standing['passed'])
            <div class="vnotice" role="status">
                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                <div>
                    <h2>No attempts left</h2>
                    <p>You have used all {{ $quiz->max_attempts }} attempts for this quiz. Contact our office if you need another attempt.</p>
                    <a class="btn btn--primary btn--cut" href="{{ route('contact', ['subject' => 'Quiz: ' . $quiz->title]) }}">Contact our office</a>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
