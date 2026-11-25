<?php

namespace App\Http\Controllers\Counsellor;

use App\Http\Controllers\Controller;
use App\Models\CounsellorAvailability;
use App\Models\CounsellorTimeOff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The hours a counsellor can be booked, and days off. */
class AvailabilityController extends Controller
{
    public function index(Request $request): View
    {
        $me = $request->user();

        return view('counsellor.availability', [
            'rules' => $me->availabilities,
            'timeOff' => $me->timeOff()->where('on_date', '>=', now()->toDateString())->get(),
            'days' => CounsellorAvailability::DAYS,
            'hasProfile' => $me->counsellorProfile !== null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'weekday' => ['required', 'integer', Rule::in(array_keys(CounsellorAvailability::DAYS))],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ], [
            'end_time.after' => 'The end time must be after the start time.',
        ]);

        $overlap = $request->user()->availabilities()->where('weekday', $data['weekday'])
            ->where('start_time', '<', $data['end_time'] . ':00')->where('end_time', '>', $data['start_time'] . ':00')->exists();
        if ($overlap) {
            return back()->withInput()->withErrors(['start_time' => 'That overlaps hours you already added for that day.']);
        }

        $request->user()->availabilities()->create($data);

        return redirect()->route('counsellor.availability')->with('status', 'Hours added.');
    }

    public function destroy(Request $request, CounsellorAvailability $availability): RedirectResponse
    {
        abort_unless($availability->user_id === $request->user()->id, 404);
        $availability->delete();

        return redirect()->route('counsellor.availability')->with('status', 'Hours removed. Sessions already booked are not affected.');
    }

    public function storeOff(Request $request): RedirectResponse
    {
        $data = $request->validate(['on_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today']], ['on_date.after_or_equal' => 'Choose today or a later date.']);

        $request->user()->timeOff()->firstOrCreate(['on_date' => $data['on_date']]);

        return redirect()->route('counsellor.availability')->with('status', 'Day off added. No new bookings will be offered that day.');
    }

    public function destroyOff(Request $request, CounsellorTimeOff $off): RedirectResponse
    {
        abort_unless($off->user_id === $request->user()->id, 404);
        $off->delete();

        return redirect()->route('counsellor.availability')->with('status', 'Day off removed.');
    }
}
