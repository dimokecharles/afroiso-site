@extends('layouts.admin')
@section('title', 'Edit question')

@section('content')
<div class="head">
    <div>
        <h1>Edit question</h1>
        <p class="sub">{{ $quiz->title }}</p>
    </div>
    <a class="btn btn--plain" href="{{ route('admin.quizzes.edit', $quiz) }}">Back to the quiz</a>
</div>
<div class="panel">
    <form method="post" action="{{ route('admin.questions.update', $question) }}" class="form" style="max-width: none">
        @csrf @method('put')
        @include('admin.quizzes._question-fields', ['question' => $question, 'prefix' => 'edit'])
        <div class="field" style="max-width: 220px">
            <label for="position">Position in the quiz</label>
            <input id="position" name="position" type="number" min="0" value="{{ old('position', $question->position) }}">
        </div>
        <div class="form__actions"><button class="btn" type="submit">Save question</button></div>
    </form>
</div>
@endsection
