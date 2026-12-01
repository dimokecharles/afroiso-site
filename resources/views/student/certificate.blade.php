<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Certificate {{ $certificate->number }} | {{ config('afroiso.name') }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;600;700&family=Source+Serif+4:wght@600;700&display=swap">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #E6EAF1; color: #1B2333; font-family: "Public Sans", Arial, sans-serif; line-height: 1.5; }
        .bar { display: flex; flex-wrap: wrap; gap: 12px; justify-content: center; padding: 18px; }
        .bar a, .bar button { font: inherit; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; font-size: 14px; padding: 12px 20px; border: 2px solid #0F1E45; background: #fff; color: #0F1E45; text-decoration: none; cursor: pointer; }
        .bar button { background: #F47216; border-color: #F47216; color: #1B2333; }
        .sheet { width: min(1040px, calc(100% - 24px)); margin: 0 auto 32px; background: #fff; padding: 14px; box-shadow: 0 18px 40px rgba(15, 30, 69, .18); }
        .frame { border: 3px solid #0F1E45; outline: 1px solid #F47216; outline-offset: -9px; padding: clamp(28px, 6vw, 64px); text-align: center; display: flex; flex-direction: column; align-items: center; gap: 16px; }
        .frame img { width: 150px; height: auto; }
        .kicker { font-size: 14px; font-weight: 700; letter-spacing: .22em; text-transform: uppercase; color: #B84A00; }
        h1 { font-family: "Source Serif 4", Georgia, serif; font-size: clamp(30px, 5vw, 48px); line-height: 1.1; color: #0F1E45; margin: 0; }
        .name { font-family: "Source Serif 4", Georgia, serif; font-size: clamp(28px, 4.6vw, 44px); color: #0F1E45; border-bottom: 2px solid #F47216; padding: 0 24px 8px; margin: 6px 0; overflow-wrap: anywhere; }
        .course { font-size: clamp(20px, 3vw, 28px); font-weight: 700; color: #0F1E45; margin: 0; }
        p { margin: 0; font-size: 17px; }
        .foot { width: 100%; display: flex; flex-wrap: wrap; gap: 24px; justify-content: space-between; align-items: flex-end; margin-top: 26px; text-align: left; }
        .foot dl { margin: 0; display: grid; gap: 10px; }
        .foot dt { font-size: 12px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #4A5568; }
        .foot dd { margin: 0; font-weight: 700; color: #0F1E45; font-size: 17px; }
        .qr { text-align: center; font-size: 12px; color: #4A5568; max-width: 150px; }
        .qr svg { width: 124px; height: 124px; display: block; margin: 0 auto 6px; }
        .withdrawn { background: #FCF1F1; border-left: 6px solid #A32020; padding: 14px 18px; max-width: 1040px; margin: 0 auto 18px; }
        @media print {
            @page { size: A4 landscape; margin: 8mm; }
            body { background: #fff; }
            .bar, .withdrawn { display: none; }
            .sheet { width: 100%; margin: 0; padding: 0; box-shadow: none; }
            .frame { min-height: 180mm; justify-content: center; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="bar">
        <a href="{{ route('student.dashboard') }}">Back to the portal</a>
        <button type="button" onclick="window.print()">Print or save as PDF</button>
    </div>
    <div class="sheet">
        <div class="frame">
            <img src="{{ asset('images/logo.jpg') }}" alt="{{ config('afroiso.name') }}">
            <div class="kicker">Certificate of completion</div>
            <p>This is to certify that</p>
            <div class="name">{{ $certificate->holder_name }}</div>
            <p>has successfully completed the course</p>
            <p class="course">{{ $certificate->course_title }}</p>
            <div class="foot">
                <dl>
                    <div><dt>Date issued</dt><dd>{{ $certificate->issued_on->format('j F Y') }}</dd></div>
                    <div><dt>Certificate number</dt><dd>{{ $certificate->number }}</dd></div>
                    <div><dt>Issued by</dt><dd>{{ config('afroiso.name') }}</dd></div>
                </dl>
                <div class="qr">
                    {!! $qr !!}
                    Scan to verify, or visit {{ parse_url(route('verify'), PHP_URL_HOST) }}/verify
                </div>
            </div>
        </div>
    </div>
</body>
</html>
