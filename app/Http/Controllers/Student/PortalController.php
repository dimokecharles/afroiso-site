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

    /** The student's own certificate, laid out for printing. */
    public function certificate(Request $request, \App\Models\Certificate $certificate)
    {
        abort_unless($certificate->student_id === $request->user('student')->id, 403);
        abort_unless($certificate->status === 'valid', 404);

        return view('student.certificate', [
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

        $request->user('student')->update($data);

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
