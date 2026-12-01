<?php

namespace App\Mail;

use App\Models\Submission;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Assignment emails: "handed-in" (to the facilitators), and "marked" or "resubmit" (to the student). */
class AssignmentMessage extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Submission $submission, public string $kind)
    {
    }

    public function envelope(): Envelope
    {
        $title = $this->submission->assignment->title;

        return new Envelope(subject: match ($this->kind) {
            'handed-in' => 'Assignment to mark: ' . $title,
            'resubmit' => 'Please resubmit your assignment: ' . $title,
            default => 'Your assignment has been marked: ' . $title,
        });
    }

    public function content(): Content
    {
        return new Content(view: 'emails.assignment');
    }
}
