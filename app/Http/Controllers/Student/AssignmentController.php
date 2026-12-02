<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Mail\AssignmentMessage;
use App\Models\Assignment;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/** Assignments in the student portal: read the brief, hand in the work, and read the mark and feedback. */
class AssignmentController extends Controller
{
    public function show(Request $request, Assignment $assignment)
    {
        $student = $this->authorise($request, $assignment);

        return view('student.assignment', [
            'assignment' => $assignment,
            'course' => $assignment->course,
            'submissions' => $assignment->submissions()->where('student_id', $student->id)->latest('id')->get(),
            'canSubmit' => $assignment->canSubmit($student),
        ]);
    }

    public function submit(Request $request, Assignment $assignment)
    {
        $student = $this->authorise($request, $assignment);
        abort_unless($assignment->canSubmit($student), 403, 'This assignment has already been handed in.');

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,zip,jpg,jpeg,png', 'max:10240'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ], ['file.required' => 'Choose the file you want to hand in.']);

        $file = $request->file('file');
        $submission = $assignment->submissions()->create([
            'student_id' => $student->id,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 200),
            'path' => $file->store('submissions/' . $assignment->id, 'local'),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'comment' => $data['comment'] ?? null,
        ]);

        // Tell the course's facilitators; if it has none, tell the office.
        $to = $assignment->course->facilitators()->where('is_active', true)->pluck('email')->all() ?: [config('afroiso.office_email')];
        try {
            Mail::to($to)->send(new AssignmentMessage($submission, 'handed-in'));
        } catch (\Throwable $e) {
            Log::warning('Assignment email could not be sent: ' . $e->getMessage());
        }

        return redirect()->route('student.assignment', $assignment)->with('status', 'Your work was handed in. You will get an email when it has been marked.');
    }

    /** The student downloads their own file. */
    public function file(Request $request, Submission $submission)
    {
        $student = $this->authorise($request, $submission->assignment);
        abort_unless($submission->student_id === $student->id, 403);
        abort_unless(Storage::disk('local')->exists($submission->path), 404);

        return Storage::disk('local')->download($submission->path, $submission->original_name);
    }

    private function authorise(Request $request, Assignment $assignment)
    {
        $student = $request->user('student');
        abort_unless($student->isEnrolledOn($assignment->course), 403, 'You are not enrolled on this course.');
        abort_unless($assignment->is_published, 404);
        abort_if(\App\Support\CourseAccess::assessmentLocked($student, $assignment), 403, 'This opens when you have completed the lessons before it.');

        return $student;
    }
}
