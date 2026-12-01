@extends('layouts.app')
@section('title', 'Messages')
@section('robots', 'noindex, nofollow')

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">Student portal</div>
        <h1>Messages</h1>
        <p>Write to your facilitator or to our office, and read their replies here.</p>
    </div>
</section>
@include('student._nav')
<section class="section">
    <div class="container portal">
        <div class="portal__main">
            <h2>My conversations</h2>
            @forelse ($conversations as $conversation)
                <a class="portal-thread" href="{{ route('student.messages.show', $conversation) }}">
                    <span><strong>{{ $conversation->subject }}</strong>{{ $conversation->course?->title ?? 'Our office' }}</span>
                    <span><strong>{{ $conversation->awaiting_reply ? 'Waiting for a reply' : 'Replied' }}</strong>{{ ($conversation->last_message_at ?? $conversation->created_at)->format('j M Y') }}, {{ $conversation->messages_count + 1 }} {{ $conversation->messages_count === 0 ? 'message' : 'messages' }}</span>
                </a>
            @empty
                <p>You have not sent any messages yet.</p>
            @endforelse
        </div>
        <aside class="portal__side contact__form">
            <h2>New message</h2>
            @if ($errors->any())
                <div class="form-error" role="alert">{{ $errors->first() }}</div>
            @endif
            <form method="post" action="{{ route('student.messages.store') }}" class="form">
                @csrf
                <div class="field">
                    <label for="course_id">Who is it for?</label>
                    <select id="course_id" name="course_id">
                        <option value="">Our office (payments, certificates, anything else)</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected((int) old('course_id') === $course->id)>Facilitator: {{ $course->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="subject">Subject</label>
                    <input id="subject" name="subject" type="text" maxlength="160" value="{{ old('subject') }}" required>
                </div>
                <div class="field">
                    <label for="body">Your message</label>
                    <textarea id="body" name="body" rows="6" required>{{ old('body') }}</textarea>
                </div>
                <button class="btn btn--accent btn--cut" type="submit">Send message<i class="fa-solid fa-paper-plane" aria-hidden="true"></i></button>
            </form>
        </aside>
    </div>
</section>
@endsection
