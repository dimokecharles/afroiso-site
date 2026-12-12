@extends('emails.layout')

@section('content')
    @include('emails._heading', ['text' => 'The bank details on the website were changed'])
    <p>The bank details that customers see when they pay by bank transfer were just changed in the admin panel. If you expected this, there is nothing to do.</p>
    @include('emails._facts', ['facts' => ['What happened' => $what, 'Changed by' => $changedBy . ' (' . $roleLabel . ')', 'When' => $when, 'From IP address' => $ipAddress]])
    <p><strong>If you did not expect this change, check it now</strong>, because customers could be sent to the wrong account. Open the activity log to see the old and the new details, and change them back if they are wrong.</p>
    @include('emails._button', ['url' => $logUrl, 'label' => 'Open the activity log'])
@endsection
