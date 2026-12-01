@extends('layouts.app')
@section('title', 'Announcements')
@section('robots', 'noindex, nofollow')

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">Student portal</div>
        <h1>Announcements</h1>
        <p>News and reminders from your facilitators and our office.</p>
    </div>
</section>
@include('student._nav')
<section class="section">
    <div class="container narrow lesson">
        @forelse ($announcements as $announcement)
            @php $isNew = ! $since || $announcement->created_at->gt($since); @endphp
            <article @class(['notice-card', 'is-new' => $isNew])>
                <p class="notice-card__meta">{{ $announcement->created_at->format('j F Y') }} &middot; {{ $announcement->course?->title ?? 'All students' }}@if ($isNew) <span class="portal-tag portal-tag--wait">New</span>@endif</p>
                <h2>{{ $announcement->title }}</h2>
                <p>{!! nl2br(e($announcement->body)) !!}</p>
            </article>
        @empty
            <p>There are no announcements yet.</p>
        @endforelse
    </div>
</section>
@endsection
