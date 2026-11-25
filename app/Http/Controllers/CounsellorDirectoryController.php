<?php

namespace App\Http\Controllers;

use App\Models\CounsellorProfile;
use App\Services\SlotFinder;
use App\Support\StudentArea;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Students browse the counselling team and pick a time. Counsellors are staff, so their chosen name is shown. */
class CounsellorDirectoryController extends Controller
{
    public const MODE_LABELS = ['online' => 'Video (Google Meet or Teams)', 'phone' => 'Phone call', 'in_person' => 'In person'];

    public function index(Request $request, SlotFinder $finder): View
    {
        abort_unless(StudentArea::allows($request->user()), 403);

        $profiles = CounsellorProfile::listed()->orderBy('display_name')->get()->map(function (CounsellorProfile $profile) use ($finder) {
            $profile->setAttribute('next_slot', $finder->forProfile($profile)->first()?->first());

            return $profile;
        });

        return view('counselling.team', ['profiles' => $profiles, 'modeLabels' => self::MODE_LABELS]);
    }

    public function show(Request $request, CounsellorProfile $profile, SlotFinder $finder): View
    {
        abort_unless(StudentArea::allows($request->user()), 403);
        abort_unless($profile->is_listed && $profile->user?->role->value === 'counsellor', 404);

        return view('counselling.book', [
            'profile' => $profile,
            'days' => $finder->forProfile($profile),
            'topics' => config('safespace.support_request.topics'),
            'modeLabels' => self::MODE_LABELS,
        ]);
    }
}
