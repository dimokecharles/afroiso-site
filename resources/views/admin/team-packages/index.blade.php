@extends('layouts.admin')
@section('title', 'Team packages')

@section('content')
<div class="head">
    <h1>Team packages</h1>
    <a class="btn" href="{{ route('admin.team-packages.create') }}">New team package</a>
</div>
<div class="panel">
    <h2>On offer</h2>
    <p class="muted">A company buys a package once and gives each seat to a member of staff. Active packages are offered on the course's page.</p>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Package</th><th>Course</th><th>Seats</th><th>Price</th><th>Per seat</th><th>Sold</th><th>Status</th><th><span class="vh">Actions</span></th></tr></thead>
            <tbody>
                @forelse ($packages as $package)
                    <tr>
                        <td>{{ $package->title }}</td>
                        <td>{{ $package->course?->title }}</td>
                        <td>{{ $package->seats }}</td>
                        <td>{{ $package->priceLabel() }}</td>
                        <td>{{ $package->perSeatLabel() }}</td>
                        <td>{{ $package->purchases_count }}</td>
                        <td><span @class(['tag', 'tag--ok' => $package->is_active, 'tag--off' => ! $package->is_active])>{{ $package->is_active ? 'On offer' : 'Hidden' }}</span></td>
                        <td class="actions">
                            <a href="{{ route('admin.team-packages.edit', $package) }}">Edit</a>
                            <form method="post" action="{{ route('admin.team-packages.destroy', $package) }}" onsubmit="return confirm('Delete this package? Packages already bought are not affected.')">
                                @csrf @method('delete')
                                <button class="link-danger" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8">No team packages yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="panel">
    <h2>Bought</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Company</th><th>Buyer</th><th>Course</th><th>Seats</th><th>Given out</th><th>Enrolled</th><th><span class="vh">Actions</span></th></tr></thead>
            <tbody>
                @forelse ($purchases as $purchase)
                    <tr>
                        <td>{{ $purchase->created_at->format('j M Y') }}</td>
                        <td>{{ $purchase->order?->organisation }}</td>
                        <td>{{ $purchase->order?->customer_name }} ({{ $purchase->order?->customer_email }})</td>
                        <td>{{ $purchase->course?->title }}</td>
                        <td>{{ $purchase->seats }}</td>
                        <td>{{ $purchase->members->count() }}</td>
                        <td>{{ $purchase->members->filter(fn ($seat) => $seat->application?->status === 'enrolled')->count() }}</td>
                        <td class="actions">
                            @if ($purchase->order)
                                <a href="{{ route('admin.orders.show', $purchase->order) }}">Payment</a>
                            @endif
                            <a href="{{ $purchase->manageUrl() }}" target="_blank" rel="noopener">Team page</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8">No team package has been bought yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
