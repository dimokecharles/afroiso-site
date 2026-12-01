@extends('layouts.app')
@section('title', 'Student portal log in')
@section('robots', 'noindex, follow')

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">Student portal</div>
        <h1>Log in</h1>
        <p>For enrolled students of {{ config('afroiso.name') }}.</p>
    </div>
</section>
<section class="section">
    <div class="container narrow">
        <div class="portal-login">
            @if (session('status'))
                <div class="form-ok" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="form-error" role="alert">{{ $errors->first() }}</div>
            @endif
            <form method="post" action="{{ route('student.login.attempt') }}" class="form">
                @csrf
                <div class="field">
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                </div>
                <label class="agree"><input type="checkbox" name="remember" value="1"><span>Keep me logged in on this device</span></label>
                <button class="btn btn--accent btn--cut" type="submit">Log in<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
            </form>
            <p class="checkout-alt">Forgotten your password? <a href="{{ route('student.password.request') }}">Choose a new one</a>.</p>
            <p class="checkout-alt">Not a student yet? <a href="{{ route('register.create') }}">Register for a course</a>.</p>
        </div>
    </div>
</section>
@endsection
