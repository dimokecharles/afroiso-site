@extends('emails.layout')

@section('content')
    <p>Dear {{ $enquiry->name }},</p>
    <p>{!! nl2br(e($reply->body)) !!}</p>
    <p>{{ $reply->user?->name ?? 'The office' }}<br>{{ config('afroiso.name') }}</p>
    <hr style="border: 0; border-top: 1px solid #D9DEE8; margin: 24px 0;">
    <p style="font-size: 13px; color: #4A5568;">Your message of {{ $enquiry->created_at->format('j F Y') }}:</p>
    <p style="font-size: 13px; color: #4A5568;">{!! nl2br(e($enquiry->message)) !!}</p>
@endsection
