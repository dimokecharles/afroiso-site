@extends('layouts.app')
@section('title', $course->title)
@section('robots', 'noindex, nofollow')

@php $lessonCount = $modules->sum(fn ($module) => $module->lessons->count()); @endphp

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">My course</div>
        <h1>{{ $course->title }}</h1>
        <p>{{ $modules->count() }} {{ $modules->count() === 1 ? 'module' : 'modules' }}, {{ $lessonCount }} {{ $lessonCount === 1 ? 'lesson' : 'lessons' }}</p>
    </div>
</section>
@include('student._nav')
<section class="section">
    <div class="container narrow">
        @if (session('status'))
            <div class="form-ok" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="form-error" role="alert">{{ $errors->first() }}</div>
        @endif
        @if ($course->is_sequential && ! ($certificate && $certificate->status === 'valid'))
            <p class="quiz__left"><i class="fa-solid fa-lock" aria-hidden="true"></i> This course is worked through in order: each lesson opens when you complete the one before it.</p>
        @endif
        @if ($certificate && $certificate->status === 'valid')
            <div class="result result--pass" role="status">
                <i class="fa-solid fa-award" aria-hidden="true"></i>
                <div>
                    <h2>You have completed this course</h2>
                    <p>Certificate {{ $certificate->number }}, issued on {{ $certificate->issued_on->format('j F Y') }}.</p>
                    <a class="btn btn--accent btn--cut" href="{{ route('student.certificate', $certificate) }}">View my certificate<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                </div>
            </div>
        @elseif ($standing['quizzes']['total'] + $standing['assignments']['total'] > 0)
            <ul class="needs" aria-label="What you need for your certificate">
                <li @class(['is-done' => $standing['lessons']['done'] === $standing['lessons']['total']])><i class="fa-solid fa-book-open" aria-hidden="true"></i>Lessons completed: {{ $standing['lessons']['done'] }} of {{ $standing['lessons']['total'] }}</li>
                @if ($standing['quizzes']['total'] > 0)
                    <li @class(['is-done' => $standing['quizzes']['done'] === $standing['quizzes']['total']])><i class="fa-solid fa-list-check" aria-hidden="true"></i>Quizzes passed: {{ $standing['quizzes']['done'] }} of {{ $standing['quizzes']['total'] }}</li>
                @endif
                @if ($standing['assignments']['total'] > 0)
                    <li @class(['is-done' => $standing['assignments']['done'] === $standing['assignments']['total']])><i class="fa-solid fa-file-arrow-up" aria-hidden="true"></i>Assignments passed: {{ $standing['assignments']['done'] }} of {{ $standing['assignments']['total'] }}</li>
                @endif
            </ul>
        @endif
        @if ($progress['total'] > 0)
            <div class="progress">
                <div class="progress__text">
                    <strong>{{ $progress['percent'] }}% complete</strong>
                    <span>{{ $progress['done'] }} of {{ $progress['total'] }} lessons done</span>
                </div>
                <div class="progress__bar" role="progressbar" aria-valuenow="{{ $progress['percent'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Course progress"><span style="width: {{ $progress['percent'] }}%"></span></div>
                @if ($continue)
                    <a class="btn btn--accent btn--cut" href="{{ route('student.lesson', $continue) }}">{{ $progress['done'] === 0 ? 'Start the course' : 'Continue where I left off' }}<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                @else
                    <p class="progress__done"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>You have completed every lesson.</p>
                @endif
            </div>
        @endif
        @forelse ($modules as $module)
            <section class="outline">
                <header class="outline__head">
                    <span class="outline__number">{{ $loop->iteration }}</span>
                    <div>
                        <h2>{{ $module->title }}</h2>
                        @if ($module->summary)
                            <p>{{ $module->summary }}</p>
                        @endif
                    </div>
                </header>
                <ol class="outline__lessons">
                    @forelse ($module->lessons as $lesson)
                        <li>
                            @php $isDone = in_array($lesson->id, $done, true); $isLocked = in_array($lesson->id, $locked, true); @endphp
                            <a @if (! $isLocked) href="{{ route('student.lesson', $lesson) }}" @else aria-disabled="true" @endif @class(['is-done' => $isDone, 'is-locked' => $isLocked])>
                                <i class="fa-solid {{ $isLocked ? 'fa-lock' : ($isDone ? 'fa-circle-check' : ($lesson->video_url ? 'fa-circle-play' : 'fa-file-lines')) }}" aria-hidden="true"></i>
                                <span>{{ $lesson->title }}@if ($isDone) <em class="vh-inline">(completed)</em>@endif @if ($isLocked) <em class="vh-inline">(locked)</em>@endif</span>
                                @if ($lesson->minutes)
                                    <small>{{ $lesson->minutes }} min</small>
                                @endif
                            </a>
                        </li>
                    @empty
                        <li class="outline__empty">Lessons for this module will be added soon.</li>
                    @endforelse
                    @foreach ($assignments->where('assignment.module_id', $module->id) as $item)
                        @include('student._assignment-row', ['item' => $item])
                    @endforeach
                    @foreach ($quizzes->where('quiz.module_id', $module->id) as $item)
                        @include('student._quiz-row', ['item' => $item])
                    @endforeach
                </ol>
            </section>
        @empty
            <p>The lessons for this course have not been published yet. Our office will email you when they are ready.</p>
        @endforelse
        @if ($quizzes->where('quiz.module_id', null)->isNotEmpty() || $assignments->where('assignment.module_id', null)->isNotEmpty())
            <section class="outline outline--final">
                <header class="outline__head">
                    <span class="outline__number"><i class="fa-solid fa-flag-checkered" aria-hidden="true"></i></span>
                    <div><h2>Final assessment</h2><p>Do this when you have worked through the lessons.</p></div>
                </header>
                <ol class="outline__lessons">
                    @foreach ($assignments->where('assignment.module_id', null) as $item)
                        @include('student._assignment-row', ['item' => $item])
                    @endforeach
                    @foreach ($quizzes->where('quiz.module_id', null) as $item)
                        @include('student._quiz-row', ['item' => $item])
                    @endforeach
                </ol>
            </section>
        @endif
    </div>
</section>
@endsection
