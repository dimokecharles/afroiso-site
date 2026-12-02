@extends('layouts.app')
@section('title', $lesson->title)
@section('robots', 'noindex, nofollow')

@php $embed = $lesson->videoEmbedUrl(); @endphp

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">{{ $lesson->module->title }}</div>
        <h1>{{ $lesson->title }}</h1>
        <p>Lesson {{ $number }} of {{ $total }}@if ($lesson->minutes), about {{ $lesson->minutes }} minutes @endif</p>
    </div>
</section>
@include('student._nav')
<section class="section">
    <div class="container player">
    <div class="lesson">
        <a class="text-link text-link--back" href="{{ route('student.course', $course) }}">{{ $course->title }}: all lessons</a>
        @if (session('status'))
            <div class="form-ok" role="status">{{ session('status') }}</div>
        @endif

        @if ($embed)
            <div class="lesson__video">
                <iframe src="{{ $embed }}" title="{{ $lesson->title }}" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
            </div>
        @elseif ($lesson->video_url)
            <p><a class="btn btn--primary btn--cut" href="{{ $lesson->video_url }}" target="_blank" rel="noopener">Watch the video<i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></a></p>
        @endif

        @if ($lesson->body)
            <div class="prose">{!! $lesson->bodyHtml() !!}</div>
        @endif

        @if ($lesson->files->isNotEmpty())
            <div class="lesson__files">
                <h2>Downloads</h2>
                <ul>
                    @foreach ($lesson->files as $file)
                        <li>
                            <a href="{{ route('student.file', $file) }}">
                                <i class="fa-solid {{ $file->icon() }}" aria-hidden="true"></i>
                                <span>{{ $file->title }}</span>
                                <small>{{ $file->sizeLabel() }}</small>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="post" action="{{ route('student.lesson.complete', $lesson) }}" class="lesson__complete">
            @csrf
            @if ($completed)
                <p><i class="fa-solid fa-circle-check" aria-hidden="true"></i>You have completed this lesson.</p>
                <button type="submit" name="undo" value="1" class="lesson__undo">Mark as not completed</button>
            @else
                <p>Finished this lesson?</p>
                <button class="btn btn--accent btn--cut" type="submit">{{ $next ? 'Mark as complete and continue' : 'Mark as complete' }}<i class="fa-solid fa-check" aria-hidden="true"></i></button>
            @endif
        </form>

        <nav class="lesson__nav" aria-label="Lessons">
            @if ($previous)
                <a class="btn btn--outline btn--cut" href="{{ route('student.lesson', $previous) }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Previous lesson</a>
            @else
                <span></span>
            @endif
            @if ($next)
                <a class="btn btn--outline btn--cut" href="{{ route('student.lesson', $next) }}">Next lesson<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            @else
                <a class="btn btn--primary btn--cut" href="{{ route('student.course', $course) }}">Back to all lessons</a>
            @endif
        </nav>
    </div>
    <aside class="player__side" aria-label="Course outline">
        <h2>Course outline</h2>
        <p class="player__count">{{ count($done) }} of {{ $total }} lessons completed</p>
        @foreach ($outline as $module)
            @continue($module->lessons->isEmpty())
            <details @if ($module->id === $lesson->module_id) open @endif>
                <summary>{{ $module->title }}</summary>
                <ol>
                    @foreach ($module->lessons as $item)
                        @php $itemDone = in_array($item->id, $done, true); $itemLocked = in_array($item->id, $locked, true); @endphp
                        <li>
                            <a @if (! $itemLocked) href="{{ route('student.lesson', $item) }}" @else aria-disabled="true" @endif @class(['is-current' => $item->id === $lesson->id, 'is-done' => $itemDone, 'is-locked' => $itemLocked]) @if ($item->id === $lesson->id) aria-current="page" @endif>
                                <i class="fa-solid {{ $itemLocked ? 'fa-lock' : ($itemDone ? 'fa-circle-check' : ($item->video_url ? 'fa-circle-play' : 'fa-file-lines')) }}" aria-hidden="true"></i>
                                <span>{{ $item->title }}</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            </details>
        @endforeach
        <a class="text-link" href="{{ route('student.course', $course) }}">Quizzes, assignments and progress</a>
    </aside>
    </div>
</section>
@endsection
