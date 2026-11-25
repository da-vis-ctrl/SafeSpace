<?php

namespace App\Http\Controllers\Counsellor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SupportRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RequestController extends Controller
{
    /** Take an unassigned request. Safe if two counsellors click at the same moment: only one wins. */
    public function claim(Request $request, SupportRequest $supportRequest): RedirectResponse
    {
        $me = $request->user();
        abort_unless($me->can('claim', $supportRequest), 403);

        $taken = SupportRequest::whereKey($supportRequest->id)
            ->whereNull('counsellor_id')
            ->update(['counsellor_id' => $me->id, 'status' => 'accepted', 'updated_at' => now()]);

        if ($taken === 0) {
            return redirect()->route('counsellor.home')->with('status', 'Another counsellor has just taken that request.');
        }

        AuditLog::record($me, 'COUNSELLING_REQUEST_CLAIMED', $supportRequest);

        return redirect()->route('counselling.show', $supportRequest)
            ->with('status', 'This request is now yours. The student can see that a counsellor is on it.');
    }

    /** Status, priority and session time. The assigned counsellor only. */
    public function update(Request $request, SupportRequest $supportRequest): RedirectResponse
    {
        $me = $request->user();
        abort_unless($me->can('manage', $supportRequest), 404);

        $data = $request->validateWithBag('manage', [
            'status' => ['required', Rule::in(['accepted', 'scheduled', 'closed'])],
            'priority' => ['required', Rule::in(['normal', 'urgent'])],
            'scheduled_for' => ['nullable', 'required_if:status,scheduled', 'date', 'after:now'],
        ], [
            'scheduled_for.required_if' => 'Choose a date and time for the session.',
            'scheduled_for.after' => 'The session time must be in the future.',
        ]);

        if ($data['status'] === 'closed') {
            $supportRequest->releaseSession();
        }

        $supportRequest->forceFill([
            'status' => $data['status'],
            'priority' => $data['priority'],
            'scheduled_for' => $data['status'] === 'scheduled' ? $data['scheduled_for'] : $supportRequest->scheduled_for,
            'closed_at' => $data['status'] === 'closed' ? now() : null,
        ])->save();

        AuditLog::record($me, 'COUNSELLING_REQUEST_UPDATED', $supportRequest, 'Status: ' . $data['status']);

        return redirect()->route('counselling.show', $supportRequest)->with('status', 'The request has been updated.');
    }
}
