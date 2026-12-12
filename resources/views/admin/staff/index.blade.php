@extends('layouts.admin')
@section('title', 'Staff logins')

@section('content')
<div class="head">
    <h1>Staff logins</h1>
    <a class="btn" href="{{ route('admin.staff.create') }}">Add a staff login</a>
</div>
@php $sharedAccount = $staff->first(fn ($person) => $person->is_active && strcasecmp($person->email, config('afroiso.admin_email')) === 0); @endphp
@if ($sharedAccount)
    <p class="flash">The shared login <strong>{{ $sharedAccount->email }}</strong> is still active. Add a login for each person who uses the panel, make at least one of them an Administrator, then switch the shared login off so that every change can be traced to a named person.</p>
@endif
<div class="panel">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Last login</th><th>Two-step</th><th>Login</th><th><span class="vh">Actions</span></th></tr></thead>
            <tbody>
                @foreach ($staff as $person)
                    <tr>
                        <td>{{ $person->name }}{{ $person->is(auth()->user()) ? ' (you)' : '' }}</td>
                        <td>{{ $person->email }}</td>
                        <td>{{ $person->roleLabel() }}</td>
                        <td>{{ $person->last_login_at ? $person->last_login_at->format('j M Y, H:i') : 'Never' }}</td>
                        <td>{{ $person->hasTwoFactor() ? 'On' : ($person->requiresTwoFactor() ? 'Not set up' : 'Off') }}</td>
                        <td><span @class(['tag', 'tag--ok' => $person->is_active, 'tag--off' => ! $person->is_active])>{{ $person->is_active ? 'Active' : 'Switched off' }}</span></td>
                        <td class="actions"><a href="{{ route('admin.staff.edit', $person) }}">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="panel">
    <h2>What each role can open</h2>
    <p class="muted">Administrator and Finance logins must use two-step login with an authenticator app.</p>
    <ul class="role-list">
        <li><strong>Administrator:</strong> everything, including staff logins, the activity log, the login history and the bank details under Website text.</li>
        <li><strong>Finance:</strong> dashboard, contacts and newsletter list, enrolments and learning analytics, coupons, team packages, payments and consulting projects.</li>
        <li><strong>Sales:</strong> dashboard, contacts and newsletter list, message box, enquiries and leads, student applications, enrolments and learning analytics, and consulting projects. No payments or invoices.</li>
        <li><strong>Content editor:</strong> courses, publications, blog, testimonials, certificates and website text, except the bank details.</li>
        <li><strong>Facilitator:</strong> marking, student messages and announcements, only for the courses they are linked to.</li>
    </ul>
</div>
@endsection
