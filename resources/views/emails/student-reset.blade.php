<!doctype html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #1B2333; line-height: 1.5">
    <h2 style="color: #0F1E45">Reset your student portal password</h2>
    <p>Dear {{ $student->name }}, we received a request to reset the password for your {{ config('afroiso.name') }} student portal account.</p>
    <p><a href="{{ $url }}">Choose a new password</a></p>
    <p>This link works once and expires in 60 minutes. If you did not ask for it, you can ignore this email and your password stays the same.</p>
    <p style="color: #4A5568; font-size: 13px">{{ config('afroiso.name') }}, {{ config('afroiso.address') }}. Questions: {{ config('afroiso.email') }}</p>
</body>
</html>
