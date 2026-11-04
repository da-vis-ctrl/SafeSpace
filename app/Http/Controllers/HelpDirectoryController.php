<?php

namespace App\Http\Controllers;

use App\Models\WellnessResource;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Places and services that can help: counselling offices, clinics, hospitals, helplines.
 * SAFETY: only entries the counselling office has VERIFIED are shown. Nothing is invented.
 * PRIVACY: no map is embedded and no location is sent to SafeSpace. "Near me" sorting happens on the phone.
 */
class HelpDirectoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $types = config('safespace.service_types');
        $request->validate(['type' => ['nullable', Rule::in(array_keys($types))]]);
        $type = $request->query('type');
        $campusId = $request->user()?->campus_id;

        $places = WellnessResource::directory()
            ->with('campus:id,name')
            ->when($type, fn ($q) => $q->where('service_type', $type))
            ->orderByRaw('case when campus_id = ? then 0 when campus_id is null then 1 else 2 end', [$campusId ?? 0])
            ->get();

        return view('help-directory', ['places' => $places, 'types' => $types, 'type' => $type]);
    }
}
