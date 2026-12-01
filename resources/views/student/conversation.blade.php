@extends('layouts.app')
@section('title', $conversation->subject)
@section('robots', 'noindex, nofollow')

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">Messages</div>
        <h1>{{ $conversation->subject }}</h1>
        <p>{{ $conversation->course ? 'With your facilitator for ' . $conversation->course->title : 'With our office' }}</p>
    </div>
</section>
@include('student._nav')
<section class="section">
    <div class="container narrow lesson">
        <a class="text-link text-link--back" href="{{ route('student.messages') }}">All messages</a>
        @if (session('status'))
            <div class="form-ok" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="form-error" role="alert">{{ $errors->first() }}</div>
        @endif
        <div class="chat">
            <div class="chat__msg chat__msg--mine">
                <p class="chat__meta">You, {{ $conversation->created_at->format('j M Y, H:i') }}</p>
                <p>{!! nl2br(e($conversation->message)) !!}</p>
            </div>
            @foreach ($conversation->messages as $message)
                <div @class(['chat__msg', 'chat__msg--mine' => ! $message->isOutgoing(), 'chat__msg--staff' => $message->isOutgoing()])>
                    <p class="chat__meta">{{ $message->isOutgoing() ? ($message->user?->name ?? config('afroiso.name')) : 'You' }}, {{ $message->created_at->format('j M Y, H:i') }}</p>
                    <p>{!! nl2br(e($message->body)) !!}</p>
                </div>
            @endforeach
        </div>
        <form method="post" action="{{ route('student.messages.reply', $conversation) }}" class="form chat__form">
            @csrf
            <div class="field">
                <label for="body">Write a reply</label>
                <textarea id="body" name="body" rows="4" required>{{ old('body') }}</textarea>
            </div>
            <button class="btn btn--accent btn--cut" type="submit">Send<i class="fa-solid fa-paper-plane" aria-hidden="true"></i></button>
        </form>
    </div>
</section>
@endsection
