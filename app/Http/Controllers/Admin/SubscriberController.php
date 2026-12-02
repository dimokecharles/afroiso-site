<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;

/** People who asked for news by email. */
class SubscriberController extends Controller
{
    public function index()
    {
        return view('admin.subscribers.index', [
            'subscribers' => Subscriber::orderByDesc('id')->paginate(50),
            'active' => Subscriber::whereNull('unsubscribed_at')->count(),
            'left' => Subscriber::whereNotNull('unsubscribed_at')->count(),
        ]);
    }

    /** The people still on the list, as a spreadsheet file for a mailing tool. */
    public function export()
    {
        $rows = Subscriber::whereNull('unsubscribed_at')->orderBy('id')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Email', 'Subscribed on'], ',', '"', '');
            foreach ($rows as $subscriber) {
                // A leading quote stops a spreadsheet from running a cell that starts like a formula.
                $email = preg_match('/^[=+\-@\t\r]/', $subscriber->email) ? "'" . $subscriber->email : $subscriber->email;
                fputcsv($out, [$email, $subscriber->created_at->format('Y-m-d')], ',', '"', '');
            }
            fclose($out);
        }, 'afroiso-newsletter-' . now()->toDateString() . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroy(Subscriber $subscriber)
    {
        $subscriber->delete();

        return redirect()->route('admin.subscribers.index')->with('status', 'Address removed from the list.');
    }
}
