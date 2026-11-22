<?php

namespace App\Http\Controllers\Moderation;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\WellnessEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Moderators (and admins) approve or turn down events that students have posted.
 * PRIVACY: they see the event and the poster's alias, nothing else about the student.
 */
class EventReviewController extends Controller
{
    public function index(): View
    {
        return view('events.review', [
            'events' => WellnessEvent::pendingReview()->with(['organiser:id,alias', 'campus:id,name'])->get(),
        ]);
    }

    public function decide(Request $request, WellnessEvent $wellnessEvent): RedirectResponse
    {
        abort_unless($wellnessEvent->is_community && $wellnessEvent->approval === 'pending', 409);

        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'note' => ['nullable', 'string', 'max:255', 'required_if:decision,reject'],
        ], [
            'note.required_if' => 'Say briefly why, so the student knows what to change.',
        ]);

        $approve = $data['decision'] === 'approve';

        $wellnessEvent->forceFill([
            'approval' => $approve ? 'approved' : 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_note' => $data['note'] ?? null,
        ])->save();

        AuditLog::record($request->user(), $approve ? 'EVENT_APPROVED' : 'EVENT_REJECTED', $wellnessEvent, $data['note'] ?? null);

        return redirect()->route('events.review')->with('status', $approve ? 'Approved. It is now visible to students.' : 'Turned down. The student will see your note.');
    }
}
