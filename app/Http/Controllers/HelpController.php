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
        return view('help', [
            'contacts' => WellnessResource::query()
                ->active()
                ->crisisPanel()
                ->where('is_verified', true)
                ->orderBy('sort_order')
                ->get(),
        ]);
    }
}