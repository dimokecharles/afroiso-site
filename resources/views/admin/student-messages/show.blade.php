@extends('layouts.admin')
@section('title', $conversation->subject)

@section('content')
<div class="head">
    <div>
        <h1>{{ $conversation->subject }}</h1>
        <p class="sub">{{ $conversation->name }} (<a href="mailto:{{ $conversation->email }}">{{ $conversation->email }}</a>), {{ $conversation->course?->title ?? 'to the office' }}</p>
    </div>
    <a class="btn btn--plain" href="{{ route('admin.student-messages.index') }}">Back to student messages</a>
</div>
<div class="panel" id="conversation">
    <div class="thread">
        <div class="bubble bubble--in">
            <div class="bubble__meta">{{ $conversation->name }}, {{ $conversation->created_at->format('j M Y, H:i') }}</div>
            <p>{!! nl2br(e($conversation->message)) !!}</p>
        </div>
        @foreach ($conversation->messages as $message)
            <div @class(['bubble', 'bubble--out' => $message->isOutgoing(), 'bubble--in' => ! $message->isOutgoing()])>
                <div class="bubble__meta">{{ $message->isOutgoing() ? ($message->user?->name ?? 'Staff') : $conversation->name }}, {{ $message->created_at->format('j M Y, H:i') }}</div>
                <p>{!! nl2br(e($message->body)) !!}</p>
            </div>
        @endforeach
    </div>
    <form method="post" action="{{ route('admin.student-messages.reply', $conversation) }}" class="form" style="margin-top: 20px">
        @csrf
        <div class="field">
            <label for="body">Reply to {{ $conversation->name }}</label>
            <textarea id="body" name="body" rows="5" required>{{ old('body') }}</textarea>
            <small>The student reads it in the portal and also gets it by email.</small>
        </div>
        <div class="form__actions"><button class="btn" type="submit">Send reply</button></div>
    </form>
</div>
@endsection
