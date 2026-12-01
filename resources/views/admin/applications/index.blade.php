@extends('layouts.admin')
@section('title', 'Student applications')

@section('content')
<div class="head"><h1>Student applications</h1></div>
<div class="stats">
    @foreach (\App\Models\Application::STATUSES as $key => $label)
        <a class="stat" href="{{ route('admin.applications.index', ['status' => $key]) }}"><strong>{{ (int) ($counts[$key] ?? 0) }}</strong><span>{{ $label }}</span></a>
    @endforeach
</div>
<div class="panel">
    @if ($status)
        <p class="muted">Showing: {{ \App\Models\Application::STATUSES[$status] }}. <a href="{{ route('admin.applications.index') }}">Show all</a></p>
    @endif
    <div class="table-wrap">
        <table>
            <thead><tr><th>Number</th><th>Received</th><th>Student</th><th>Course</th><th>Intake</th><th>Status</th><th><span class="vh">Actions</span></th></tr></thead>
            <tbody>
                @forelse ($applications as $application)
                    <tr>
                        <td>{{ $application->reference() }}</td>
                        <td>{{ $application->created_at->format('j M Y') }}</td>
                        <td>{{ $application->student->name }}</td>
                        <td>{{ $application->course?->title }}</td>
                        <td>{{ $application->intake?->starts_on->format('j M Y') ?? 'Not set' }}</td>
                        <td><span @class(['tag', 'tag--new' => $application->status === 'submitted', 'tag--ok' => $application->status === 'enrolled', 'tag--bad' => $application->status === 'rejected', 'tag--off' => $application->status === 'needs-info'])>{{ $application->statusLabel() }}</span></td>
                        <td class="actions"><a href="{{ route('admin.applications.show', $application) }}">{{ $application->isOpen() ? 'Review' : 'Open' }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7">No applications yet. Students apply at {{ route('register.create') }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $applications->links('admin._pagination') }}</div>
</div>
@endsection
