<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\StudentNotice;
use App\Models\Announcement;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Announcements to students. Administrators can write to everyone or to one course; facilitators to
 * their own courses. An announcement appears in the portal and is emailed to the students it is for.
 */
class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('admin.announcements.index', [
            'announcements' => Announcement::with(['course', 'author'])
                ->when(! $user->seesAllCourses(), fn ($query) => $query->whereIn('course_id', $user->facilitatedCourseIds()))
                ->latest()->paginate(30),
            'courses' => $this->courses($request),
            'canWriteToAll' => $user->seesAllCourses(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'course_id' => [$user->seesAllCourses() ? 'nullable' : 'required', 'integer'],
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:10000'],
        ], ['course_id.required' => 'Choose the course this announcement is for.']);

        $course = isset($data['course_id']) ? $this->courses($request)->firstWhere('id', (int) $data['course_id']) : null;
        abort_if(isset($data['course_id']) && ! $course, 403, 'You cannot write to that course.');

        $announcement = Announcement::create(['user_id' => $user->id, 'course_id' => $course?->id, 'title' => $data['title'], 'body' => $data['body']]);

        // Email it to the students it is for, except those who switched announcement emails off.
        $sent = 0;
        $announcement->audience()->where('notify_email', true)->orderBy('id')->chunk(100, function ($students) use ($announcement, $course, &$sent) {
            foreach ($students as $student) {
                try {
                    Mail::to($student->email)->send(new StudentNotice($announcement->title, $announcement->body, 'Read it in the student portal', route('student.announcements'), $student, true));
                    $sent++;
                } catch (\Throwable $e) {
                    Log::warning('Announcement email could not be sent: ' . $e->getMessage());
                }
            }
        });
        $announcement->update(['emailed_count' => $sent]);

        $audience = $announcement->audience()->count();
        $off = in_array(config('mail.default'), ['log', 'array'], true);

        return redirect()->route('admin.announcements.index')->with('status', 'Announcement published to ' . $audience . ' ' . ($audience === 1 ? 'student' : 'students') . ' in the portal. '
            . ($off ? 'Emails were not sent: email sending is not switched on for this site yet.' : $sent . ' ' . ($sent === 1 ? 'email was' : 'emails were') . ' sent.'));
    }

    public function destroy(Request $request, Announcement $announcement)
    {
        $user = $request->user();
        abort_unless($user->seesAllCourses() || ($announcement->course_id && in_array($announcement->course_id, $user->facilitatedCourseIds(), true)), 403);
        $announcement->delete();

        return back()->with('status', 'Announcement removed from the portal. Emails already sent cannot be taken back.');
    }

    /** The courses this person may write to. */
    private function courses(Request $request)
    {
        $user = $request->user();

        return Course::query()->when(! $user->seesAllCourses(), fn ($query) => $query->whereIn('id', $user->facilitatedCourseIds()))->orderBy('sort_order')->orderBy('title')->get();
    }
}
