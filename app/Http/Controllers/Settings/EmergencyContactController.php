<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\EmergencyContact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "If I might be in danger": a student can leave a number and their school for counsellors to use in an emergency.
 * OPTIONAL and never required to use SafeSpace. Not verified. Never shown to other students.
 */
class EmergencyContactController extends Controller
{
    public function edit(Request $request): View
    {
        return view('settings.emergency-contact', [
            'contact' => $request->user()->emergencyContact,
            'enabled' => (bool) config('safespace.emergency_contact.enabled'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(config('safespace.emergency_contact.enabled'), 404);

        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9\s-]{7,18}$/'],
            'school' => ['required', 'string', 'max:120'],
            'consent' => ['accepted'],
        ], [
            'phone.regex' => 'Enter a phone number using digits only (you can start with +254 or 07).',
            'consent.accepted' => 'Please tick the box to say you understand how this is used.',
        ]);

        $contact = EmergencyContact::where('user_id', $request->user()->id)->first() ?? new EmergencyContact();
        $contact->forceFill([
            'user_id' => $request->user()->id,
            'phone' => trim($data['phone']),
            'school' => trim($data['school']),
            'consented_at' => now(),
        ])->save();

        return redirect()->route('settings.emergency.edit')->with('status', 'Saved. Only a counsellor can see this, and only if a safety alert suggests you may be in danger.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->emergencyContact?->delete();

        return redirect()->route('settings.emergency.edit')->with('status', 'Removed. SafeSpace no longer holds a number for you.');
    }
}
