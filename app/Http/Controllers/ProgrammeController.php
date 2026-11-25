<?php

namespace App\Http\Controllers;

use App\Models\ProgrammeProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Guided programmes: seven small steps at your own pace. No streaks, no pressure. Progress is private.
 * Students and peer supporters only.
 */
class ProgrammeController extends Controller
{
    public function index(Request $request): View
    {
        $done = ProgrammeProgress::where('user_id', $request->user()->id)->get()->groupBy('programme')->map->count();

        return view('programmes.index', ['programmes' => config('programmes.programmes'), 'done' => $done]);
    }

    public function show(Request $request, string $slug): View
    {
        $programme = $this->programme($slug);
        $doneDays = ProgrammeProgress::where('user_id', $request->user()->id)->where('programme', $slug)->pluck('day')->all();
        $next = collect(range(1, count($programme['days'])))->first(fn ($d) => ! in_array($d, $doneDays, true));

        return view('programmes.show', ['programme' => $programme, 'doneDays' => $doneDays, 'next' => $next]);
    }

    /** Tick a day off, or take the tick away. */
    public function toggle(Request $request, string $slug, int $day): RedirectResponse
    {
        $programme = $this->programme($slug);
        abort_unless($day >= 1 && $day <= count($programme['days']), 404);

        $row = ProgrammeProgress::where('user_id', $request->user()->id)->where('programme', $slug)->where('day', $day)->first();

        if ($row) {
            $row->delete();
            $message = 'Day ' . $day . ' unticked.';
        } else {
            $row = new ProgrammeProgress();
            $row->user_id = $request->user()->id;
            $row->programme = $slug;
            $row->day = $day;
            $row->done_at = now();
            $row->save();
            $message = 'Well done. Day ' . $day . ' is ticked off. Go at your own pace.';
        }

        return redirect()->route('programmes.show', $slug)->with('status', $message);
    }

    private function programme(string $slug): array
    {
        $programme = collect(config('programmes.programmes'))->firstWhere('slug', $slug);
        abort_unless($programme, 404);

        return $programme;
    }
}
