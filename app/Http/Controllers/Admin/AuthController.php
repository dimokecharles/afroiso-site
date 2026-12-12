<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoginEvent;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /** How long a person has to enter their two-step code after the right password. */
    private const CHALLENGE_MINUTES = 10;

    /** Wrong two-step codes allowed before the person has to start again with their password. */
    private const MAX_CODE_TRIES = 5;

    public function show()
    {
        return Auth::check() ? redirect()->route('admin.dashboard') : view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // A login that an administrator has switched off is treated like a wrong password.
        $provider = Auth::guard('web')->getProvider();
        $user = $provider->retrieveByCredentials(['email' => $credentials['email'], 'is_active' => true]);

        if (! $user instanceof User || ! $provider->validateCredentials($user, ['password' => $credentials['password']])) {
            LoginEvent::record('failed', $user instanceof User ? $user : null, $credentials['email'], $request);

            return back()->withErrors(['email' => 'The email address or password is incorrect.'])->onlyInput('email');
        }

        // Someone who has set up two-step login proves it with a code before they are let in.
        if ($user->hasTwoFactor()) {
            $request->session()->put('admin.two_factor', ['id' => $user->id, 'remember' => $request->boolean('remember'), 'expires' => now()->addMinutes(self::CHALLENGE_MINUTES)->timestamp, 'tries' => 0]);

            return redirect()->route('two-factor.challenge');
        }

        return $this->signIn($request, $user, $request->boolean('remember'));
    }

    public function challenge(Request $request)
    {
        return $this->pendingUser($request) ? view('admin.two-factor-challenge') : redirect()->route('login');
    }

    public function verifyChallenge(Request $request)
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'That sign-in took too long. Please log in again.']);
        }

        $data = $request->validate(['code' => ['nullable', 'string', 'max:40'], 'recovery_code' => ['nullable', 'string', 'max:40']]);
        $remember = (bool) $request->session()->get('admin.two_factor.remember');

        if (! empty($data['code'])) {
            $step = Totp::verify((string) $user->two_factor_secret, $data['code'], $user->two_factor_last_step);
            if ($step !== null) {
                $user->forceFill(['two_factor_last_step' => $step])->saveQuietly();

                return $this->signIn($request, $user, $remember);
            }
        } elseif (! empty($data['recovery_code']) && $this->useRecoveryCode($user, $data['recovery_code'])) {
            return $this->signIn($request, $user, $remember);
        }

        LoginEvent::record('code_failed', $user, $user->email, $request);
        $tries = (int) $request->session()->get('admin.two_factor.tries', 0) + 1;
        if ($tries >= self::MAX_CODE_TRIES) {
            $request->session()->forget('admin.two_factor');

            return redirect()->route('login')->withErrors(['email' => 'Too many wrong codes. Please log in again.']);
        }
        $request->session()->put('admin.two_factor.tries', $tries);

        return back()->withErrors(['code' => 'That code is not correct. Check the code in your authenticator app and try again.']);
    }

    public function logout(Request $request)
    {
        LoginEvent::record('logout', $request->user(), null, $request);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function signIn(Request $request, User $user, bool $remember): RedirectResponse
    {
        Auth::login($user, $remember);
        $request->session()->forget('admin.two_factor');
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        LoginEvent::record('success', $user, $user->email, $request);

        return redirect()->intended(route('admin.dashboard'));
    }

    /** The person who has entered the right password and is waiting to give their code, if that is still valid. */
    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get('admin.two_factor');
        if (! is_array($pending) || ($pending['expires'] ?? 0) < now()->timestamp) {
            $request->session()->forget('admin.two_factor');

            return null;
        }

        $user = User::find($pending['id']);

        return $user && $user->is_active && $user->hasTwoFactor() ? $user : null;
    }

    /** Each recovery code works once. */
    private function useRecoveryCode(User $user, string $given): bool
    {
        $hash = self::hashRecoveryCode($given);
        $codes = (array) $user->two_factor_recovery_codes;

        foreach ($codes as $index => $stored) {
            if (hash_equals((string) $stored, $hash)) {
                unset($codes[$index]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }

    public static function hashRecoveryCode(string $code): string
    {
        return hash('sha256', strtolower(preg_replace('/[^a-z0-9]/i', '', $code)));
    }
}
