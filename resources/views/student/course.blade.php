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
                            <a href="{{ route('student.lesson', $lesson) }}">
                                <i class="fa-solid {{ $lesson->video_url ? 'fa-circle-play' : 'fa-file-lines' }}" aria-hidden="true"></i>
                                <span>{{ $lesson->title }}</span>
                                @if ($lesson->minutes)
                                    <small>{{ $lesson->minutes }} min</small>
                                @endif
                            </a>
                        </li>
                    @empty
                        <li class="outline__empty">Lessons for this module will be added soon.</li>
                    @endforelse
                </ol>
            </section>
        @empty
            <p>The lessons for this course have not been published yet. Our office will email you when they are ready.</p>
        @endforelse
    </div>
</section>
@endsection
