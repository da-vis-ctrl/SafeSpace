<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Services\RecoveryCodes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccountSettingsController extends Controller
{
    public function show(Request $request, RecoveryCodes $recoveryCodes): View
    {
        return view('settings.show', [
            'user' => $request->user(),
            'codesLeft' => $recoveryCodes->remaining($request->user()),
        ]);
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->update(['password' => $request->validated('password')]); // hashed automatically

        // New session ID for THIS browser, then sign out every OTHER device.
        $request->session()->regenerate(true);
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        return redirect()->route('settings.show')
            ->with('status', 'Your password has been changed. Any other devices have been signed out.');
    }

    /** Replace ALL recovery codes. The new ones are shown once, on the Step 3.2 page. */
    public function regenerateRecoveryCodes(Request $request, RecoveryCodes $recoveryCodes): RedirectResponse
    {
        // Own error bag, so a mistake shows under THIS form only, not the password form.
        $request->validateWithBag('recoveryCodes', [
            'current_password' => ['required', 'current_password'],
        ], [
            'current_password.current_password' => "That isn't your current password.",
        ]);

        $request->session()->flash('recovery_codes', $recoveryCodes->regenerate($request->user()));

        return redirect()->route('recovery-codes.show');
    }
}