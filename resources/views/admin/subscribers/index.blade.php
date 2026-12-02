@extends('layouts.admin')
@section('title', 'Newsletter list')

@section('content')
<div class="head">
    <h1>Newsletter list</h1>
    <a class="btn" href="{{ route('admin.subscribers.export') }}">Download the list (CSV)</a>
</div>
<div class="panel table-wrap">
    <p class="muted">{{ $active }} on the list, {{ $left }} unsubscribed. People join with the form at the bottom of the website. The download holds only the people still on the list; send news only to them.</p>
    <table>
        <thead><tr><th>Email</th><th>Joined</th><th>Status</th><th><span class="vh">Actions</span></th></tr></thead>
        <tbody>
            @forelse ($subscribers as $subscriber)
                <tr>
                    <td>{{ $subscriber->email }}</td>
                    <td>{{ $subscriber->created_at->format('j M Y') }}</td>
                    <td><span @class(['tag', 'tag--ok' => $subscriber->isActive(), 'tag--off' => ! $subscriber->isActive()])>{{ $subscriber->isActive() ? 'On the list' : 'Unsubscribed ' . $subscriber->unsubscribed_at->format('j M Y') }}</span></td>
                    <td class="actions">
                        <form method="post" action="{{ route('admin.subscribers.destroy', $subscriber) }}" onsubmit="return confirm('Remove this address completely?')">
                            @csrf @method('delete')
                            <button class="link-danger" type="submit">Remove</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">Nobody has subscribed yet.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="pagination">{{ $subscribers->links('admin._pagination') }}</div>
</div>
@endsection
