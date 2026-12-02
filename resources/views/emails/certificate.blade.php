@extends('emails.layout')

@section('content')
    @include('emails._heading', ['text' => 'Congratulations, ' . $certificate->holder_name])
    <p>You have completed {{ $certificate->course_title }}. Your certificate is ready in the student portal.</p>
    @include('emails._facts', ['facts' => ['Certificate number' => $certificate->number]])
    @include('emails._button', ['url' => route('student.certificate', $certificate), 'label' => 'View and print your certificate'])
    <p>Anyone can confirm that the certificate is genuine at <a href="{{ route('verify', ['number' => $certificate->number]) }}">{{ route('verify') }}</a>, or by scanning the QR code printed on it.</p>
@endsection
