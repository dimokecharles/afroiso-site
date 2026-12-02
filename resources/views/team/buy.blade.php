@extends('layouts.app')
@section('title', $package->title)
@section('robots', 'noindex, follow')

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">Team package</div>
        <h1>{{ $package->title }}</h1>
        <p>{{ $package->seats }} seats on {{ $package->course->title }} for {{ $package->priceLabel() }}</p>
    </div>
</section>
<section class="section">
    <div class="container contact">
        <div class="contact__form">
            @if ($errors->any())
                <div class="form-error" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <form method="post" action="{{ route('team.store', $package) }}" class="form">
                @csrf
                <div class="hp" aria-hidden="true">
                    <label for="website">Leave this field empty</label>
                    <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                </div>
                <div class="field">
                    <label for="organisation">Company or organisation</label>
                    <input id="organisation" name="organisation" type="text" value="{{ old('organisation') }}" autocomplete="organization" required>
                </div>
                <div class="form__grid">
                    <div class="field">
                        <label for="customer_name">Your name</label>
                        <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name') }}" autocomplete="name" required>
                    </div>
                    <div class="field">
                        <label for="customer_email">Your email address</label>
                        <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email') }}" autocomplete="email" required>
                    </div>
                    <div class="field">
                        <label for="customer_phone">Phone number (optional)</label>
                        <input id="customer_phone" name="customer_phone" type="tel" value="{{ old('customer_phone') }}" autocomplete="tel">
                    </div>
                </div>
                <label class="agree">
                    <input type="checkbox" name="accept" value="1" @checked(old('accept')) required>
                    <span>I accept the <a href="{{ route('policy', 'terms') }}" target="_blank" rel="noopener">terms and conditions</a> and the <a href="{{ route('policy', 'refund-policy') }}" target="_blank" rel="noopener">refund policy</a>.</span>
                </label>
                <button class="btn btn--accent btn--cut" type="submit">Continue to payment<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
            </form>
        </div>
        <aside class="facts">
            <h2 class="facts__title">What you are buying</h2>
            <dl>
                <div><dt>Course</dt><dd>{{ $package->course->title }}</dd></div>
                <div><dt>Seats</dt><dd>{{ $package->seats }}</dd></div>
                <div><dt>Price</dt><dd>{{ $package->priceLabel() }} ({{ $package->perSeatLabel() }} a seat)</dd></div>
            </dl>
            <ol class="reg-steps">
                <li>You pay for the package once.</li>
                <li>We email you a private team page.</li>
                <li>You give each seat to a member of your team, who registers with nothing more to pay.</li>
            </ol>
        </aside>
    </div>
</section>
@endsection
