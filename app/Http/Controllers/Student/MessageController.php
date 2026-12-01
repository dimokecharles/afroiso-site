<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Mail\StudentNotice;
use App\Models\Course;
use App\Models\Enquiry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Messages in the student portal. A student writes to the facilitator of one of their courses, or to the
 * office. The conversation lands in the staff message box, and replies appear here.
 */
class MessageController extends Controller
{
    public function index(Request $request)
    {
        $student = $request->user('student');

        return view('student.messages', [
            'conversations' => $student->conversations()->with('course')->withCount('messages')->get(),
            'courses' => Course::whereIn('id', $student->enrolledCourseIds())->orderBy('title')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $student = $request->user('student');
        $data = $request->validate([
            'course_id' => ['nullable', 'integer'],
            'subject' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:10000'],
        ]);
        // Only a course the student is enrolled on can be chosen; anything else goes to the office.
        $courseId = in_array((int) ($data['course_id'] ?? 0), $student->enrolledCourseIds(), true) ? (int) $data['course_id'] : null;

        $conversation = Enquiry::create([
            'student_id' => $student->id,
            'course_id' => $courseId,
            'contact_id' => $student->contact_id,
            'name' => $student->name,
            'email' => $student->email,
            'phone' => $student->phone,
            'interest' => 'Student message',
            'subject' => $data['subject'],
            'message' => $data['body'],
            // A student's message is not a sales lead, so it skips the "new lead" stage.
            'status' => 'contacted',
        ]);
        $this->tellStaff($conversation, $data['body']);

        return redirect()->route('student.messages.show', $conversation)->with('status', 'Your message was sent.');
    }

    public function show(Request $request, Enquiry $conversation)
    {
        abort_unless($conversation->student_id === $request->user('student')->id, 403);

        return view('student.conversation', ['conversation' => $conversation->load(['messages.user', 'course'])]);
    }

    public function reply(Request $request, Enquiry $conversation)
    {
        abort_unless($conversation->student_id === $request->user('student')->id, 403);
        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);

        $conversation->messages()->create(['direction' => 'in', 'body' => $data['body']]);
        $conversation->update(['awaiting_reply' => true, 'last_message_at' => now()]);
        $this->tellStaff($conversation, $data['body']);

        return back()->with('status', 'Your message was sent.');
    }

    /** Email the course's facilitators, or the office when the message is not about a course or the course has none. */
    private function tellStaff(Enquiry $conversation, string $body): void
    {
        $facilitators = $conversation->course ? $conversation->course->facilitators()->where('is_active', true)->pluck('email')->all() : [];

        try {
            Mail::to($facilitators ?: [config('afroiso.office_email')])->send(new StudentNotice(
                'Message from a student: ' . $conversation->subject,
                $conversation->name . ($conversation->course ? ' (' . $conversation->course->title . ')' : '') . " wrote:\n\n" . $body,
                'Open the conversation',
                $facilitators ? route('admin.student-messages.show', $conversation) : route('admin.enquiries.show', $conversation),
            ));
        } catch (\Throwable $e) {
            Log::warning('Student message email could not be sent: ' . $e->getMessage());
        }
    }
}
