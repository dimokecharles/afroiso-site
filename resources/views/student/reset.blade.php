@extends('layouts.app')
@section('title', 'Choose a new password')
@section('robots', 'noindex, nofollow')

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">Student portal</div>
        <h1>Choose a new password</h1>
        <p>Enter your email address and the new password you want to use.</p>
    </div>
</section>
<section class="section">
    <div class="container narrow">
        <div class="portal-login">
            @if ($errors->any())
                <div class="form-error" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <form method="post" action="{{ route('student.password.store') }}" class="form">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="field">
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>
                </div>
                <div class="field">
                    <label for="password">New password (at least 8 characters)</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                </div>
                <div class="field">
                    <label for="password_confirmation">Type the new password again</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
                </div>
                <button class="btn btn--accent btn--cut" type="submit">Save my new password<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
            </form>
            <p class="checkout-alt">Link expired? <a href="{{ route('student.password.request') }}">Ask for a new one</a>.</p>
        </div>
    </div>
</section>
@endsection
