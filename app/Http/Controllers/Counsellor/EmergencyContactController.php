<?php

namespace App\Http\Controllers\Counsellor;

use App\Enums\SafetyLevel;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SafetyEvent;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Lets a counsellor see the emergency contact a student chose to leave, for ONE open high-risk alert.
 * PRIVACY: counsellors only; never for a closed alert or a lower level; every reveal is logged and appears in the
 * student's "Who has seen my data" page. Moderators and admins cannot use this.
 */
class EmergencyContactController extends Controller
{
    public function show(Request $request, SafetyEvent $safetyEvent): View
    {
        abort_unless(config('safespace.emergency_contact.enabled'), 404);

        $minimum = SafetyLevel::from(config('safespace.emergency_contact.min_level', 'HIGH'));
        abort_unless($safetyEvent->level->isAtLeast($minimum) && in_array($safetyEvent->status, ['open', 'acknowledged'], true), 403);

        $student = $safetyEvent->user;
        $contact = $student?->emergencyContact;
        abort_unless($contact, 404);

        AuditLog::record($request->user(), 'EMERGENCY_CONTACT_VIEWED', $student, 'High-risk safety alert');

        return view('counsellor.emergency-contact', [
            'alert' => $safetyEvent,
            'student' => $student,
            'contact' => $contact,
            'steps' => config('safespace.emergency_contact.protocol_steps', []),
        ]);
    }
}
