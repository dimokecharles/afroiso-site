@extends('emails.layout')
@if ($optional)
    @section('footnote', 'You can switch off announcement and reminder emails under "My details" in the student portal.')
@endif

@section('content')
    @include('emails._heading', ['text' => $heading])
    @if ($student)
        <p>Dear {{ $student->name }},</p>
    @endif
    <p>{!! nl2br(e($text)) !!}</p>
    @include('emails._button', ['url' => $linkUrl, 'label' => $linkLabel])
@endsection
