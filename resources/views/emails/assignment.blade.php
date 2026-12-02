@extends('emails.layout')
@php
    $assignment = $submission->assignment;
    $student = $submission->student;
@endphp
@if ($kind === 'handed-in')
    @section('staff', '1')
@endif

@section('content')
    @if ($kind === 'handed-in')
        @include('emails._heading', ['text' => 'Assignment to mark'])
        <p>{{ $student->name }} has handed in "{{ $assignment->title }}" for {{ $assignment->course?->title }}.</p>
        @include('emails._button', ['url' => route('admin.marking.show', $submission), 'label' => 'Open the submission'])
    @elseif ($kind === 'resubmit')
        @include('emails._heading', ['text' => 'Please resubmit your assignment'])
        <p>Dear {{ $student->name }}, your facilitator has looked at "{{ $assignment->title }}" and asks you to hand it in again.</p>
        @include('emails._quote', ['text' => $submission->feedback])
        @include('emails._button', ['url' => route('student.assignment', $assignment), 'label' => 'Open the assignment'])
    @else
        @include('emails._heading', ['text' => 'Your assignment has been marked'])
        <p>Dear {{ $student->name }}, "{{ $assignment->title }}" has been marked.</p>
        @include('emails._facts', ['facts' => ['Mark' => $submission->mark . ' out of ' . $assignment->max_mark . ' (' . $submission->percent() . '%)']])
        @include('emails._button', ['url' => route('student.assignment', $assignment), 'label' => 'Read your feedback in the student portal'])
    @endif
@endsection
