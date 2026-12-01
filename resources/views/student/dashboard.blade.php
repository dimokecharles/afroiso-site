@extends('layouts.app')
@section('title', 'Student portal')
@section('robots', 'noindex, nofollow')

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">Student portal</div>
        <h1>Welcome, {{ $student->name }}</h1>
        <p>Your courses, invoices and details in one place.</p>
    </div>
</section>
@include('student._nav')
<section class="section">
    <div class="container portal">
        <div class="portal__main">
            <h2>My courses</h2>
            @forelse ($applications as $application)
                <article class="portal-course">
                    <div>
                        <h3>{{ $application->course?->title }}</h3>
                        <p><i class="fa-regular fa-calendar" aria-hidden="true"></i>{{ $application->intake ? $application->intake->label() : 'Start date to be confirmed' }}</p>
                    </div>
                    <span @class(['portal-tag', 'portal-tag--ok' => $application->status === 'enrolled', 'portal-tag--wait' => in_array($application->status, ['submitted', 'needs-info', 'approved'])])>{{ $application->statusLabel() }}</span>
                    @if ($application->status === 'enrolled' && $application->course)
                        @php $courseProgress = $progress[$application->course_id] ?? null; @endphp
                        @if ($courseProgress && $courseProgress['total'] > 0)
                            <div class="portal-course__progress">
                                <div class="progress__bar" role="progressbar" aria-valuenow="{{ $courseProgress['percent'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Course progress"><span style="width: {{ $courseProgress['percent'] }}%"></span></div>
                                <span>{{ $courseProgress['percent'] }}% complete, {{ $courseProgress['done'] }} of {{ $courseProgress['total'] }} lessons</span>
                            </div>
                        @endif
                        <a class="btn btn--accent btn--cut" href="{{ route('student.course', $application->course) }}">{{ $courseProgress && $courseProgress['done'] > 0 && $courseProgress['percent'] < 100 ? 'Continue course' : 'Open course' }}<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                    @elseif ($application->status === 'approved' && $application->order)
                        <a class="btn btn--accent btn--cut" href="{{ $application->order->payUrl() }}">Pay invoice {{ $application->order->reference }}</a>
                    @elseif ($application->isOpen())
                        <a class="text-link" href="{{ $application->statusUrl() }}">Open this application</a>
                    @endif
                </article>
            @empty
                <p>You are not enrolled on a course yet.</p>
            @endforelse
            <a class="text-link" href="{{ route('courses.index') }}">See all training courses</a>
        </div>
        <aside class="portal__side">
            @if ($certificates->where('status', 'valid')->isNotEmpty())
                <h2>My certificates</h2>
                @foreach ($certificates->where('status', 'valid') as $certificate)
                    <a class="portal-invoice" href="{{ route('student.certificate', $certificate) }}">
                        <span><strong>{{ $certificate->course_title }}</strong>{{ $certificate->number }}</span>
                        <span><strong><i class="fa-solid fa-award" aria-hidden="true"></i></strong>{{ $certificate->issued_on->format('j M Y') }}</span>
                    </a>
                @endforeach
            @endif
            <h2>Invoices and receipts</h2>
            @forelse ($orders as $order)
                <a class="portal-invoice" href="{{ $order->payUrl() }}">
                    <span><strong>{{ $order->reference }}</strong>{{ $order->description }}</span>
                    <span><strong>{{ $order->amountLabel() }}</strong>{{ $order->statusLabel() }}</span>
                </a>
            @empty
                <p>No invoices yet.</p>
            @endforelse
        </aside>
    </div>
</section>
@endsection
