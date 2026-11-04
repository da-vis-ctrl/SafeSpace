<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Insights;
use Illuminate\View\View;

/** Aggregated, anonymous trends. Small groups are hidden (see App\Services\Insights). */
class InsightsController extends Controller
{
    public function __invoke(Insights $insights): View
    {
        return view('admin.insights', [
            'min' => $insights->minGroupSize(),
            'weeks' => $insights->weeks(),
            'mood' => $insights->moodByWeek(),
            'rooms' => $insights->roomActivity(),
            'topics' => $insights->counsellingTopics(),
            'alerts' => $insights->safetyAlerts(),
            'events' => $insights->eventInterest(),
        ]);
    }
}
