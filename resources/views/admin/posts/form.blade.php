@extends('layouts.admin')
@section('title', $post->exists ? 'Edit article' : 'Write an article')

@section('content')
<div class="head">
    <h1>{{ $post->exists ? 'Edit article' : 'Write an article' }}</h1>
    <a class="btn btn--plain" href="{{ route('admin.posts.index') }}">Back to the blog</a>
</div>
<div class="panel">
    <form method="post" enctype="multipart/form-data" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}" class="form">
        @csrf
        @if ($post->exists) @method('put') @endif
        <div class="field">
            <label for="title">Title</label>
            <input id="title" name="title" type="text" value="{{ old('title', $post->title) }}" required>
        </div>
        <div class="field">
            <label for="slug">Page link</label>
            <input id="slug" name="slug" type="text" value="{{ old('slug', $post->slug) }}">
            <small>Leave empty to create it from the title. It appears in the address, for example /blog/what-is-iso-9001.</small>
        </div>
        <div class="field">
            <label for="excerpt">Short summary</label>
            <textarea id="excerpt" name="excerpt" rows="2" maxlength="300">{{ old('excerpt', $post->excerpt) }}</textarea>
            <small>One or two sentences shown in lists and on Google. Leave empty to use the start of the article.</small>
        </div>
        <div class="field">
            <label for="body">Article</label>
            <textarea id="body" name="body" rows="20" required>{{ old('body', $post->body) }}</textarea>
            <small>Leave an empty line between paragraphs. Start a line with ## for a heading, with - for a bullet point, or with 1. for a numbered point.</small>
        </div>
        <div class="form__row">
            <div class="field">
                <label for="author">Author</label>
                <input id="author" name="author" type="text" maxlength="120" value="{{ old('author', $post->author) }}">
            </div>
            <div class="field">
                <label for="published_at">Date</label>
                <input id="published_at" name="published_at" type="date" value="{{ old('published_at', $post->published_at?->format('Y-m-d')) }}">
                <small>Leave empty for today. With a date in the future the article appears on that day.</small>
            </div>
        </div>
        <div class="field">
            <label for="cover">Picture</label>
            @if ($post->cover_path)
                <img class="cover-preview" src="{{ asset($post->cover_path) }}" alt="Current picture">
            @endif
            <input id="cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp">
            <small>JPG, PNG or WebP, up to 4 MB. A wide picture works best. Choosing a new file replaces the current one.</small>
        </div>
        <label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $post->is_published))> Publish this article on the website</label>
        <div class="form__actions"><button class="btn" type="submit">Save article</button></div>
    </form>
</div>
@endsection
