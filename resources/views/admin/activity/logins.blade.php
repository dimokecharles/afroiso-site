@extends('layouts.admin')
@section('title', 'Login history')

@section('content')
<div class="head">
    <h1>Login history</h1>
    <div class="head__actions"><a class="btn btn--plain" href="{{ route('admin.activity.index') }}">Activity log</a></div>
</div>
<p class="flash">Every sign-in to the admin panel, successful or not. Several wrong passwords for one address in a short time can mean someone is guessing.</p>
<div class="panel">
    <form method="get" action="{{ route('admin.logins.index') }}" class="form">
        <div class="form__row">
            <div class="field">
                <label for="email">Email address contains</label>
                <input id="email" name="email" type="text" value="{{ $filters['email'] ?? '' }}">
            </div>
            <div class="field">
                <label for="result">Result</label>
                <select id="result" name="result">
                    <option value="">All results</option>
                    @foreach (\App\Models\LoginEvent::RESULTS as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['result'] ?? null) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="form__actions"><button class="btn btn--plain" type="submit">Filter</button></div>
    </form>
</div>
<div class="panel">
    <div class="table-wrap">
        <table>
            <thead><tr><th>When</th><th>Email address</th><th>Result</th><th>IP address</th><th>Browser</th></tr></thead>
            <tbody>
                @forelse ($events as $event)
                    <tr>
                        <td>{{ $event->created_at?->format('j M Y, H:i:s') }}</td>
                        <td>{{ $event->email }}</td>
                        <td><span @class(['tag', 'tag--ok' => $event->result === 'success', 'tag--bad' => in_array($event->result, ['failed', 'code_failed'], true)])>{{ $event->resultLabel() }}</span></td>
                        <td>{{ $event->ip_address }}</td>
                        <td><small>{{ \Illuminate\Support\Str::limit((string) $event->user_agent, 70) }}</small></td>
                    </tr>
                @empty
                    <tr><td colspan="5">No sign-ins recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $events->links('admin._pagination') }}</div>
</div>
@endsection
