<?php

namespace App\Mail;

use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** The email with the link a student uses to choose a new portal password. The link works once, for 60 minutes. */
class StudentPasswordReset extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Student $student, public string $url)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Reset your student portal password');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.student-reset');
    }
}
