<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMoodRequest;
use App\Models\MoodEntry;
use App\Models\User;
use App\Support\Moods;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MoodController extends Controller
{
    /** The check-in form and the student's own last 30 days. */
    public function index(Request $request): View
    {
        abort_unless(Moods::allowedFor($request->user()), 403);
        $user = $request->user();

        $entries = MoodEntry::query()
            ->where('user_id', $user->id)   // PRIVACY: only this student's check-ins
            ->whereDate('entry_date', '>=', now()->subDays(29)->toDateString())
            ->orderByDesc('entry_date')
            ->get();

        return view('mood.index', [
            'levels' => Moods::LEVELS,
            'feelings' => Moods::FEELINGS,
            'today' => $entries->first(fn (MoodEntry $entry) => $entry->entry_date->isToday()),
            'entries' => $entries,
        ]);
    }

    /**
     * Save TODAY's check-in: create it, or update it if it already exists.
     * There is no way to change an earlier day, so a mood history can't be rewritten.
     */
    public function store(StoreMoodRequest $request): RedirectResponse
    {
        $user = $request->user();

        $values = [
            'mood' => (int) $request->validated('mood'),
            'feelings' => array_values($request->validated('feelings') ?? []) ?: null,
            'note' => $request->validated('note'),
        ];

        $entry = $this->todaysEntry($user);
        $isUpdate = $entry !== null;

        if ($isUpdate) {
            Gate::forUser($user)->authorize('update', $entry);
        } else {
            $entry = new MoodEntry();
            $entry->user_id = $user->id;                  // set by the server, never by the form
            $entry->entry_date = now()->toDateString();   // today, in Africa/Nairobi time
        }

        $entry->fill($values);

        try {
            $entry->save();
        } catch (UniqueConstraintViolationException) {
            // Two taps at the same moment: the first one already created today's check-in,
            // so the database refused a second one. Update that one instead of crashing.
            $entry = $this->todaysEntry($user);
            $entry->fill($values)->save();
            $isUpdate = true;
        }

        $back = $request->input('from') === 'dashboard' ? 'dashboard' : 'mood.index';

        return redirect()->route($back)->with('status', $isUpdate
            ? "Today's check-in has been updated."
            : 'Thanks for checking in today.');
    }

    /** "Year in pixels": the last 12 months, one small square per day. Only the student sees it. */
    public function year(Request $request): View
    {
        abort_unless(Moods::allowedFor($request->user()), 403);

        $start = now()->startOfMonth()->subMonths(11);
        $moods = MoodEntry::query()
            ->where('user_id', $request->user()->id)
            ->whereDate('entry_date', '>=', $start->toDateString())
            ->get(['entry_date', 'mood'])
            ->mapWithKeys(fn (MoodEntry $entry) => [$entry->entry_date->toDateString() => $entry->mood]);

        $months = collect(range(0, 11))->map(fn (int $i) => $start->clone()->addMonths($i));

        return view('mood.year', [
            'months' => $months,
            'moods' => $moods,
            'levels' => Moods::LEVELS,
            'counts' => $moods->countBy()->sortKeys(),
        ]);
    }

    private function todaysEntry(User $user): ?MoodEntry
    {
        return MoodEntry::query()
            ->where('user_id', $user->id)
            ->whereDate('entry_date', now()->toDateString())
            ->first();
    }
}