@extends('layouts.app')
@section('title', $term !== '' ? 'Search: ' . $term : 'Search')
@section('description', 'Search the AfroISO website for courses, publications and articles.')
@section('robots', 'noindex, follow')

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">Search</div>
        <h1>Search the website</h1>
        <form class="search-form" method="get" action="{{ route('search') }}" role="search">
            <label class="sr-only" for="q">Search for a course, book or article</label>
            <input id="q" name="q" type="search" value="{{ $term }}" maxlength="80" placeholder="Try ISO 9001, auditor or food safety" autofocus>
            <button class="btn btn--accent btn--cut" type="submit"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>Search</button>
        </form>
    </div>
</section>
<section class="section">
    <div class="container search-results">
        @if ($tooShort)
            <p>Type at least two letters to search.</p>
        @elseif ($term === '')
            <p>Type a course name, a standard such as ISO 14001, or a topic such as auditing.</p>
        @elseif ($total === 0)
            <p>Nothing matched "{{ $term }}". Try a shorter or different word, or <a href="{{ route('contact') }}">ask us</a>.</p>
        @else
            <p class="search-results__count">{{ $total }} {{ \Illuminate\Support\Str::plural('result', $total) }} for "{{ $term }}"</p>

            @if ($courses->isNotEmpty())
                <h2>Training courses</h2>
                <ul class="search-list">
                    @foreach ($courses as $course)
                        <li><a href="{{ route('courses.show', $course) }}">{{ $course->title }}</a>@if ($course->summary)<span>{{ $course->summary }}</span>@endif</li>
                    @endforeach
                </ul>
            @endif

            @if ($publications->isNotEmpty())
                <h2>Publications</h2>
                <ul class="search-list">
                    @foreach ($publications as $publication)
                        <li><a href="{{ route('publications') }}">{{ $publication->title }}</a>@if ($publication->description)<span>{{ \Illuminate\Support\Str::limit(strip_tags($publication->description), 160) }}</span>@endif</li>
                    @endforeach
                </ul>
            @endif

            @if ($posts->isNotEmpty())
                <h2>Articles</h2>
                <ul class="search-list">
                    @foreach ($posts as $post)
                        <li><a href="{{ route('blog.show', $post) }}">{{ $post->title }}</a>@if ($post->excerpt)<span>{{ \Illuminate\Support\Str::limit($post->excerpt, 160) }}</span>@endif</li>
                    @endforeach
                </ul>
            @endif

            @if ($pages)
                <h2>Pages</h2>
                <ul class="search-list">
                    @foreach ($pages as $page)
                        <li><a href="{{ $page['url'] }}">{{ $page['title'] }}</a><span>{{ $page['note'] }}</span></li>
                    @endforeach
                </ul>
            @endif
        @endif
    </div>
</section>
@endsection
