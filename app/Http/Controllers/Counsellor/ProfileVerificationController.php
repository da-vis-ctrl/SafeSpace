<?php

namespace App\Http\Controllers\Counsellor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SupporterProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Counsellors check supporter and mentor profiles (including stated credentials) before students see them. */
class ProfileVerificationController extends Controller
{
    public function index(): View
    {
        return view('counsellor.profiles', [
            'waiting' => SupporterProfile::where('is_verified', false)->with('user:id,alias,role')->oldest('updated_at')->get(),
            'verified' => SupporterProfile::where('is_verified', true)->with(['user:id,alias,role', 'verifier:id,alias'])->latest('verified_at')->get(),
        ]);
    }

    public function update(Request $request, SupporterProfile $supporterProfile): RedirectResponse
    {
        $verify = $request->boolean('verify');

        $supporterProfile->forceFill([
            'is_verified' => $verify,
            'verified_by' => $verify ? $request->user()->id : null,
            'verified_at' => $verify ? now() : null,
        ])->save();

        AuditLog::record($request->user(), $verify ? 'SUPPORTER_PROFILE_VERIFIED' : 'SUPPORTER_PROFILE_UNVERIFIED', $supporterProfile);

        return redirect()->route('counsellor.profiles')
            ->with('status', $verify ? 'Verified. Students can now find this profile.' : 'Verification removed. Students can no longer find this profile.');
    }
}
