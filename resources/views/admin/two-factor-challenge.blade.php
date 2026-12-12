<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Two-step login | AfroISO admin</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<main class="login">
    <img src="{{ asset('images/logo.jpg') }}" alt="AfroISO Institute &amp; Consultants">
    <div class="panel">
        <h1>Two-step login</h1>
        <p>Open your authenticator app and type the six-digit code for AfroISO admin.</p>
        @if ($errors->any())
            <div class="errors" role="alert" style="margin-top: 16px">{{ $errors->first() }}</div>
        @endif
        <form method="post" action="{{ route('two-factor.verify') }}" class="form" style="margin-top: 20px">
            @csrf
            <div class="field">
                <label for="code">Six-digit code</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="10" autofocus>
            </div>
            <button class="btn" type="submit">Continue</button>
        </form>
        <details style="margin-top: 20px">
            <summary>Lost your phone? Use a recovery code</summary>
            <form method="post" action="{{ route('two-factor.verify') }}" class="form" style="margin-top: 12px">
                @csrf
                <div class="field">
                    <label for="recovery_code">Recovery code</label>
                    <input id="recovery_code" name="recovery_code" type="text" maxlength="20" autocomplete="off">
                </div>
                <button class="btn" type="submit">Use recovery code</button>
            </form>
        </details>
        <p style="margin-top: 20px"><a href="{{ route('login') }}">Back to log in</a></p>
    </div>
</main>
</body>
</html>
