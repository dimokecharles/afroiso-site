<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** The student portal: the student's courses, invoices and details. */
class PortalController extends Controller
{
    public function dashboard(Request $request)
    {
        $student = $request->user('student');

        return view('student.dashboard', [
            'student' => $student,
            'applications' => $applications = $student->applications()->with(['course', 'intake', 'order'])->get(),
            'progress' => $applications->where('status', 'enrolled')->filter->course->mapWithKeys(fn ($application) => [$application->course_id => $student->progressFor($application->course)]),
            'orders' => $student->orders()->get(),
            'certificates' => $student->certificates()->get(),
        ]);
    }

    /** Announcements for the student. Opening the page marks them as read. */
    public function announcements(Request $request)
    {
        $student = $request->user('student');
        $since = $student->announcements_read_at;
        $announcements = \App\Models\Announcement::forStudent($student)->with('course')->latest()->limit(50)->get();
        $student->forceFill(['announcements_read_at' => now()])->saveQuietly();

        return view('student.announcements', ['announcements' => $announcements, 'since' => $since]);
    }

    /** The student's own certificate, laid out for printing. */
    public function certificate(Request $request, \App\Models\Certificate $certificate)
    {
        abort_unless($certificate->student_id === $request->user('student')->id, 403);
        abort_unless($certificate->status === 'valid', 404);

        $student = $request->user('student');
        $course = $certificate->course_id ? \App\Models\Course::find($certificate->course_id) : null;
        $application = $course ? $student->applications()->where('course_id', $course->id)->with('intake')->first() : null;
        $standing = $course ? \App\Support\Completion::standing($student, $course) : null;

        // What was done, in words: "Completed 24 lessons; passed 3 quizzes and 1 assignment".
        $count = fn (int $number, string $word) => $number . ' ' . $word . ($number === 1 ? '' : ($word === 'quiz' ? 'zes' : 's'));
        $passed = $standing ? array_filter([
            $standing['quizzes']['total'] ? $count($standing['quizzes']['total'], 'quiz') : null,
            $standing['assignments']['total'] ? $count($standing['assignments']['total'], 'assignment') : null,
        ]) : [];
        $result = $standing && $standing['lessons']['total'] ? 'Completed ' . $count($standing['lessons']['total'], 'lesson') : 'Completed the course';
        $result .= $passed ? '; passed ' . implode(' and ', $passed) : '';

        return view('student.certificate', [
            'delivery' => $course?->delivery ?: 'E-learning',
            'idNumber' => $student->id_number,
            'period' => ($application?->intake ? $application->intake->starts_on->format('j F Y') : ($application?->created_at?->format('j F Y') ?? $certificate->issued_on->format('j F Y'))) . ' to ' . $certificate->issued_on->format('j F Y'),
            'result' => $result,
            // The course's first facilitator signs as lead facilitator, unless a name is set under Website text.
            'facilitator' => \App\Support\SiteText::get('certificate.facilitator') ?: (string) $course?->facilitators()->orderBy('name')->value('name'),
            'director' => \App\Support\SiteText::get('certificate.director'),
            'certificate' => $certificate,
            'qr' => preg_replace('/^<\?xml[^>]*\?>\s*/', '', \App\Support\QrCode::svg(route('verify', ['number' => $certificate->number]))),
        ]);
    }

    public function profile(Request $request)
    {
        return view('student.profile', ['student' => $request->user('student')]);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:60'],
            'whatsapp' => ['nullable', 'string', 'max:60'],
            'address' => ['required', 'string', 'max:500'],
            'country' => ['required', 'string', 'max:80'],
            'employer' => ['nullable', 'string', 'max:160'],
            'job_title' => ['nullable', 'string', 'max:160'],
        ]);

        $request->user('student')->update($data + ['notify_email' => $request->boolean('notify_email')]);

        return back()->with('status', 'Your details were saved.');
    }

    public function updatePassword(Request $request)
    {
        $student = $request->user('student');
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        if (! Hash::check($data['current_password'], $student->password)) {
            return back()->withErrors(['current_password' => 'The current password is not correct.']);
        }

        $student->update(['password' => $data['password']]);
        Auth::guard('student')->login($student);

        return back()->with('status', 'Your password was changed.');
    }
}
