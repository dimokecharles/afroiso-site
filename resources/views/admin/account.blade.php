@extends('layouts.admin')
@section('title', 'My profile and password')

@section('content')
<div class="head"><h1>My profile and password</h1></div>
<div class="panel">
    <h2>My profile</h2>
    <form method="post" action="{{ route('admin.account.profile') }}" class="form">
        @csrf @method('put')
        <div class="field">
            <label for="name">Your name</label>
            <input id="name" name="name" type="text" maxlength="120" value="{{ old('name', $person->name) }}" required autocomplete="name">
            <small>This is the name shown at the top of the panel and in the activity log.</small>
        </div>
        <dl class="detail">
            <div><dt>Email</dt><dd>{{ $person->email }}</dd></div>
            <div><dt>Role</dt><dd>{{ $person->roleLabel() }}</dd></div>
            <div><dt>Two-step login</dt><dd>{{ $person->hasTwoFactor() ? 'On' : 'Off' }} · <a href="{{ route('admin.two-factor.show') }}">{{ $person->hasTwoFactor() ? 'Manage' : 'Set up' }}</a></dd></div>
        </dl>
        <div class="form__actions"><button class="btn" type="submit">Save my name</button></div>
    </form>
</div>
<div class="panel">
    <h2>Change my password</h2>
    <form method="post" action="{{ route('admin.account.update') }}" class="form">
        @csrf @method('put')
        <div class="field">
            <label for="current_password">Current password</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
        </div>
        <div class="form__row">
            <div class="field">
                <label for="password">New password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required>
                <small>At least 10 characters.</small>
            </div>
            <div class="field">
                <label for="password_confirmation">New password again</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            </div>
        </div>
        <div class="form__actions"><button class="btn" type="submit">Change password</button></div>
    </form>
</div>
@endsection
