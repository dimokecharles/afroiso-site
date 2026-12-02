@extends('emails.layout')
@php
    $student = $application->student;
    $course = $application->course?->title;
    $starting = $application->intake ? ', starting ' . $application->intake->starts_on->format('j F Y') : '';
@endphp
@if ($kind === 'office')
    @section('staff', '1')
@endif

@section('content')
    @if ($kind === 'code')
        @include('emails._heading', ['text' => 'Confirm your email address'])
        <p>Dear {{ $student->name }}, enter this code on the registration page to confirm your email address and send your application for {{ $course }}:</p>
        <p style="margin: 0 0 18px; padding: 16px; background: #F3F5F9; text-align: center; font-size: 32px; font-weight: bold; letter-spacing: 8px; color: #0F1E45;">{{ $code }}</p>
        <p>The code expires in {{ \App\Models\Application::CODE_MINUTES }} minutes. If you did not start a registration with us, ignore this email.</p>
        @include('emails._button', ['url' => $application->statusUrl(), 'label' => 'Open the registration page'])
    @elseif ($kind === 'office')
        @include('emails._heading', ['text' => 'New student application'])
        <p>{{ $student->name }} has applied for {{ $course }}{{ $application->intake ? ' (' . $application->intake->label() . ')' : '' }}.</p>
        @include('emails._facts', ['facts' => ['Email' => $student->email, 'Phone' => $student->phone]])
        @include('emails._button', ['url' => route('admin.applications.show', $application), 'label' => 'Review the application'])
    @elseif ($kind === 'needs-info')
        @include('emails._heading', ['text' => 'Your application needs more information'])
        <p>Dear {{ $student->name }}, thank you for applying for {{ $course }}. Before we can approve your application we need the following:</p>
        @include('emails._quote', ['text' => $application->review_note])
        @include('emails._button', ['url' => $application->statusUrl(), 'label' => 'Open your application and add what is missing'])
    @elseif ($kind === 'approved')
        @include('emails._heading', ['text' => 'Your application is approved'])
        <p>Dear {{ $student->name }}, your application for {{ $course }}{{ $starting }}, has been approved.</p>
        @if ($application->order)
            @include('emails._facts', ['facts' => ['Invoice' => $application->order->reference, 'Amount' => $application->order->amountLabel()]])
            @include('emails._button', ['url' => $application->order->payUrl(), 'label' => 'View and pay your invoice'])
            <p>Your student portal account is switched on as soon as the payment is received.</p>
        @endif
    @elseif ($kind === 'rejected')
        @include('emails._heading', ['text' => 'About your application'])
        <p>Dear {{ $student->name }}, thank you for applying for {{ $course }}. We are not able to accept this application.</p>
        @if ($application->review_note)
            @include('emails._quote', ['text' => $application->review_note])
        @endif
        <p>If you have questions, reply to this email or contact our office.</p>
    @elseif ($kind === 'welcome')
        @include('emails._heading', ['text' => 'Welcome, ' . $student->name])
        <p>{{ $application->team_seat_id ? 'Your place is confirmed' : 'Your payment was received' }} and you are enrolled on {{ $course }}{{ $starting }}.</p>
        <p>Your student portal is ready. Log in with your email address, {{ $student->email }}, and the password you chose when you registered.</p>
        @include('emails._button', ['url' => route('student.login'), 'label' => 'Log in to the student portal'])
    @else
        @include('emails._heading', ['text' => 'We received your application'])
        <p>Dear {{ $student->name }}, thank you for applying for {{ $course }}{{ $starting }}.</p>
        @include('emails._facts', ['facts' => ['Application number' => $application->reference()]])
        <p>Our office will review your details and documents. If anything is missing we will email you. Once the application is approved you will receive an invoice to pay online.</p>
        @include('emails._button', ['url' => $application->statusUrl(), 'label' => 'Check the status of your application'])
    @endif
@endsection
