<?php

namespace App\Http\Controllers;

use App\Mail\StudentNotice;
use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** The "news by email" form in the footer, and the unsubscribe link in the emails. */
class NewsletterController extends Controller
{
    public function subscribe(Request $request)
    {
        // Back to the page the form was sent from, at the form. Only ever to a page of this website.
        $previous = strtok(url()->previous(), '#');
        $back = redirect()->to((str_starts_with($previous, url('/')) ? $previous : url('/')) . '#newsletter');

        // "website" is a hidden field that people never fill in; bots usually do.
        if ($request->filled('website')) {
            return $back->with('subscribed', true);
        }

        $data = $request->validateWithBag('newsletter', ['email' => ['required', 'email', 'max:160']]);

        $subscriber = Subscriber::firstOrNew(['email' => Str::lower(trim($data['email']))]);
        $joining = ! $subscriber->exists || ! $subscriber->isActive();
        $subscriber->token = $subscriber->token ?: Str::random(48);
        $subscriber->unsubscribed_at = null;
        $subscriber->save();

        // The answer on the page is the same whether or not the address was already on the list.
        if ($joining) {
            try {
                Mail::to($subscriber->email)->send(new StudentNotice(
                    'You are on the AfroISO news list',
                    "Thank you for subscribing. We will email you about new course dates, articles and publications.\n\nIf you did not ask for this, or you change your mind, use the link below to leave the list.",
                    'Unsubscribe',
                    route('newsletter.unsubscribe', $subscriber),
                ));
            } catch (\Throwable $e) {
                Log::warning('Newsletter welcome email could not be sent: ' . $e->getMessage());
            }
        }

        return $back->with('subscribed', true);
    }

    /** The unsubscribe link opens a page with one button, so that email scanners that open links do not unsubscribe people. */
    public function confirm(Subscriber $subscriber)
    {
        return view('pages.unsubscribe', ['subscriber' => $subscriber]);
    }

    public function unsubscribe(Subscriber $subscriber)
    {
        if ($subscriber->isActive()) {
            $subscriber->update(['unsubscribed_at' => now()]);
        }

        return redirect()->route('newsletter.unsubscribe', $subscriber);
    }
}
