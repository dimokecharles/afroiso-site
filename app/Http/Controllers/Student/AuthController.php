<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function show()
    {
        return Auth::guard('student')->check() ? redirect()->route('student.dashboard') : view('student.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $credentials['email'] = strtolower(trim($credentials['email']));

        if (! Auth::guard('student')->attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            // Right password but the account is not switched on yet: say so, so the student knows what to do.
            $student = Student::where('email', $credentials['email'])->first();
            $waiting = $student && ! $student->is_active && Auth::guard('student')->getProvider()->validateCredentials($student, $credentials);

            return back()->withErrors(['email' => $waiting
                ? 'Your account is not switched on yet. It opens as soon as your application is approved and your invoice is paid.'
                : 'The email address or password is incorrect.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('student.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('student')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('student.login');
    }
}
