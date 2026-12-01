@extends('layouts.admin')
@section('title', 'Marking')

@section('content')
<div class="head">
    <div>
        <h1>Marking</h1>
        <p class="sub">{{ $toMark }} {{ $toMark === 1 ? 'assignment is' : 'assignments are' }} waiting to be marked</p>
    </div>
</div>
@if ($noCourses)
    <div class="errors">Your login is not linked to any course yet, so there is nothing for you to mark. Ask an administrator to link you to your courses under Staff logins.</div>
@endif
<div class="panel">
    <form method="get" action="{{ route('admin.marking.index') }}" class="filters">
        <div class="field">
            <label for="status">Show</label>
            <select id="status" name="status">
                <option value="">Everything</option>
                @foreach (\App\Models\Submission::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn btn--plain" type="submit">Filter</button>
    </form>
</div>
<div class="panel">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Handed in</th><th>Student</th><th>Course</th><th>Assignment</th><th>Status</th><th>Mark</th><th><span class="vh">Actions</span></th></tr></thead>
            <tbody>
                @forelse ($submissions as $submission)
                    <tr>
                        <td>{{ $submission->created_at->format('j M Y, H:i') }}</td>
                        <td>{{ $submission->student?->name }}</td>
                        <td>{{ $submission->assignment->course?->title }}</td>
                        <td>{{ $submission->assignment->title }}</td>
                        <td><span @class(['tag', 'tag--new' => $submission->status === 'submitted', 'tag--ok' => $submission->status === 'marked', 'tag--off' => $submission->status === 'resubmit'])>{{ $submission->statusLabel() }}</span></td>
                        <td>{{ $submission->mark !== null ? $submission->mark . ' / ' . $submission->assignment->max_mark : '' }}</td>
                        <td class="actions"><a href="{{ route('admin.marking.show', $submission) }}">{{ $submission->status === 'submitted' ? 'Mark' : 'Open' }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7">Nothing has been handed in yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $submissions->links('admin._pagination') }}</div>
</div>
@endsection
