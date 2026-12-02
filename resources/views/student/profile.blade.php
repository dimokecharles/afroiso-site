@extends('layouts.app')
@section('title', 'My details')
@section('robots', 'noindex, nofollow')

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">Student portal</div>
        <h1>My details</h1>
        <p>Keep your contact details up to date so we can reach you.</p>
    </div>
</section>
@include('student._nav')
<section class="section">
    <div class="container portal">
        <div class="portal__main contact__form">
            @if (session('status'))
                <div class="form-ok" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="form-error" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <h2>Contact details</h2>
            <form method="post" action="{{ route('student.profile.update') }}" class="form">
                @csrf @method('put')
                <div class="form__grid">
                    <div class="field">
                        <label for="phone">Phone number</label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone', $student->phone) }}" autocomplete="tel" required>
                    </div>
                    <div class="field">
                        <label for="whatsapp">WhatsApp number (optional)</label>
                        <input id="whatsapp" name="whatsapp" type="tel" value="{{ old('whatsapp', $student->whatsapp) }}">
                    </div>
                    <div class="field">
                        <label for="country">Country</label>
                        <input id="country" name="country" type="text" value="{{ old('country', $student->country) }}" required>
                    </div>
                    <div class="field">
                        <label for="employer">Employer (optional)</label>
                        <input id="employer" name="employer" type="text" value="{{ old('employer', $student->employer) }}">
                    </div>
                    <div class="field">
                        <label for="job_title">Job title (optional)</label>
                        <input id="job_title" name="job_title" type="text" value="{{ old('job_title', $student->job_title) }}">
                    </div>
                </div>
                <div class="field">
                    <label for="address">Postal address</label>
                    <textarea id="address" name="address" rows="3" required>{{ old('address', $student->address) }}</textarea>
                </div>
                <label class="agree">
                    <input type="checkbox" name="notify_email" value="1" @checked(old('notify_email', $student->notify_email))>
                    <span>Email me announcements and reminders. Emails about payments, marks and certificates are always sent.</span>
                </label>
                <button class="btn btn--primary btn--cut" type="submit">Save my details</button>
            </form>

            <h2 class="portal__gap">Change my password</h2>
            <form method="post" action="{{ route('student.password.update') }}" class="form">
                @csrf @method('put')
                <div class="field">
                    <label for="current_password">Current password</label>
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                </div>
                <div class="form__grid">
                    <div class="field">
                        <label for="password">New password (at least 8 characters)</label>
                        <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                    </div>
                    <div class="field">
                        <label for="password_confirmation">Type the new password again</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
                    </div>
                </div>
                <button class="btn btn--primary btn--cut" type="submit">Change password</button>
            </form>
        </div>
        <aside class="portal__side">
            <h2>On your certificate</h2>
            <dl>
                <div><dt>Name</dt><dd>{{ $student->name }}</dd></div>
                <div><dt>Email</dt><dd>{{ $student->email }}</dd></div>
                <div><dt>Date of birth</dt><dd>{{ $student->date_of_birth?->format('j F Y') }}</dd></div>
                <div><dt>Nationality</dt><dd>{{ $student->nationality }}</dd></div>
                @if ($student->id_number)
                    <div><dt>{{ $student->idTypeLabel() }} number</dt><dd>{{ $student->id_number }}</dd></div>
                @endif
                @if ($student->qualificationLabel())
                    <div><dt>Highest qualification</dt><dd>{{ $student->qualificationLabel() }}</dd></div>
                @endif
            </dl>
            <p>To change any of these, <a href="{{ route('contact', ['subject' => 'Change my student details']) }}">contact our office</a>.</p>
        </aside>
    </div>
</section>
@endsection
