@extends('layouts.admin')
@section('title', 'Activity log')

@section('content')
<div class="head">
    <h1>Activity log</h1>
    <div class="head__actions">
        <a class="btn btn--plain" href="{{ route('admin.logins.index') }}">Login history</a>
        <a class="btn" href="{{ route('admin.activity.export', array_filter($filters)) }}">Download as a spreadsheet (CSV)</a>
    </div>
</div>
<p class="flash">This is a permanent record of what staff created, changed or deleted. Nobody, including the Administrator, can edit or remove a line.</p>
<div class="panel">
    <form method="get" action="{{ route('admin.activity.index') }}" class="form">
        <div class="form__row">
            <div class="field">
                <label for="user">Staff member</label>
                <select id="user" name="user">
                    <option value="">Everyone</option>
                    @foreach ($staff as $person)
                        <option value="{{ $person->id }}" @selected((string) $filters['user'] === (string) $person->id)>{{ $person->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="section">Section</label>
                <select id="section" name="section">
                    <option value="">All sections</option>
                    @foreach ($sections as $section)
                        <option value="{{ $section }}" @selected($filters['section'] === $section)>{{ $section }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="action">What happened</label>
                <select id="action" name="action">
                    <option value="">Anything</option>
                    @foreach (['created' => 'Created', 'updated' => 'Changed', 'deleted' => 'Deleted'] as $key => $label)
                        <option value="{{ $key }}" @selected($filters['action'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="form__row">
            <div class="field">
                <label for="from">From</label>
                <input id="from" name="from" type="date" value="{{ $filters['from'] }}">
            </div>
            <div class="field">
                <label for="to">To</label>
                <input id="to" name="to" type="date" value="{{ $filters['to'] }}">
            </div>
        </div>
        <div class="form__actions"><button class="btn btn--plain" type="submit">Filter</button></div>
    </form>
</div>
<div class="panel">
    <div class="table-wrap">
        <table>
            <thead><tr><th>When</th><th>Staff member</th><th>Section</th><th>What happened</th><th>Details</th><th>IP address</th></tr></thead>
            <tbody>
                @forelse ($entries as $entry)
                    <tr>
                        <td>{{ $entry->created_at?->format('j M Y, H:i:s') }}</td>
                        <td>{{ $entry->user_name ?? 'Unknown' }}<br><small>{{ \App\Models\User::ROLES[$entry->user_role] ?? $entry->user_role }}</small></td>
                        <td>{{ $entry->section }}</td>
                        <td>{{ ['created' => 'Created', 'updated' => 'Changed', 'deleted' => 'Deleted'][$entry->action] ?? ucfirst(str_replace('_', ' ', $entry->action)) }}<br><small>{{ $entry->subject_label }}</small></td>
                        <td>
                            @if ($entry->old_values || $entry->new_values)
                                <details>
                                    <summary>Show values</summary>
                                    @foreach (array_unique(array_merge(array_keys((array) $entry->old_values), array_keys((array) $entry->new_values))) as $field)
                                        <div><strong>{{ str_replace('_', ' ', $field) }}</strong>:
                                            @if ($entry->old_values !== null && array_key_exists($field, $entry->old_values))<s>{{ \Illuminate\Support\Str::limit((string) $entry->old_values[$field], 300) }}</s>@endif
                                            @if ($entry->new_values !== null && array_key_exists($field, $entry->new_values)) &rarr; {{ \Illuminate\Support\Str::limit((string) $entry->new_values[$field], 300) }}@endif
                                        </div>
                                    @endforeach
                                </details>
                            @endif
                        </td>
                        <td>{{ $entry->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Nothing has been recorded for this search yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $entries->links('admin._pagination') }}</div>
</div>
@endsection
