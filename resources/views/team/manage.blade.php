@extends('layouts.app')
@section('title', 'Your team')
@section('robots', 'noindex, nofollow')

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">Team package {{ $purchase->order?->reference }}</div>
        <h1>{{ $purchase->order?->organisation ?: 'Your team' }}</h1>
        <p>{{ $purchase->seats }} seats on {{ $purchase->course->title }}; {{ $purchase->seatsLeft() }} still to give out</p>
    </div>
</section>
<section class="section">
    <div class="container portal">
        <div class="portal__main">
            @if (session('status'))
                <div class="form-ok" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="form-error" role="alert">{{ $errors->first() }}</div>
            @endif
            <h2>Your team</h2>
            @forelse ($purchase->members as $seat)
                <article class="portal-course">
                    <div>
                        <h3>{{ $seat->name }}</h3>
                        <p><i class="fa-regular fa-envelope" aria-hidden="true"></i>{{ $seat->email }}</p>
                    </div>
                    <span @class(['portal-tag', 'portal-tag--ok' => $seat->application?->status === 'enrolled', 'portal-tag--wait' => $seat->application?->status !== 'enrolled'])>{{ $seat->statusLabel() }}</span>
                    @unless ($seat->isUsed())
                        <div class="team-seat__actions">
                            <p class="portal-course__note">Their invitation link: <span class="team-seat__link">{{ $seat->registerUrl() }}</span></p>
                            <form method="post" action="{{ route('team.resend', ['purchase' => $purchase->token, 'seat' => $seat->id]) }}">
                                @csrf
                                <button class="btn btn--outline btn--cut" type="submit">Send the invitation again</button>
                            </form>
                            <form method="post" action="{{ route('team.remove', ['purchase' => $purchase->token, 'seat' => $seat->id]) }}" onsubmit="return confirm('Take this seat back so you can give it to someone else?')">
                                @csrf @method('delete')
                                <button class="lesson__undo" type="submit">Take the seat back</button>
                            </form>
                        </div>
                    @endunless
                </article>
            @empty
                <p>Nobody has a seat yet. Add your first team member.</p>
            @endforelse
        </div>
        <aside class="portal__side contact__form">
            <h2>Give out a seat</h2>
            @if ($purchase->seatsLeft() > 0)
                <form method="post" action="{{ route('team.invite', ['purchase' => $purchase->token]) }}" class="form">
                    @csrf
                    <div class="field">
                        <label for="name">Team member's full name</label>
                        <input id="name" name="name" type="text" maxlength="160" value="{{ old('name') }}" required>
                    </div>
                    <div class="field">
                        <label for="email">Their email address</label>
                        <input id="email" name="email" type="email" maxlength="160" value="{{ old('email') }}" required>
                    </div>
                    <button class="btn btn--accent btn--cut" type="submit">Send invitation<i class="fa-solid fa-paper-plane" aria-hidden="true"></i></button>
                </form>
                <p>They get an email with a link to register. Our office checks each registration before the place is confirmed.</p>
            @else
                <p>Every seat has been given out. To add more people, buy another package or contact our office.</p>
            @endif
            <p>Keep this page's address safe. Anyone who has it can manage your seats.</p>
        </aside>
    </div>
</section>
@endsection
