<?php

namespace App\Mail;

use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A short notice by email: an announcement or a reminder to a student, or a note to staff that a student wrote.
 * It has a heading, the text, and one link.
 */
class StudentNotice extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $heading, public string $text, public string $linkLabel, public string $linkUrl, public ?Student $student = null, public bool $optional = false)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->heading);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notice');
    }
}
