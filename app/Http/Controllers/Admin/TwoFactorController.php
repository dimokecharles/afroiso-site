<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\QrCode;
use App\Support\Totp;
use Illuminate\Http\Request;

class TwoFactorController extends Controller
{
    private const RECOVERY_CODES = 8;

    public function show(Request $request)
    {
        $person = $request->user();

        if ($person->hasTwoFactor()) {
            return view('admin.two-factor', ['person' => $person, 'enabled' => true, 'codes' => $request->session()->pull('two_factor.new_codes'), 'remaining' => count((array) $person->two_factor_recovery_codes), 'mayTurnOff' => ! $person->requiresTwoFactor()]);
        }

        $secret = $request->session()->get('two_factor.pending_secret') ?? tap(Totp::generateSecret(), fn ($new) => $request->session()->put('two_factor.pending_secret', $new));

        return view('admin.two-factor', [
            'person' => $person,
            'enabled' => false,
            'secret' => $secret,
            'qr' => QrCode::svg(Totp::uri($secret, $person->email, config('afroiso.name').' admin')),
            'required' => $person->requiresTwoFactor(),
        ]);
    }

    public function confirm(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $secret = $request->session()->get('two_factor.pending_secret');
        $step = $secret ? Totp::verify($secret, $data['code']) : null;

        if ($step === null) {
            return back()->withErrors(['code' => 'That code is not correct. Scan the QR code again if you need to, then type the six digits your app shows now.']);
        }

        $codes = $this->newRecoveryCodes();
        $request->user()->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => $step,
            'two_factor_recovery_codes' => array_map([AuthController::class, 'hashRecoveryCode'], $codes),
        ])->save();

        $request->session()->forget('two_factor.pending_secret');
        $request->session()->put('two_factor.new_codes', $codes);

        return redirect()->route('admin.two-factor.show')->with('status', 'Two-step login is on. Save your recovery codes now.');
    }

    public function regenerate(Request $request)
    {
        $request->validate(['password' => ['required', 'current_password']], ['password.current_password' => 'The password is not correct.']);
        abort_unless($request->user()->hasTwoFactor(), 404);

        $codes = $this->newRecoveryCodes();
        $request->user()->forceFill(['two_factor_recovery_codes' => array_map([AuthController::class, 'hashRecoveryCode'], $codes)])->save();
        $request->session()->put('two_factor.new_codes', $codes);

        return redirect()->route('admin.two-factor.show')->with('status', 'New recovery codes created. The old ones no longer work.');
    }

    public function disable(Request $request)
    {
        $request->validate(['password' => ['required', 'current_password']], ['password.current_password' => 'The password is not correct.']);
        abort_if($request->user()->requiresTwoFactor() && config('afroiso.require_two_factor'), 403, 'Your role must use two-step login. An administrator can reset it for you if you change phone.');

        $request->user()->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_step' => null])->save();

        return redirect()->route('admin.two-factor.show')->with('status', 'Two-step login is off.');
    }

    /** @return list<string> */
    private function newRecoveryCodes(): array
    {
        return array_map(fn () => strtolower(substr(Totp::base32Encode(random_bytes(7)), 0, 5).'-'.substr(Totp::base32Encode(random_bytes(7)), 0, 5)), range(1, self::RECOVERY_CODES));
    }
}
