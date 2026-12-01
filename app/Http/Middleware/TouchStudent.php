<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs on every student portal page. It notes when the student was last active (at most once every five
 * minutes), and signs out a student whose account has been switched off.
 */
class TouchStudent
{
    public function handle(Request $request, Closure $next): Response
    {
        $student = $request->user('student');

        if ($student && ! $student->is_active) {
            Auth::guard('student')->logout();

            return redirect()->route('student.login')->withErrors(['email' => 'This account has been switched off. Contact our office.']);
        }

        if ($student && (! $student->last_seen_at || $student->last_seen_at->lt(now()->subMinutes(5)))) {
            $student->forceFill(['last_seen_at' => now()])->saveQuietly();
        }

        return $next($request);
    }
}
