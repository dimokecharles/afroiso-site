@extends('layouts.admin')
@section('title', 'Quiz results')

@section('content')
<div class="head">
    <div>
        <h1>Quiz results</h1>
        <p class="sub">{{ $quiz->course->title }}: {{ $quiz->title }} (pass mark {{ $quiz->pass_mark }}%)</p>
    </div>
    <a class="btn btn--plain" href="{{ route('admin.progress.index', $quiz->course) }}">Back to student progress</a>
</div>
<div class="stats">
    <div class="stat"><strong>{{ $rows->count() }}</strong><span>{{ $rows->count() === 1 ? 'Student has' : 'Students have' }} taken it</span></div>
    <div class="stat"><strong>{{ $rows->where('passed', true)->count() }}</strong><span>Passed</span></div>
    <div class="stat"><strong>{{ $rows->isNotEmpty() ? round($rows->avg('best')) . '%' : 'No data yet' }}</strong><span>Average best mark</span></div>
</div>
<div class="panel">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Student</th><th>Email</th><th>Best mark</th><th>Result</th><th>Attempts</th><th>Last attempt</th><th><span class="vh">Actions</span></th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $row['student']?->name }}</td>
                        <td>{{ $row['student']?->email }}</td>
                        <td>{{ $row['best'] }}%</td>
                        <td><span @class(['tag', 'tag--ok' => $row['passed'], 'tag--bad' => ! $row['passed']])><i class="fa-solid {{ $row['passed'] ? 'fa-check' : 'fa-xmark' }}" aria-hidden="true"></i> {{ $row['passed'] ? 'Passed' : 'Not passed' }}</span></td>
                        <td>{{ $row['attempts'] }}{{ $quiz->max_attempts ? ' of ' . $quiz->max_attempts : '' }}</td>
                        <td>{{ $row['last']->format('j M Y, H:i') }}</td>
                        <td class="actions"><a href="{{ route('admin.quizzes.attempt', $row['bestAttempt']) }}">Best answers</a> <a href="{{ route('admin.quizzes.attempt', $row['latest']) }}">Latest answers</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7">No student has taken this quiz yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
