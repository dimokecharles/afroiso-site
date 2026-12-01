<!doctype html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #1B2333; line-height: 1.5">
    @php $assignment = $submission->assignment; $student = $submission->student; @endphp
    @if ($kind === 'handed-in')
        <h2 style="color: #0F1E45">Assignment to mark</h2>
        <p>{{ $student->name }} has handed in "{{ $assignment->title }}" for {{ $assignment->course?->title }}.</p>
        <p><a href="{{ route('admin.marking.show', $submission) }}">Open the submission</a></p>
    @elseif ($kind === 'resubmit')
        <h2 style="color: #0F1E45">Please resubmit your assignment</h2>
        <p>Dear {{ $student->name }}, your facilitator has looked at "{{ $assignment->title }}" and asks you to hand it in again.</p>
        <p style="border-left: 4px solid #F47216; padding-left: 12px">{!! nl2br(e($submission->feedback)) !!}</p>
        <p><a href="{{ route('student.assignment', $assignment) }}">Open the assignment</a></p>
    @else
        <h2 style="color: #0F1E45">Your assignment has been marked</h2>
        <p>Dear {{ $student->name }}, "{{ $assignment->title }}" has been marked.</p>
        <p><strong>Mark:</strong> {{ $submission->mark }} out of {{ $assignment->max_mark }} ({{ $submission->percent() }}%)</p>
        <p><a href="{{ route('student.assignment', $assignment) }}">Read your feedback in the student portal</a></p>
    @endif
    @if ($kind !== 'handed-in')
        <p style="color: #4A5568; font-size: 13px">{{ config('afroiso.name') }}, {{ config('afroiso.address') }}. Questions: {{ config('afroiso.email') }}</p>
    @endif
</body>
</html>
