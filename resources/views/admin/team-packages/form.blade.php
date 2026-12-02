@extends('layouts.admin')
@section('title', $package->exists ? 'Edit team package' : 'New team package')

@section('content')
<div class="head">
    <h1>{{ $package->exists ? 'Edit team package' : 'New team package' }}</h1>
    <a class="btn btn--plain" href="{{ route('admin.team-packages.index') }}">Back to team packages</a>
</div>
<div class="panel">
    <form method="post" action="{{ $package->exists ? route('admin.team-packages.update', $package) : route('admin.team-packages.store') }}" class="form">
        @csrf
        @if ($package->exists) @method('put') @endif
        <div class="field">
            <label for="course_id">Course</label>
            <select id="course_id" name="course_id" required>
                <option value="">Choose a course</option>
                @foreach ($courses as $course)
                    <option value="{{ $course->id }}" @selected((int) old('course_id', $package->course_id) === $course->id)>{{ $course->title }}{{ $course->fee !== null ? ' (US$' . number_format((float) $course->fee, 2) . ' each)' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="title">Name of the package</label>
            <input id="title" name="title" type="text" value="{{ old('title', $package->title) }}" required>
            <small>For example: Team of 5.</small>
        </div>
        <div class="form__row">
            <div class="field">
                <label for="seats">Number of seats</label>
                <input id="seats" name="seats" type="number" min="2" max="1000" value="{{ old('seats', $package->seats) }}" required>
            </div>
            <div class="field">
                <label for="price">Price for the whole package (US$)</label>
                <input id="price" name="price" type="number" step="0.01" min="0.01" value="{{ old('price', $package->price) }}" required>
            </div>
        </div>
        <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $package->is_active))> On offer: shown on the course page</label>
        <div class="form__actions"><button class="btn" type="submit">Save team package</button></div>
    </form>
</div>
@endsection
