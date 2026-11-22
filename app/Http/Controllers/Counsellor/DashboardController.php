<?php

namespace App\Http\Controllers\Counsellor;

use App\Http\Controllers\Controller;
use App\Models\SafetyEvent;
use App\Models\SupportRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The counsellor's home: safety alerts, their own requests, and (if enabled) the waiting queue. */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $me = $request->user();

        $alerts = SafetyEvent::query()
            ->whereIn('status', ['open', 'acknowledged'])
            ->with(['source', 'user:id,alias', 'user.emergencyContact:id,user_id'])
            ->orderByRaw("case level when 'CRISIS' then 0 when 'HIGH' then 1 else 2 end")
            ->latest()
            ->limit(20)
            ->get();

        $mine = SupportRequest::query()
            ->where('counsellor_id', $me->id)
            ->whereNotIn('status', ['closed', 'cancelled'])
            ->with('student:id,alias')
            ->orderByRaw("case priority when 'urgent' then 0 else 1 end")
            ->latest('updated_at')
            ->get();

        // NEEDS CONFIRMATION: the queue never shows the message, only what's needed to pick a request up.
        $queue = collect();
        if (config('safespace.support_request.show_unassigned_queue')) {
            $queue = SupportRequest::query()
                ->whereNull('counsellor_id')
                ->where('status', 'submitted')
                ->with('campus:id,name')
                ->orderByRaw("case priority when 'urgent' then 0 else 1 end")
                ->orderByRaw('case when campus_id = ? then 0 else 1 end', [$me->campus_id ?? 0])
                ->oldest()
                ->get(['id', 'public_id', 'topic', 'preferred_mode', 'priority', 'campus_id', 'created_at']);
        }

        return view('counsellor.dashboard', [
            'alerts' => $alerts,
            'mine' => $mine,
            'queue' => $queue,
            'topics' => config('safespace.support_request.topics'),
            'modes' => config('safespace.support_request.modes'),
        ]);
    }
}
