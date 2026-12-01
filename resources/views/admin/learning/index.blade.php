@extends('layouts.admin')
@section('title', 'Learning analytics')

@php $percent = fn ($value) => $value === null ? 'No data yet' : $value . '%'; @endphp

@section('content')
<div class="head">
    <div>
        <h1>Learning analytics</h1>
        <p class="sub">How students are getting on in the student portal</p>
    </div>
</div>
<div class="kpis">
    <div class="kpi">
        <span class="kpi__label"><i class="fa-solid fa-user-graduate" aria-hidden="true"></i>Enrolled students</span>
        <strong>{{ $enrolledStudents }}</strong>
        <span class="kpi__note">{{ $enrolments }} {{ $enrolments === 1 ? 'enrolment' : 'enrolments' }} across all courses</span>
    </div>
    <div class="kpi">
        <span class="kpi__label"><i class="fa-solid fa-bolt" aria-hidden="true"></i>Active students</span>
        <strong>{{ $active30 }}</strong>
        <span class="kpi__note">Used the portal in the last 30 days; {{ $active7 }} in the last 7 days</span>
    </div>
    <div class="kpi">
        <span class="kpi__label"><i class="fa-solid fa-flag-checkered" aria-hidden="true"></i>Completion rate</span>
        <strong>{{ $percent($completionRate) }}</strong>
        <span class="kpi__note">{{ $completions }} of {{ $enrolments }} enrolments completed; {{ $certificates }} {{ $certificates === 1 ? 'certificate' : 'certificates' }} issued</span>
    </div>
    @if (auth()->user()->canAccess('marking'))
    <a class="kpi" href="{{ route('admin.marking.index', ['status' => 'submitted']) }}">
        <span class="kpi__label"><i class="fa-solid fa-marker" aria-hidden="true"></i>Assignments to mark</span>
        <strong>{{ $toMark }}</strong>
        <span class="kpi__note">Handed in and waiting for a mark</span>
    </a>
    @endif
</div>
<div class="panel">
    <h2>By course</h2>
    <p class="muted">A student counts as active when they opened the portal in the last 30 days. Pass rates count each student once per quiz or assignment, as passed if any of their tries passed.</p>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Course</th><th>Enrolled</th><th>Active</th><th>Started</th><th>Average progress</th><th>Completed</th><th>Quiz pass rate</th><th>Assignment pass rate</th><th><span class="vh">Actions</span></th></tr></thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row['course']->title }}</td>
                        <td>{{ $row['enrolled'] }}</td>
                        <td>{{ $row['active'] }}</td>
                        <td>{{ $row['started'] }}</td>
                        <td>@if ($row['averageProgress'] !== null)<span class="meter"><span style="width: {{ $row['averageProgress'] }}%"></span></span>{{ $row['averageProgress'] }}%@else No data yet @endif</td>
                        <td>{{ $row['completed'] }}{{ $row['completionRate'] !== null ? ' (' . $row['completionRate'] . '%)' : '' }}</td>
                        <td>{{ $percent($row['quizPassRate']) }}{{ $row['quizTaken'] ? ' of ' . $row['quizTaken'] . ' taken' : '' }}</td>
                        <td>{{ $percent($row['assignmentPassRate']) }}{{ $row['assignmentMarked'] ? ' of ' . $row['assignmentMarked'] . ' marked' : '' }}</td>
                        <td class="actions"><a href="{{ route('admin.progress.index', $row['course']) }}">Students</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
