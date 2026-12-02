@extends('layouts.app')
@section('title', 'ISO Training Courses and Dates')
@section('description', 'E-learning courses from AfroISO: ISO 9001, ISO 14001, ISO 45001, ISO/IEC 27001, food safety and internal auditor training, with start dates and fees.')

@section('content')
<section class="page-head">
    <div class="container">
        <div class="eyebrow eyebrow--light">Training courses</div>
        <h1>Courses and dates</h1>
        <p>All courses are delivered through our e-learning platform and are open to individuals and organisations.</p>
    </div>
</section>
<section class="section">
    <div class="container">
        @if (count($categories) > 1)
            <nav class="chips" aria-label="Show courses by category">
                <a @class(['chip', 'is-active' => $chosen === '']) href="{{ route('courses.index') }}" @if ($chosen === '') aria-current="true" @endif>All courses</a>
                @foreach ($categories as $key => $name)
                    <a @class(['chip', 'is-active' => $chosen === $key]) href="{{ route('courses.index', ['category' => $key]) }}" @if ($chosen === $key) aria-current="true" @endif>{{ $name }}</a>
                @endforeach
            </nav>
        @endif
        @include('courses._intake', ['courses' => $courses])
    </div>
</section>
@endsection
