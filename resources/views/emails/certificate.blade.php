<!doctype html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #1B2333; line-height: 1.5">
    <h2 style="color: #0F1E45">Congratulations, {{ $certificate->holder_name }}</h2>
    <p>You have completed {{ $certificate->course_title }}. Your certificate is ready in the student portal.</p>
    <p><strong>Certificate number:</strong> {{ $certificate->number }}</p>
    <p><a href="{{ route('student.certificate', $certificate) }}">View and print your certificate</a></p>
    <p>Anyone can confirm that the certificate is genuine at <a href="{{ route('verify', ['number' => $certificate->number]) }}">{{ route('verify') }}</a>, or by scanning the QR code printed on it.</p>
    <p style="color: #4A5568; font-size: 13px">{{ config('afroiso.name') }}, {{ config('afroiso.address') }}. Questions: {{ config('afroiso.email') }}</p>
</body>
</html>
