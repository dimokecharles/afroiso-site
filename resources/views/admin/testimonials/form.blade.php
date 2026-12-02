@extends('layouts.admin')
@section('title', $testimonial->exists ? 'Edit testimonial' : 'Add a testimonial')

@section('content')
<div class="head">
    <h1>{{ $testimonial->exists ? 'Edit testimonial' : 'Add a testimonial' }}</h1>
    <a class="btn btn--plain" href="{{ route('admin.testimonials.index') }}">Back to testimonials</a>
</div>
<div class="panel">
    <form method="post" enctype="multipart/form-data" action="{{ $testimonial->exists ? route('admin.testimonials.update', $testimonial) : route('admin.testimonials.store') }}" class="form">
        @csrf
        @if ($testimonial->exists) @method('put') @endif
        <div class="form__row">
            <div class="field">
                <label for="name">Name</label>
                <input id="name" name="name" type="text" maxlength="120" value="{{ old('name', $testimonial->name) }}" required>
            </div>
            <div class="field">
                <label for="role">Job title and company, or course taken</label>
                <input id="role" name="role" type="text" maxlength="160" value="{{ old('role', $testimonial->role) }}">
            </div>
            <div class="field">
                <label for="sort_order">Position in the list</label>
                <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $testimonial->sort_order ?? 0) }}">
            </div>
        </div>
        <div class="field">
            <label for="quote">What they said</label>
            <textarea id="quote" name="quote" rows="5" maxlength="1000" required>{{ old('quote', $testimonial->quote) }}</textarea>
        </div>
        <div class="field">
            <label for="photo">Photo (optional)</label>
            @if ($testimonial->photo_path)
                <img class="cover-preview" src="{{ asset($testimonial->photo_path) }}" alt="Current photo">
            @endif
            <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
            <small>JPG, PNG or WebP, up to 4 MB. Without a photo the first letter of the name is shown.</small>
        </div>
        <label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $testimonial->is_published))> Show this testimonial on the homepage</label>
        <div class="form__actions"><button class="btn" type="submit">Save testimonial</button></div>
    </form>
</div>
@endsection
