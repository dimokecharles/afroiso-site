@extends('layouts.admin')
@section('title', 'Student progress')

@section('content')
<div class="head">
    <div>
        <h1>Student progress</h1>
        <p class="sub">{{ $course->title }}: {{ $total }} published {{ $total === 1 ? 'lesson' : 'lessons' }}</p>
    </div>
    <a class="btn btn--plain" href="{{ route('admin.enrolments.index') }}">Back to enrolments</a>
</div>
<div class="stats">
    <div class="stat"><strong>{{ $rows->count() }}</strong><span>Enrolled {{ $rows->count() === 1 ? 'student' : 'students' }}</span></div>
    <div class="stat"><strong>{{ $average }}%</strong><span>Average progress</span></div>
    <div class="stat"><strong>{{ $finished }}</strong><span>Finished every lesson</span></div>
    <div class="stat"><strong>{{ $notStarted }}</strong><span>Not started yet</span></div>
</div>
<div class="panel">
    @if ($total === 0)
        <p class="muted">This course has no published lessons yet, so there is no progress to show.</p>
    @endif
    <div class="table-wrap">
        <table>
            <thead><tr><th>Student</th><th>Email</th><th>Intake</th><th>Progress</th><th>Lessons done</th><th>Last lesson completed</th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $row['student']->name }}</td>
                        <td><a href="mailto:{{ $row['student']->email }}">{{ $row['student']->email }}</a></td>
                        <td>{{ $row['application']->intake?->starts_on->format('j M Y') ?? 'Not set' }}</td>
                        <td><span class="meter"><span style="width: {{ $row['percent'] }}%"></span></span>{{ $row['percent'] }}%</td>
                        <td>{{ $row['done'] }} of {{ $total }}</td>
                        <td>{{ $row['last'] ? \Illuminate\Support\Carbon::parse($row['last'])->format('j M Y') : 'Not started' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">No students are enrolled on this course yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
