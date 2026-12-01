@extends('layouts.app')
@section('title', 'Forgotten password')
@section('robots', 'noindex, follow')

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">Student portal</div>
        <h1>Forgotten your password?</h1>
        <p>Enter the email address you registered with and we will send you a link to choose a new password.</p>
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
            <form method="post" action="{{ route('student.password.email') }}" class="form">
                @csrf
                <div class="field">
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>
                </div>
                <button class="btn btn--accent btn--cut" type="submit">Email me a link<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
            </form>
            <p class="checkout-alt"><a href="{{ route('student.login') }}">Back to log in</a></p>
            <p class="checkout-alt">No email after a few minutes? Check your spam folder, or <a href="{{ route('contact', ['subject' => 'Student portal password']) }}">contact our office</a>.</p>
        </div>
    </div>
</section>
@endsection
