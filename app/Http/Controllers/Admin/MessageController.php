<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Support\Conversation;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    /** The message box: every conversation, the ones waiting for a reply first. */
    public function index(Request $request)
    {
        $show = in_array($request->query('show'), ['waiting', 'all'], true) ? $request->query('show') : 'waiting';

        $conversations = Enquiry::with('owner')
            ->withCount('messages')
            ->when($show === 'waiting', fn ($query) => $query->where('awaiting_reply', true))
            ->orderByDesc('awaiting_reply')
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.messages.index', [
            'conversations' => $conversations,
            'show' => $show,
            'waitingCount' => Enquiry::where('awaiting_reply', true)->count(),
            'allCount' => Enquiry::count(),
        ]);
    }

    /** Send a reply by email and keep it in the conversation. */
    public function reply(Request $request, Enquiry $enquiry)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);

        $message = Conversation::reply($enquiry, $request->user(), $data['body']);

        return back()->with('status', Conversation::statusLine($enquiry, $message));
    }

    /** Record a reply the customer sent back by email, phone or WhatsApp, so the conversation stays complete. */
    public function received(Request $request, Enquiry $enquiry)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);

        $enquiry->messages()->create(['direction' => 'in', 'user_id' => $request->user()->id, 'body' => $data['body']]);
        $enquiry->update(['awaiting_reply' => true, 'last_message_at' => now()]);

        return back()->with('status', 'Customer reply recorded.');
    }

    /** Mark a conversation as needing no reply, without sending anything. */
    public function done(Enquiry $enquiry)
    {
        $enquiry->update(['awaiting_reply' => false]);

        return back()->with('status', 'Marked as no reply needed.');
    }
}
