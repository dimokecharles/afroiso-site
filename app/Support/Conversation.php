<?php

namespace App\Support;

use App\Mail\EnquiryReply;
use App\Models\Enquiry;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Shared steps for the message box, used for website enquiries and for student conversations. */
class Conversation
{
    /** Add a staff reply to a conversation and email it. Returns the message, with how the email went in "delivery". */
    public static function reply(Enquiry $enquiry, User $staff, string $body): Message
    {
        $message = $enquiry->messages()->create(['direction' => 'out', 'user_id' => $staff->id, 'body' => $body]);
        $message->update(['delivery' => self::deliver($enquiry, $message)]);

        $enquiry->update([
            'awaiting_reply' => false,
            'last_message_at' => now(),
            'is_read' => true,
            'status' => $enquiry->status === 'new' ? 'contacted' : $enquiry->status,
        ]);

        return $message;
    }

    public static function statusLine(Enquiry $enquiry, Message $message): string
    {
        return match ($message->delivery) {
            'sent' => 'Reply sent to ' . $enquiry->email . '.',
            'logged' => 'Reply saved, but not emailed: email sending is not switched on for this site yet.' . ($enquiry->student_id ? ' The student can read it in the portal.' : ''),
            default => 'Reply saved, but the email could not be sent.' . ($enquiry->student_id ? ' The student can still read it in the portal.' : ' Check the email settings, or contact the customer another way.'),
        };
    }

    private static function deliver(Enquiry $enquiry, Message $message): string
    {
        // With the "log" or "array" mailer nothing leaves the server, so say so instead of claiming it was sent.
        $switchedOff = in_array(config('mail.default'), ['log', 'array'], true);

        try {
            Mail::to($enquiry->email)->send(new EnquiryReply($enquiry, $message));

            return $switchedOff ? 'logged' : 'sent';
        } catch (\Throwable $e) {
            Log::warning('Reply email could not be sent: ' . $e->getMessage());

            return $switchedOff ? 'logged' : 'failed';
        }
    }
}
