<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Mail\StudentPasswordReset;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

/**
 * "Forgot my password" for the student portal. The student asks for a link by email, and the link
 * opens a page where a new password is chosen. Links work once and expire after 60 minutes.
 */
class PasswordResetController extends Controller
{
    public function request()
    {
        return view('student.forgot');
    }

    public function email(Request $request)
    {
        $email = strtolower(trim($request->validate(['email' => ['required', 'email', 'max:160']])['email']));
        $student = Student::where('email', $email)->first();
        $broker = Password::broker('students');

        // At most one link a minute for each account.
        if ($student && ! $broker->getRepository()->recentlyCreatedToken($student)) {
            $url = route('student.password.reset', ['token' => $broker->createToken($student)]);

            try {
                Mail::to($student->email)->send(new StudentPasswordReset($student, $url));
            } catch (\Throwable $e) {
                Log::warning('Password reset email could not be sent: ' . $e->getMessage());
            }
        }

        // The same answer whether or not the address has an account, so nobody can use this page to find out who is a student.
        return back()->with('status', 'If that email address has a student account, we have sent it a link to choose a new password. The link expires in 60 minutes.');
    }

    public function edit(string $token)
    {
        return view('student.reset', ['token' => $token]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:160'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);
        $data['email'] = strtolower(trim($data['email']));

        $result = Password::broker('students')->reset(
            $data + ['password_confirmation' => $request->input('password_confirmation')],
            function (Student $student, string $password) {
                // A new remember token signs the student out of any device that was kept logged in.
                $student->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            }
        );

        if ($result !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'This link is not valid for that email address, or it has expired. Ask for a new link and try again.']);
        }

        return redirect()->route('student.login')->with('status', 'Your password was changed. You can log in with the new password.');
    }
}
