<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Certificate {{ $certificate->number }} | {{ config('afroiso.name') }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Source+Serif+4:wght@600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/certificate.css') }}?v=2">
</head>
<body>
    <div class="bar">
        <a href="{{ route('student.dashboard') }}">Back to the portal</a>
        <button type="button" onclick="window.print()">Print or save as PDF</button>
    </div>
    <div class="sheet">
        <div class="cert">
            <div class="cert__rope"></div>
            <div class="cert__inner">
                <div class="cert__frame">
                    {{-- The fine-line rosette behind the text, as on the printed templates. --}}
                    <svg class="cert__rosette" viewBox="-330 -250 660 500" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
                        <g fill="none" stroke-width=".7">
                            @for ($i = 0; $i < 24; $i++)
                                <ellipse cx="0" cy="-118" rx="74" ry="128" stroke="#9BD5DE" stroke-opacity=".6" transform="rotate({{ $i * 15 }})" />
                            @endfor
                            @for ($i = 0; $i < 24; $i++)
                                <ellipse cx="0" cy="-92" rx="52" ry="100" stroke="#F6B79A" stroke-opacity=".55" transform="rotate({{ $i * 15 + 7.5 }})" />
                            @endfor
                        </g>
                    </svg>

                    <div class="cert__top">
                        <img class="cert__logo" src="{{ asset('images/logo.jpg') }}" alt="{{ config('afroiso.name') }}">
                        <p class="cert__ref">Certificate no. <strong>{{ $certificate->number }}</strong><br>Date of issue: {{ $certificate->issued_on->format('j F Y') }}</p>
                    </div>

                    <div class="cert__body">
                        <h1 class="cert__title">Certificate of Completion</h1>
                        <div class="cert__rule"></div>
                        <p class="cert__line">This is to certify that</p>
                        <p class="cert__name">{{ $certificate->holder_name }}</p>
                        @if ($idNumber)
                            <p class="cert__line cert__id">ID / passport no. {{ $idNumber }}</p>
                        @endif
                        <p class="cert__line">has completed all lessons and met all assessment requirements of</p>
                        <p class="cert__course">{{ $certificate->course_title }}</p>
                    </div>

                    <dl class="cert__band">
                        <div><dt>Delivery</dt><dd>{{ $delivery }}</dd></div>
                        <div><dt>Course period</dt><dd>{{ $period }}</dd></div>
                        <div><dt>Completed</dt><dd>{{ $certificate->issued_on->format('j F Y') }}</dd></div>
                        <div><dt>Result</dt><dd>{{ $result }}</dd></div>
                    </dl>

                    <div class="cert__foot">
                        <div class="cert__sign"><strong>{{ $facilitator }}</strong><span>Lead facilitator</span></div>
                        <div class="cert__sign"><strong>{{ $director }}</strong><span>Director, Afro ISO Institute</span></div>
                        <div class="cert__verify">
                            <p style="margin: 0"><strong>Scan to verify this certificate</strong>or visit<br>{{ preg_replace('~^https?://~', '', route('verify')) }}<br>{{ config('afroiso.email') }}</p>
                            {!! $qr !!}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
