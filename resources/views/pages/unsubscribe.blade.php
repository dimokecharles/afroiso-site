@extends('layouts.app')
@section('title', 'News by email')
@section('robots', 'noindex, nofollow')

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">News by email</div>
        <h1>{{ $subscriber->isActive() ? 'Leave the news list?' : 'You have left the news list' }}</h1>
    </div>
</section>
<section class="section">
    <div class="container narrow">
        @if ($subscriber->isActive())
            <p>We will stop sending AfroISO news to <strong>{{ $subscriber->email }}</strong>.</p>
            <form method="post" action="{{ route('newsletter.unsubscribe.confirm', $subscriber) }}">
                @csrf
                <button class="btn btn--accent btn--cut" type="submit">Unsubscribe</button>
            </form>
        @else
            <div class="form-ok" role="status">We will not send any more news to <strong>{{ $subscriber->email }}</strong>.</div>
            <p>Changed your mind? You can join again with the form at the bottom of any page.</p>
        @endif
    </div>
</section>
@endsection
