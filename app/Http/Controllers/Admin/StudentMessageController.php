<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Support\Conversation;
use Illuminate\Http\Request;

/**
 * Student messages for facilitators: the conversations students started about the facilitator's courses.
 * Administrators see every student conversation here, and also in the main message box.
 */
class StudentMessageController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.student-messages.index', [
            'conversations' => $this->visible($request)->with(['student', 'course'])->withCount('messages')
                ->orderByDesc('awaiting_reply')->orderByDesc('last_message_at')->paginate(30),
            'waiting' => $this->visible($request)->where('awaiting_reply', true)->count(),
        ]);
    }

    public function show(Request $request, Enquiry $conversation)
    {
        $this->authorise($request, $conversation);

        return view('admin.student-messages.show', ['conversation' => $conversation->load(['messages.user', 'course', 'student'])]);
    }

    public function reply(Request $request, Enquiry $conversation)
    {
        $this->authorise($request, $conversation);
        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);

        $message = Conversation::reply($conversation, $request->user(), $data['body']);

        return back()->with('status', Conversation::statusLine($conversation, $message));
    }

    private function visible(Request $request)
    {
        $user = $request->user();

        return Enquiry::query()->whereNotNull('student_id')->when(! $user->seesAllCourses(), fn ($query) => $query->whereIn('course_id', $user->facilitatedCourseIds()));
    }

    private function authorise(Request $request, Enquiry $conversation): void
    {
        $user = $request->user();
        abort_unless($conversation->student_id !== null, 404);
        abort_unless($user->seesAllCourses() || ($conversation->course_id && in_array($conversation->course_id, $user->facilitatedCourseIds(), true)), 403, 'This conversation is about a course you do not facilitate.');
    }
}
