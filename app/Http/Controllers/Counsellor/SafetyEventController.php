<?php

namespace App\Http\Controllers\Counsellor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SafetyEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Safety alerts are closed only by a person, never automatically (CS-06).
 * Content that was held back can be released to the room once a counsellor has checked it.
 */
class SafetyEventController extends Controller
{
    public function update(Request $request, SafetyEvent $safetyEvent): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['acknowledged', 'closed'])],
            'release' => ['nullable', 'boolean'],
        ]);

        $safetyEvent->forceFill([
            'status' => $data['status'],
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ])->save();

        // Releasing held content back into the room is the counsellor's explicit choice.
        $source = $safetyEvent->source;
        if (! empty($data['release']) && $source && in_array($safetyEvent->source_type, ['post', 'comment'], true) && $source->status === 'held') {
            $source->forceFill(['status' => 'visible'])->save();
            AuditLog::record($request->user(), 'HELD_CONTENT_RELEASED', $source);
        }

        AuditLog::record($request->user(), 'SAFETY_EVENT_' . strtoupper($data['status']), $safetyEvent);

        return redirect()->route('counsellor.home')->with('status', 'The alert has been updated.');
    }
}
