<!doctype html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #1B2333; line-height: 1.5">
    <h2 style="color: #0F1E45">{{ $heading }}</h2>
    @if ($student)
        <p>Dear {{ $student->name }},</p>
    @endif
    <p>{!! nl2br(e($text)) !!}</p>
    <p><a href="{{ $linkUrl }}">{{ $linkLabel }}</a></p>
    <p style="color: #4A5568; font-size: 13px">{{ config('afroiso.name') }}, {{ config('afroiso.address') }}. Questions: {{ config('afroiso.email') }}@if ($optional)<br>You can switch off announcement and reminder emails under "My details" in the student portal.@endif</p>
</body>
</html>
