@extends('layouts.admin')
@section('title', 'Two-step login')

@section('content')
<div class="head"><h1>Two-step login</h1></div>

@if ($enabled)
    @if (! empty($codes))
        <div class="panel">
            <h2>Your recovery codes</h2>
            <p>Keep these somewhere safe, such as a password manager or a locked drawer. Each code works once, if you lose your phone. This is the only time they are shown.</p>
            <ul class="codes">
                @foreach ($codes as $code)
                    <li>{{ $code }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <div class="panel">
        <h2>Two-step login is on</h2>
        <p>When you log in you type a six-digit code from your authenticator app after your password. You have {{ $remaining }} unused recovery {{ $remaining === 1 ? 'code' : 'codes' }}.</p>
        <form method="post" action="{{ route('admin.two-factor.regenerate') }}" class="form">
            @csrf
            <div class="field">
                <label for="regen_password">Your password</label>
                <input id="regen_password" name="password" type="password" autocomplete="current-password" required>
                <small>Enter it to create a new set of recovery codes. The old codes stop working.</small>
            </div>
            <div class="form__actions"><button class="btn" type="submit">Create new recovery codes</button></div>
        </form>
    </div>
    <div class="panel">
        <h2>Turn off two-step login</h2>
        @if ($mayTurnOff)
            <form method="post" action="{{ route('admin.two-factor.disable') }}" class="form">
                @csrf @method('delete')
                <div class="field">
                    <label for="off_password">Your password</label>
                    <input id="off_password" name="password" type="password" autocomplete="current-password" required>
                </div>
                <div class="form__actions"><button class="btn btn--plain" type="submit">Turn off</button></div>
            </form>
        @else
            <p>Your role must use two-step login, so it cannot be turned off. If you change phone, ask an administrator to reset it and set it up again.</p>
        @endif
    </div>
@else
    <div class="panel">
        <h2>Set up an authenticator app</h2>
        @if ($required)
            <p><strong>Your role must use two-step login.</strong> Set it up now to continue.</p>
        @endif
        <ol>
            <li>Install an authenticator app on your phone, such as Google Authenticator, Microsoft Authenticator or Authy.</li>
            <li>In the app, add an account and scan this picture.</li>
            <li>Type the six-digit code the app shows, then press Turn on.</li>
        </ol>
        <div class="qr" role="img" aria-label="QR code for your authenticator app">{!! $qr !!}</div>
        <p>If you cannot scan it, type this key into the app instead: <code>{{ trim(chunk_split($secret, 4, ' ')) }}</code></p>
        <form method="post" action="{{ route('admin.two-factor.confirm') }}" class="form">
            @csrf
            <div class="field">
                <label for="code">Six-digit code</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="10" required autofocus>
            </div>
            <div class="form__actions"><button class="btn" type="submit">Turn on</button></div>
        </form>
    </div>
@endif
@endsection
