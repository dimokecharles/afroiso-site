@extends('layouts.app')
@section('title', 'Your application')
@section('robots', 'noindex, nofollow')

@php
    $icons = ['submitted' => 'fa-hourglass-half', 'needs-info' => 'fa-circle-exclamation', 'approved' => 'fa-circle-check', 'enrolled' => 'fa-graduation-cap', 'rejected' => 'fa-circle-xmark'];
@endphp

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">Student registration</div>
        <h1>{{ session('submitted') ? 'Thank you. We received your application.' : 'Your application' }}</h1>
        <p>Application {{ $application->reference() }} for {{ $application->course?->title }}</p>
    </div>
</section>
<section class="section">
    <div class="container narrow">
        @if (session('status'))
            <div class="form-ok" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="form-error" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="vnotice vnotice--{{ $application->status }}" role="status">
            <i class="fa-solid {{ $icons[$application->status] ?? 'fa-circle-info' }}" aria-hidden="true"></i>
            <div>
                <h2>{{ $application->statusLabel() }}</h2>
                @if ($application->status === 'submitted')
                    <p>Our office is reviewing your details and documents. We will email {{ $application->student->email }} when there is news. Keep this page's address to check back; it is private to you.</p>
                @elseif ($application->status === 'needs-info')
                    <p>Before we can approve your application, we need the following:</p>
                    <p class="reg-note">{!! nl2br(e($application->review_note)) !!}</p>
                @elseif ($application->status === 'approved')
                    <p>Your application is approved. Pay your invoice to complete your enrolment and open your student portal account.</p>
                    @if ($application->order)
                        <a class="btn btn--accent btn--cut" href="{{ $application->order->payUrl() }}">View and pay invoice {{ $application->order->reference }}<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                    @endif
                @elseif ($application->status === 'enrolled')
                    <p>You are enrolled and your student portal account is open. Log in with {{ $application->student->email }} and the password you chose when you registered.</p>
                    <a class="btn btn--primary btn--cut" href="{{ route('student.login') }}">Log in to the student portal</a>
                @else
                    <p>We are not able to accept this application.</p>
                    @if ($application->review_note)
                        <p class="reg-note">{!! nl2br(e($application->review_note)) !!}</p>
                    @endif
                    <a class="btn btn--primary btn--cut" href="{{ route('contact', ['subject' => 'Application ' . $application->reference()]) }}">Contact our office</a>
                @endif
            </div>
        </div>

        <div class="pay-card">
            <dl class="cert__facts">
                <div><dt>Name</dt><dd>{{ $application->student->name }}</dd></div>
                <div><dt>Course</dt><dd>{{ $application->course?->title }}</dd></div>
                <div><dt>Intake</dt><dd>{{ $application->intake ? $application->intake->label() : 'To be confirmed' }}</dd></div>
                <div><dt>Sent on</dt><dd>{{ $application->created_at->format('j F Y') }}</dd></div>
                <div><dt>Documents received</dt><dd>{{ $application->documents->map->kindLabel()->unique()->implode(', ') ?: 'None yet' }}</dd></div>
            </dl>
        </div>

        @if ($application->isOpen())
            <div class="reg-more">
                <h2>{{ $application->status === 'needs-info' ? 'Add what is missing' : 'Add another document' }}</h2>
                <p>PDF or a clear photo (JPG or PNG), up to 4 MB each.</p>
                <form method="post" action="{{ route('register.documents', ['application' => $application->token]) }}" class="form" enctype="multipart/form-data">
                    @csrf
                    @foreach (\App\Models\Application::DOCUMENTS as $kind => $label)
                        <div class="field field--file">
                            <label for="doc_{{ $kind }}">{{ $label }}</label>
                            <input id="doc_{{ $kind }}" name="doc_{{ $kind }}" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                        </div>
                    @endforeach
                    <button class="btn btn--primary btn--cut" type="submit">Upload</button>
                </form>
            </div>
        @endif
    </div>
</section>
@endsection
