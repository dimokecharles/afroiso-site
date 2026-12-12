<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the directors that the bank details shown to customers were changed, and by whom.
 * The details themselves are not in the email. They are in the activity log, behind the sign-in.
 */
class BankDetailsChanged extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $changedBy, public string $roleLabel, public string $ipAddress, public string $when, public string $what, public string $logUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Bank details on the AfroISO website were changed');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.bank-details-changed');
    }
}
