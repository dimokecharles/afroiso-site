<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    /** Every staff member can see their own details, change their name and change their own password. */
    public function edit(Request $request)
    {
        return view('admin.account', ['person' => $request->user()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::min(10), 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'The current password is not correct.',
            'password.different' => 'Choose a new password that is different from the current one.',
        ]);

        $request->user()->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();

        return redirect()->route('admin.account')->with('status', 'Your password has been changed.');
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);

        $request->user()->update(['name' => trim(preg_replace('/\s+/', ' ', $data['name']))]);

        return redirect()->route('admin.account')->with('status', 'Your name has been saved.');
    }
}
