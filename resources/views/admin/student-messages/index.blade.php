@extends('layouts.admin')
@section('title', 'Student messages')

@section('content')
<div class="head">
    <div>
        <h1>Student messages</h1>
        <p class="sub">{{ $waiting }} {{ $waiting === 1 ? 'conversation is' : 'conversations are' }} waiting for a reply</p>
    </div>
</div>
<div class="panel">
    <ul class="inbox">
        @forelse ($conversations as $conversation)
            <li @class(['inbox__item', 'is-waiting' => $conversation->awaiting_reply])>
                <a href="{{ route('admin.student-messages.show', $conversation) }}">
                    <span class="inbox__who">{{ $conversation->name }} <span class="muted">{{ $conversation->course?->title ?? 'To the office' }}</span></span>
                    <span class="inbox__subject">{{ $conversation->subject }}</span>
                    <span class="inbox__preview">{{ \Illuminate\Support\Str::limit($conversation->message, 110) }}</span>
                </a>
                <div class="inbox__meta">
                    <span @class(['tag', 'tag--new' => $conversation->awaiting_reply, 'tag--ok' => ! $conversation->awaiting_reply])>{{ $conversation->awaiting_reply ? 'Waiting for a reply' : 'Replied' }}</span>
                    <span class="muted">{{ ($conversation->last_message_at ?? $conversation->created_at)->format('j M Y, H:i') }}</span>
                    <span class="muted">{{ $conversation->messages_count + 1 }} {{ $conversation->messages_count === 0 ? 'message' : 'messages' }}</span>
                </div>
            </li>
        @empty
            <li class="inbox__empty">No student has written yet.</li>
        @endforelse
    </ul>
    <div class="pagination">{{ $conversations->links('admin._pagination') }}</div>
</div>
<div class="panel">
    <p class="muted">Students write from the Messages page of the student portal and choose a course or the office. Facilitators see the conversations for their own courses. Your reply appears in the student's portal and is also emailed to them.</p>
</div>
@endsection
