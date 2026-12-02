@extends('layouts.app')
@section('title', $course->title)
@section('description', trim(($course->summary ?: $course->title) . ' ' . $course->delivery . ' course from AfroISO, starting ' . $course->startLabel() . '. Fee: ' . $course->feeLabel() . '.'))

@push('structured-data')
    @php
        $courseData = [
            '@context' => 'https://schema.org',
            '@type' => 'Course',
            'name' => $course->title,
            'description' => $course->summary ?: $course->title,
            'url' => route('courses.show', $course),
            'provider' => ['@type' => 'EducationalOrganization', '@id' => url('/') . '#organisation', 'name' => config('afroiso.name'), 'url' => url('/')],
        ];
        $instance = ['@type' => 'CourseInstance', 'courseMode' => 'Online'];
        if ($course->start_date) {
            $instance['startDate'] = $course->start_date->toDateString();
        }
        $courseData['hasCourseInstance'] = $instance;
        if ($course->fee !== null) {
            $courseData['offers'] = ['@type' => 'Offer', 'category' => 'Paid', 'price' => number_format((float) $course->fee, 2, '.', ''), 'priceCurrency' => 'USD', 'url' => route('courses.show', $course)];
        }
    @endphp
    <script type="application/ld+json">{!! json_encode($courseData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<section class="page-head">
    <div class="container">
        <div class="eyebrow eyebrow--light">{{ $course->category ?: 'Training course' }}</div>
        <h1>{{ $course->title }}</h1>
        @if ($course->summary)
            <p>{{ $course->summary }}</p>
        @endif
    </div>
</section>
<section class="section">
    <div class="container split">
        <div class="split__body split__body--wide">
            @if ($course->description)
                <div class="prose">{!! $course->descriptionHtml() !!}</div>
            @else
                <p>Full course details will be published here shortly. Contact our office for the course outline.</p>
            @endif

            @if ($course->lines('outcomes'))
                <section class="course-block">
                    <h2>What you will learn</h2>
                    <ul class="ticks">
                        @foreach ($course->lines('outcomes') as $line)
                            <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i>{{ $line }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($curriculum->isNotEmpty())
                <section class="course-block">
                    <h2>Course curriculum</h2>
                    <p class="course-block__meta">{{ $curriculum->count() }} {{ $curriculum->count() === 1 ? 'module' : 'modules' }}, {{ $lessonCount }} {{ $lessonCount === 1 ? 'lesson' : 'lessons' }}@if ($minutes > 0), about {{ $minutes >= 60 ? intdiv($minutes, 60) . ' h ' . ($minutes % 60 ? $minutes % 60 . ' min' : '') : $minutes . ' min' }} of study @endif</p>
                    <div class="faq curriculum">
                        @foreach ($curriculum as $module)
                            <details @if ($loop->first) open @endif>
                                <summary>{{ $module->title }}</summary>
                                <ul>
                                    @foreach ($module->lessons as $lesson)
                                        <li><i class="fa-solid {{ $lesson->video_url ? 'fa-circle-play' : 'fa-file-lines' }}" aria-hidden="true"></i><span>{{ $lesson->title }}</span>@if ($lesson->minutes)<small>{{ $lesson->minutes }} min</small>@endif</li>
                                    @endforeach
                                    @foreach ($module->assignments as $assignment)
                                        <li><i class="fa-solid fa-file-arrow-up" aria-hidden="true"></i><span>Assignment: {{ $assignment->title }}</span></li>
                                    @endforeach
                                    @foreach ($module->quizzes as $quiz)
                                        <li><i class="fa-solid fa-list-check" aria-hidden="true"></i><span>Quiz: {{ $quiz->title }}</span>@if ($quiz->time_limit)<small>{{ $quiz->time_limit }} min</small>@endif</li>
                                    @endforeach
                                </ul>
                            </details>
                        @endforeach
                        @if ($finalItems->isNotEmpty())
                            <details>
                                <summary>Final assessment</summary>
                                <ul>
                                    @foreach ($finalItems as $item)
                                        <li><i class="fa-solid {{ $item['icon'] }}" aria-hidden="true"></i><span>{{ $item['label'] }}</span></li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </div>
                </section>
            @endif

            @if ($course->lines('requirements'))
                <section class="course-block">
                    <h2>Requirements</h2>
                    <ul class="ticks ticks--plain">
                        @foreach ($course->lines('requirements') as $line)
                            <li><i class="fa-solid fa-angle-right" aria-hidden="true"></i>{{ $line }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($course->faqList())
                <section class="course-block">
                    <h2>Questions and answers</h2>
                    <div class="faq">
                        @foreach ($course->faqList() as $faq)
                            <details>
                                <summary>{{ $faq['question'] }}</summary>
                                <p>{!! nl2br(e($faq['answer'])) !!}</p>
                            </details>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
        <aside class="facts">
            <dl>
                <div><dt>Delivery</dt><dd>{{ $course->delivery }}</dd></div>
                <div><dt>Start date</dt><dd>{{ $course->startLabel() }}</dd></div>
                <div><dt>Fee</dt><dd>{{ $course->feeLabel() }}</dd></div>
            </dl>
            @if ($intakes->count() > 1)
                <div class="facts__intakes">
                    <h2>Upcoming intakes</h2>
                    <ul>
                        @foreach ($intakes as $intake)
                            <li><i class="fa-regular fa-calendar" aria-hidden="true"></i>{{ $intake->label() }}@if ($intake->isFull()) <span>Full</span>@endif</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if ($course->fee !== null)
                {{-- Enrolling starts with registration, so every learner has a student account for the e-learning portal. Payment follows once the office approves. --}}
                <a class="btn btn--accent btn--cut" href="{{ route('register.create', ['course' => $course->slug]) }}">Enrol on this course<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                <a class="text-link" href="{{ route('contact', ['subject' => 'Enrol: ' . $course->title, 'interest' => 'A training course']) }}">Or send an enquiry</a>
            @else
                <a class="btn btn--primary" href="{{ route('contact', ['subject' => 'Enrol: ' . $course->title, 'interest' => 'A training course']) }}">Enrol on this course</a>
            @endif
            @if ($course->teamPackages->isNotEmpty())
                <div class="facts__intakes">
                    <h2>Training a team?</h2>
                    <ul>
                        @foreach ($course->teamPackages as $package)
                            <li><i class="fa-solid fa-people-group" aria-hidden="true"></i><a href="{{ route('team.buy', $package) }}">{{ $package->title }}: {{ $package->seats }} seats for {{ $package->priceLabel() }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </aside>
    </div>
</section>
@endsection
