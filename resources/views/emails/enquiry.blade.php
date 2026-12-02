@extends('emails.layout')
@section('staff', '1')

@section('content')
    @include('emails._heading', ['text' => 'New website enquiry'])
    @include('emails._facts', ['facts' => [
        'Name' => $enquiry->name,
        'Organisation' => $enquiry->organisation,
        'Email' => $enquiry->email,
        'Phone' => $enquiry->phone,
        'Interested in' => $enquiry->interest,
        'Regarding' => $enquiry->subject,
    ]])
    <p><strong>Message</strong></p>
    @include('emails._quote', ['text' => $enquiry->message])
    <p style="font-size: 13px; color: #4A5568;">Reply to this email to answer {{ $enquiry->name }} directly.</p>
@endsection
