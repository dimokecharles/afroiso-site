<!doctype html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #1B2333; line-height: 1.5">
    @php $student = $application->student; @endphp
    @if ($kind === 'code')
        <h2 style="color: #0F1E45">Confirm your email address</h2>
        <p>Dear {{ $student->name }}, enter this code on the registration page to confirm your email address and send your application for {{ $application->course?->title }}:</p>
        <p style="font-size: 30px; font-weight: bold; letter-spacing: 6px; color: #0F1E45">{{ $code }}</p>
        <p>The code expires in {{ \App\Models\Application::CODE_MINUTES }} minutes. If you did not start a registration with us, ignore this email.</p>
        <p><a href="{{ $application->statusUrl() }}">Open the registration page</a></p>
    @elseif ($kind === 'office')
        <h2 style="color: #0F1E45">New student application</h2>
        <p>{{ $student->name }} has applied for {{ $application->course?->title }}{{ $application->intake ? ' (' . $application->intake->label() . ')' : '' }}.</p>
        <p><strong>Email:</strong> {{ $student->email }}</p>
        @if ($student->phone)<p><strong>Phone:</strong> {{ $student->phone }}</p>@endif
        <p><a href="{{ route('admin.applications.show', $application) }}">Review the application</a></p>
    @elseif ($kind === 'needs-info')
        <h2 style="color: #0F1E45">Your application needs more information</h2>
        <p>Dear {{ $student->name }}, thank you for applying for {{ $application->course?->title }}. Before we can approve your application we need the following:</p>
        <p style="border-left: 4px solid #F47216; padding-left: 12px">{!! nl2br(e($application->review_note)) !!}</p>
        <p><a href="{{ $application->statusUrl() }}">Open your application and add what is missing</a></p>
    @elseif ($kind === 'approved')
        <h2 style="color: #0F1E45">Your application is approved</h2>
        <p>Dear {{ $student->name }}, your application for {{ $application->course?->title }}{{ $application->intake ? ', starting ' . $application->intake->starts_on->format('j F Y') : '' }}, has been approved.</p>
        @if ($application->order)
            <p><strong>Invoice:</strong> {{ $application->order->reference }}<br><strong>Amount:</strong> {{ $application->order->amountLabel() }}</p>
            <p><a href="{{ $application->order->payUrl() }}">View and pay your invoice</a></p>
            <p>Your student portal account is switched on as soon as the payment is received.</p>
        @endif
    @elseif ($kind === 'rejected')
        <h2 style="color: #0F1E45">About your application</h2>
        <p>Dear {{ $student->name }}, thank you for applying for {{ $application->course?->title }}. We are not able to accept this application.</p>
        @if ($application->review_note)
            <p style="border-left: 4px solid #F47216; padding-left: 12px">{!! nl2br(e($application->review_note)) !!}</p>
        @endif
        <p>If you have questions, reply to this email or contact our office.</p>
    @elseif ($kind === 'welcome')
        <h2 style="color: #0F1E45">Welcome, {{ $student->name }}</h2>
        <p>Your payment was received and you are enrolled on {{ $application->course?->title }}{{ $application->intake ? ', starting ' . $application->intake->starts_on->format('j F Y') : '' }}.</p>
        <p>Your student portal is ready. Log in with your email address, {{ $student->email }}, and the password you chose when you registered.</p>
        <p><a href="{{ route('student.login') }}">Log in to the student portal</a></p>
    @else
        <h2 style="color: #0F1E45">We received your application</h2>
        <p>Dear {{ $student->name }}, thank you for applying for {{ $application->course?->title }}{{ $application->intake ? ', starting ' . $application->intake->starts_on->format('j F Y') : '' }}. Your application number is {{ $application->reference() }}.</p>
        <p>Our office will review your details and documents. If anything is missing we will email you. Once the application is approved you will receive an invoice to pay online.</p>
        <p><a href="{{ $application->statusUrl() }}">Check the status of your application</a></p>
    @endif
    @if ($kind !== 'office')
        <p style="color: #4A5568; font-size: 13px">{{ config('afroiso.name') }}, {{ config('afroiso.address') }}. Questions: {{ config('afroiso.email') }}</p>
    @endif
</body>
</html>
