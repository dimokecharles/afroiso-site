@extends('layouts.app')
@section('title', $post->title)
@section('description', $post->summary())
@if ($post->cover_path)
    @section('image', asset($post->cover_path))
@endif
@unless ($post->isLive())
    @section('robots', 'noindex, nofollow')
@endunless

@push('structured-data')
    @php
        $article = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $post->title,
            'description' => $post->summary(),
            'datePublished' => optional($post->published_at)->toIso8601String(),
            'dateModified' => optional($post->updated_at)->toIso8601String(),
            'mainEntityOfPage' => route('blog.show', $post),
            'publisher' => ['@id' => url('/') . '#organisation'],
        ];
        if ($post->author) {
            $article['author'] = ['@type' => 'Person', 'name' => $post->author];
        }
        if ($post->cover_path) {
            $article['image'] = asset($post->cover_path);
        }
    @endphp
    <script type="application/ld+json">{!! json_encode($article, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<section class="page-head page-head--about">
    <div class="container narrow">
        <div class="eyebrow eyebrow--light"><a href="{{ route('blog.index') }}">Blog</a></div>
        <h1>{{ $post->title }}</h1>
        @include('blog._meta', ['post' => $post])
    </div>
</section>
<section class="section">
    <div class="container narrow">
        @unless ($post->isLive())
            <div class="form-error" role="status"><strong>{{ $post->statusLabel() }}.</strong> Only staff who are signed in can see this article.</div>
        @endunless
        @if ($post->cover_path)
            <div class="article__cover"><img src="{{ asset($post->cover_path) }}" alt=""></div>
        @endif
        <div class="prose policy">
            {!! \App\Support\SimpleText::toHtml($post->body) !!}
        </div>
        <div class="article__end">
            <a class="btn btn--accent btn--cut" href="{{ route('courses.index') }}">See our training courses<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            <a class="btn btn--outline btn--cut" href="{{ route('blog.index') }}">All articles</a>
        </div>
    </div>
</section>
@if ($more->isNotEmpty())
<section class="section section--tint">
    <div class="container">
        <div class="section__head">
            <div class="eyebrow">Keep reading</div>
            <h2>More articles</h2>
        </div>
        @include('blog._cards', ['posts' => $more])
    </div>
</section>
@endif
@endsection
