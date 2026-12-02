@extends('layouts.app')
@section('title', $quiz->title)
@section('robots', 'noindex, nofollow')

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">Quiz</div>
        <h1>{{ $quiz->title }}</h1>
        <p>{{ $quiz->questions->count() }} {{ $quiz->questions->count() === 1 ? 'question' : 'questions' }}, {{ $quiz->questions->sum('marks') }} marks, pass mark {{ $quiz->pass_mark }}%@if ($quiz->time_limit), {{ $quiz->time_limit }} minutes @endif</p>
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
            @if (! $started)
                <div class="lesson__files">
                    <h2>This quiz is timed</h2>
                    <p>You have {{ $quiz->time_limit }} minutes. The clock starts when you press the button, keeps running if you close the page, and cannot be paused. When the time is up your answers are sent as they are.</p>
                    <form method="post" action="{{ route('student.quiz.start', $quiz) }}" style="margin-top: 14px">
                        @csrf
                        <button class="btn btn--accent btn--cut" type="submit">Start the quiz<i class="fa-solid fa-stopwatch" aria-hidden="true"></i></button>
                    </form>
                </div>
            @else
            @if ($secondsLeft !== null)
                <div class="quiz__timer" role="timer" aria-live="off" data-seconds="{{ $secondsLeft }}"><i class="fa-solid fa-stopwatch" aria-hidden="true"></i>Time left: <strong id="quiz-clock">{{ sprintf('%d:%02d', intdiv($secondsLeft, 60), $secondsLeft % 60) }}</strong></div>
            @endif
            <form method="post" action="{{ route('student.quiz.submit', $quiz) }}" class="quiz" id="quiz-form" @if ($secondsLeft !== null) novalidate @endif>
                @csrf
                @foreach ($quiz->questions as $question)
                    <fieldset class="quiz__question">
                        <legend><span>{{ $loop->iteration }}</span>{{ $question->text }} <em>{{ $question->marks }} {{ $question->marks === 1 ? 'mark' : 'marks' }}</em></legend>
                        @if ($question->type === 'blank')
                            <label class="quiz__blank">
                                <span>Your answer</span>
                                <input type="text" name="answers[{{ $question->id }}]" maxlength="500" autocomplete="off" @required($secondsLeft === null)>
                            </label>
                        @else
                            @foreach ($question->options as $option)
                                <label class="quiz__option">
                                    <input type="radio" name="answers[{{ $question->id }}]" value="{{ $option->id }}" @required($secondsLeft === null)>
                                    <span>{{ $option->text }}</span>
                                </label>
                            @endforeach
                        @endif
                    </fieldset>
                @endforeach
                <button class="btn btn--accent btn--cut" type="submit">Send my answers<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
            </form>
            @if ($secondsLeft !== null)
                <script>
                    // Count down, and send the answers as they are when the time is up. The server keeps the real time.
                    (function () {
                        var box = document.querySelector('.quiz__timer');
                        var clock = document.getElementById('quiz-clock');
                        var end = Date.now() + parseInt(box.getAttribute('data-seconds'), 10) * 1000;
                        var tick = function () {
                            var left = Math.max(0, Math.round((end - Date.now()) / 1000));
                            clock.textContent = Math.floor(left / 60) + ':' + ('0' + (left % 60)).slice(-2);
                            if (left <= 60) { box.classList.add('is-ending'); }
                            if (left <= 0) { clearInterval(timer); document.getElementById('quiz-form').submit(); }
                        };
                        var timer = setInterval(tick, 1000);
                        tick();
                    })();
                </script>
            @endif
            @endif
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
