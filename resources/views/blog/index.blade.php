@extends('layouts.app')
@section('title', 'Blog: ISO Standards Explained')
@section('description', 'Articles from AfroISO Institute & Consultants on ISO management system standards, auditing, food safety and certification.')

@if ($posts->isEmpty())
    @section('robots', 'noindex, follow')
@endif

@php
    $lead = $posts->onFirstPage() ? $posts->first() : null;
    $rest = $lead ? $posts->slice(1) : $posts;
@endphp

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">Blog</div>
        <h1>ISO standards, explained.</h1>
        <p>Articles from our trainers and consultants on management systems, auditing and certification.</p>
    </div>
</section>
<section class="section">
    <div class="container">
        @if ($posts->isEmpty())
            <p>Our first articles will be published here soon.</p>
        @endif
        @if ($lead)
            <article class="post-lead">
                <a class="post-lead__image" href="{{ route('blog.show', $lead) }}" tabindex="-1" aria-hidden="true">
                    @if ($lead->cover_path)
                        <img src="{{ asset($lead->cover_path) }}" alt="">
                    @else
                        <span class="post-image--empty"><i class="fa-solid fa-newspaper"></i></span>
                    @endif
                </a>
                <div class="post-lead__body">
                    <div class="eyebrow">Latest article</div>
                    <h2><a href="{{ route('blog.show', $lead) }}">{{ $lead->title }}</a></h2>
                    @include('blog._meta', ['post' => $lead])
                    <p>{{ $lead->summary() }}</p>
                    <a class="text-link" href="{{ route('blog.show', $lead) }}">Read the article<span class="sr-only">: {{ $lead->title }}</span></a>
                </div>
            </article>
        @endif
        @if ($rest->isNotEmpty())
            @include('blog._cards', ['posts' => $rest])
        @endif
        @if ($posts->hasPages())
            <nav class="post-pages" aria-label="More articles">
                @if ($posts->previousPageUrl())
                    <a class="btn btn--outline btn--cut" href="{{ $posts->previousPageUrl() }}" rel="prev"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Newer articles</a>
                @else
                    <span></span>
                @endif
                @if ($posts->hasMorePages())
                    <a class="btn btn--outline btn--cut" href="{{ $posts->nextPageUrl() }}" rel="next">Older articles<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                @endif
            </nav>
        @endif
    </div>
</section>
@endsection
