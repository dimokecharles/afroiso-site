<?php

namespace App\Mail;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The registration emails: "code" (the six-digit code that confirms the student's email address), "office" (a new application, to the office), and to the student "received",
 * "needs-info", "approved" (with the pay link), "rejected" and "welcome" (the account is switched on).
 */
class ApplicationMessage extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Application $application, public string $kind, public ?string $code = null)
    {
    }

    public function envelope(): Envelope
    {
        $course = $this->application->course?->title ?? 'your course';

        return new Envelope(subject: match ($this->kind) {
            'code' => 'Your confirmation code: ' . $this->code,
            'office' => 'New student application: ' . $this->application->student->name,
            'needs-info' => 'Your application needs more information',
            'approved' => 'Your application is approved: ' . $course,
            'rejected' => 'About your application for ' . $course,
            'welcome' => 'Welcome to ' . config('afroiso.name') . ': your student portal is ready',
            default => 'We received your application for ' . $course,
        });
    }

    public function content(): Content
    {
        return new Content(view: 'emails.application');
    }
}
