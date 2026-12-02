@extends('layouts.app')
@section('title', 'Student registration')
@section('description', 'Register as a student with AfroISO Institute & Consultants: complete the form, upload your documents and choose your course and intake.')

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">Student registration</div>
        <h1>Register as a student</h1>
        <p>Complete the form and upload your documents. Our office reviews every application, then sends you an invoice to pay online.</p>
    </div>
</section>
<section class="section">
    <div class="container contact">
        <div class="contact__form">
            @if ($errors->any())
                <div class="form-error" role="alert">
                    <p><strong>Please check the form.</strong> For your security the files and password have to be chosen again.</p>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if (empty($choices))
                <p>Registration is not open for any course at the moment. <a href="{{ route('contact', ['interest' => 'A training course']) }}">Contact our office</a> and we will tell you when the next intake opens.</p>
            @else
            <form method="post" action="{{ route('register.store') }}" class="form reg" enctype="multipart/form-data">
                @csrf
                @if (! empty($seat))
                    <input type="hidden" name="seat" value="{{ $seat->token }}">
                    <div class="form-ok" role="status"><strong>{{ $seat->purchase->order?->organisation ?: 'Your organisation' }} has paid for your place.</strong> Complete this form and upload your documents. There is nothing for you to pay.</div>
                @endif
                <div class="hp" aria-hidden="true">
                    <label for="website">Leave this field empty</label>
                    <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                </div>

                <h2 class="reg__title"><span>1</span>Course and intake</h2>
                <div class="field">
                    <label for="choice">Course and start date</label>
                    <select id="choice" name="choice" required>
                        <option value="">Choose a course</option>
                        @foreach ($choices as $key => $choice)
                            <option value="{{ $key }}" @selected(old('choice', $selected) === (string) $key)>{{ $choice['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <h2 class="reg__title"><span>2</span>About you</h2>
                <div class="field">
                    <label for="name">Full name, as it should appear on your certificate</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required>
                </div>
                <div class="form__grid">
                    <div class="field">
                        <label for="date_of_birth">Date of birth</label>
                        <input id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth') }}" autocomplete="bday" required>
                    </div>
                    <div class="field">
                        <label for="nationality">Nationality</label>
                        <input id="nationality" name="nationality" type="text" value="{{ old('nationality') }}" required>
                    </div>
                </div>

                <div class="form__grid">
                    <div class="field">
                        <label for="id_type">Identity document</label>
                        <select id="id_type" name="id_type" required>
                            <option value="">Choose</option>
                            @foreach (\App\Models\Student::ID_TYPES as $key => $label)
                                <option value="{{ $key }}" @selected(old('id_type') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="id_number">ID or passport number</label>
                        <input id="id_number" name="id_number" type="text" maxlength="60" value="{{ old('id_number') }}" autocomplete="off" required>
                    </div>
                </div>
                <p class="reg__hint">The number is printed on your certificate so it can be matched to you. It must match the document you upload below.</p>
                <div class="field">
                    <label for="qualification_level">Highest qualification</label>
                    <select id="qualification_level" name="qualification_level" required>
                        <option value="">Choose</option>
                        @foreach (\App\Models\Student::QUALIFICATIONS as $key => $label)
                            <option value="{{ $key }}" @selected(old('qualification_level') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form__grid">
                    <div class="field">
                        <label for="qualification_institution">Where you studied (optional)</label>
                        <input id="qualification_institution" name="qualification_institution" type="text" maxlength="160" value="{{ old('qualification_institution') }}">
                    </div>
                    <div class="field">
                        <label for="qualification_year">Year completed (optional)</label>
                        <input id="qualification_year" name="qualification_year" type="number" min="1950" max="{{ date('Y') + 1 }}" value="{{ old('qualification_year') }}">
                    </div>
                </div>

                <h2 class="reg__title"><span>3</span>Contact details</h2>
                <div class="form__grid">
                    <div class="field">
                        <label for="email">Email address</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
                    </div>
                    <div class="field">
                        <label for="phone">Phone number</label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" required>
                    </div>
                    <div class="field">
                        <label for="whatsapp">WhatsApp number (optional)</label>
                        <input id="whatsapp" name="whatsapp" type="tel" value="{{ old('whatsapp') }}">
                    </div>
                    <div class="field">
                        <label for="country">Country</label>
                        <input id="country" name="country" type="text" value="{{ old('country') }}" autocomplete="country-name" required>
                    </div>
                </div>
                <div class="field">
                    <label for="address">Postal address</label>
                    <textarea id="address" name="address" rows="3" autocomplete="street-address" required>{{ old('address') }}</textarea>
                </div>

                <h2 class="reg__title"><span>4</span>Employer</h2>
                @if (empty($seat))
                    <label class="agree">
                        <input type="checkbox" name="is_sponsored" value="1" @checked(old('is_sponsored'))>
                        <span>A company is paying for my course.</span>
                    </label>
                @endif
                <div class="form__grid">
                    <div class="field">
                        <label for="employer">Employer (required if a company is paying)</label>
                        <input id="employer" name="employer" type="text" value="{{ old('employer') }}" autocomplete="organization">
                    </div>
                    <div class="field">
                        <label for="job_title">Job title (optional)</label>
                        <input id="job_title" name="job_title" type="text" value="{{ old('job_title') }}" autocomplete="organization-title">
                    </div>
                </div>

                <h2 class="reg__title"><span>5</span>Documents</h2>
                <p class="reg__hint">Upload each document as a PDF or a clear photo (JPG or PNG), up to 4 MB each.</p>
                @foreach (\App\Models\Application::DOCUMENTS as $kind => $label)
                    @continue(! empty($seat) && in_array($kind, ['company_letter', 'proof_of_payment']))
                    <div class="field field--file">
                        <label for="doc_{{ $kind }}">{{ $label }}
                            @if (in_array($kind, ['id', 'qualification']))
                                <em>Required</em>
                            @elseif ($kind === 'company_letter')
                                <em>Required if a company is paying</em>
                            @elseif ($kind === 'prerequisite')
                                <em>Only for courses that need one</em>
                            @else
                                <em>Only if you have already paid by bank transfer</em>
                            @endif
                        </label>
                        <input id="doc_{{ $kind }}" name="doc_{{ $kind }}" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" @required(in_array($kind, ['id', 'qualification']))>
                    </div>
                @endforeach

                <h2 class="reg__title"><span>6</span>Your student portal password</h2>
                <p class="reg__hint">You will log in to the student portal with your email address and this password once your enrolment is paid.</p>
                <div class="form__grid">
                    <div class="field">
                        <label for="password">Password (at least 8 characters)</label>
                        <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                    </div>
                    <div class="field">
                        <label for="password_confirmation">Type the password again</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
                    </div>
                </div>

                <label class="agree">
                    <input type="checkbox" name="accept" value="1" @checked(old('accept')) required>
                    <span>I accept the <a href="{{ route('policy', 'terms') }}" target="_blank" rel="noopener">terms and conditions</a>, the <a href="{{ route('policy', 'refund-policy') }}" target="_blank" rel="noopener">refund policy</a> and the <a href="{{ route('policy', 'privacy-policy') }}" target="_blank" rel="noopener">privacy policy</a>.</span>
                </label>
                <button class="btn btn--accent btn--cut" type="submit">Send my application<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
            </form>
            @endif
        </div>

        <aside class="facts">
            <h2 class="facts__title">How registration works</h2>
            <ol class="reg-steps">
                <li>You complete this form and upload your documents.</li>
                <li>Our office reviews your application and emails you if anything is missing.</li>
                <li>Once approved, you receive an invoice and pay online.</li>
                <li>When your payment is received, your student portal account opens.</li>
            </ol>
            <a class="text-link" href="{{ route('student.login') }}">Already a student? Log in</a>
        </aside>
    </div>
</section>
@endsection
