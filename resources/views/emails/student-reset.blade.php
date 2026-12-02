@extends('emails.layout')

@section('content')
    @include('emails._heading', ['text' => 'Reset your student portal password'])
    <p>Dear {{ $student->name }}, we received a request to reset the password for your {{ config('afroiso.name') }} student portal account.</p>
    @include('emails._button', ['url' => $url, 'label' => 'Choose a new password'])
    <p>This link works once and expires in 30 minutes. If you did not ask for it, you can ignore this email and your password stays the same.</p>
@endsection
