<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AssignmentMessage;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * Marking: facilitators see the work handed in for their courses, mark it and give feedback.
 * Administrators see every course.
 */
class MarkingController extends Controller
{
    public function index(Request $request)
    {
        $status = array_key_exists((string) $request->query('status'), Submission::STATUSES) ? $request->query('status') : null;
        $visible = fn () => Submission::query()->when(! $request->user()->seesAllCourses(), fn ($query) => $query->whereHas('assignment', fn ($inner) => $inner->whereIn('course_id', $request->user()->facilitatedCourseIds())));

        return view('admin.marking.index', [
            'submissions' => $visible()->with(['assignment.course', 'student'])
                ->when($status, fn ($query) => $query->where('status', $status))
                ->orderByRaw("case when status = 'submitted' then 0 else 1 end")
                ->latest()
                ->paginate(30)
                ->withQueryString(),
            'status' => $status,
            'toMark' => $visible()->where('status', 'submitted')->count(),
            'noCourses' => ! $request->user()->seesAllCourses() && $request->user()->facilitatedCourseIds() === [],
        ]);
    }

    public function show(Request $request, Submission $submission)
    {
        $this->authorise($request, $submission);

        return view('admin.marking.show', [
            'submission' => $submission->load(['assignment.course', 'student', 'marker']),
            'earlier' => Submission::where('assignment_id', $submission->assignment_id)->where('student_id', $submission->student_id)->where('id', '!=', $submission->id)->latest('id')->get(),
        ]);
    }

    public function update(Request $request, Submission $submission)
    {
        $this->authorise($request, $submission);
        abort_unless($submission->status === 'submitted', 422, 'This submission has already been marked.');
        $max = $submission->assignment->max_mark;

        $data = $request->validate([
            'action' => ['required', 'in:mark,resubmit'],
            'mark' => ['nullable', 'required_if:action,mark', 'integer', 'min:0', 'max:' . $max],
            'feedback' => ['nullable', 'required_if:action,resubmit', 'string', 'max:10000'],
        ], [
            'mark.required_if' => 'Enter the mark.',
            'mark.max' => 'The mark cannot be more than ' . $max . '.',
            'feedback.required_if' => 'Tell the student what to change before they hand it in again.',
        ]);

        $submission->update([
            'status' => $data['action'] === 'mark' ? 'marked' : 'resubmit',
            'mark' => $data['action'] === 'mark' ? (int) $data['mark'] : null,
            'feedback' => $data['feedback'] ?? null,
            'marked_by' => $request->user()->id,
            'marked_at' => now(),
        ]);

        // A passed assignment can be the last thing a student needed for the certificate.
        if ($submission->passed()) {
            \App\Support\Completion::check($submission->student, $submission->assignment->course);
        }

        try {
            Mail::to($submission->student->email)->send(new AssignmentMessage($submission, $data['action'] === 'mark' ? 'marked' : 'resubmit'));
            $note = 'The student was told by email.';
        } catch (\Throwable $e) {
            Log::warning('Assignment email could not be sent: ' . $e->getMessage());
            $note = 'The email to the student could not be sent; they will still see it in the portal.';
        }

        return redirect()->route('admin.marking.index')->with('status', ($data['action'] === 'mark' ? 'Marked. ' : 'Sent back to the student. ') . $note);
    }

    public function file(Request $request, Submission $submission)
    {
        $this->authorise($request, $submission);
        abort_unless(Storage::disk('local')->exists($submission->path), 404);

        return Storage::disk('local')->download($submission->path, $submission->original_name);
    }

    /** A facilitator only reaches submissions for the courses they are linked to. */
    private function authorise(Request $request, Submission $submission): void
    {
        $user = $request->user();
        abort_unless($user->seesAllCourses() || in_array($submission->assignment->course_id, $user->facilitatedCourseIds(), true), 403, 'This submission is for a course you do not facilitate.');
    }
}
