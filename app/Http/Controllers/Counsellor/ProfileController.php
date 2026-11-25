<?php

namespace App\Http\Controllers\Counsellor;

use App\Http\Controllers\CounsellorDirectoryController;
use App\Http\Controllers\Controller;
use App\Models\CounsellorProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** A counsellor's public profile, as students see it in "Meet the counselling team". */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('counsellor.profile', [
            'profile' => $request->user()->counsellorProfile ?? new CounsellorProfile(['modes' => ['online', 'phone', 'in_person'], 'session_minutes' => 45, 'min_notice_hours' => 12, 'max_days_ahead' => 14]),
            'modeLabels' => CounsellorDirectoryController::MODE_LABELS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $hosts = config('safespace.booking.video_hosts', []);

        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:60'],
            'title' => ['nullable', 'string', 'max:80'],
            'bio' => ['nullable', 'string', 'max:500'],
            'specialties' => ['nullable', 'string', 'max:160'],
            'languages' => ['nullable', 'string', 'max:80'],
            'office_note' => ['nullable', 'string', 'max:120'],
            'meeting_url' => ['nullable', 'url:https', 'max:255', function ($attribute, $value, $fail) use ($hosts) {
                if ($value && ! in_array(strtolower((string) parse_url($value, PHP_URL_HOST)), $hosts, true)) {
                    $fail('Use a Google Meet or Microsoft Teams link (' . implode(', ', $hosts) . ').');
                }
            }],
            'modes' => ['required', 'array', 'min:1'],
            'modes.*' => [Rule::in(array_keys(CounsellorDirectoryController::MODE_LABELS))],
            'session_minutes' => ['required', 'integer', 'min:15', 'max:120'],
            'min_notice_hours' => ['required', 'integer', 'min:0', 'max:72'],
            'max_days_ahead' => ['required', 'integer', 'min:1', 'max:60'],
            'is_listed' => ['nullable', 'boolean'],
        ], [
            'display_name.required' => 'Enter the name students will see.',
            'meeting_url.url' => 'Enter a full secure link starting with https://',
            'modes.required' => 'Choose at least one way to talk.',
        ]);

        if (in_array('online', $data['modes'], true) && empty($data['meeting_url'])) {
            return back()->withInput()->withErrors(['meeting_url' => 'Add your Meet or Teams link to offer video sessions, or untick video.']);
        }

        $profile = $request->user()->counsellorProfile ?? new CounsellorProfile();
        $profile->fill(collect($data)->except('is_listed')->all());
        $profile->is_listed = $request->boolean('is_listed');
        $profile->user()->associate($request->user());
        $profile->save();

        return redirect()->route('counsellor.profile')->with('status', $profile->is_listed ? 'Saved. Students can now see your profile and book you.' : 'Saved. Your profile is hidden from students until you list it.');
    }
}
