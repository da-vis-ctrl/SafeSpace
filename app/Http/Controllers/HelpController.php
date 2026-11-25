<?php

namespace App\Http\Controllers;

use App\Models\WellnessResource;
use Illuminate\View\View;

class HelpController extends Controller
{
    /**
     * The "Get help now" page. Open to everyone, no account needed.
     *
     * SAFETY: only contacts the counselling office has VERIFIED are listed.
     * We never show unverified or invented phone numbers.
     */
    public function __invoke(): View
    {
        $me = auth()->user();

        return view('help', [
            'trusted' => $me && \App\Support\StudentArea::allows($me) ? \App\Models\SafetyPlan::where('user_id', $me->id)->first() : null,
            'contacts' => WellnessResource::query()
                ->active()
                ->crisisPanel()
                ->where('is_verified', true)
                ->orderBy('sort_order')
                ->get(),
        ]);
    }
}