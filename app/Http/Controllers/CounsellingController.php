<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupportRequest;
use App\Models\AuditLog;
use App\Models\SupportRequest;
use App\Models\SupportRequestMessage;
use App\Services\SafetyScreener;
use App\Support\StudentArea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The student's side of counselling requests.
 * CONFIDENTIAL: only the student and the assigned counsellor ever see a request (SupportRequestPolicy).
 */
class CounsellingController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(StudentArea::allows($request->user()), 403);

        $requests = SupportRequest::query()
            ->where('student_id', $request->user()->id)
            ->with('counsellor:id,alias')
            ->latest()
            ->get();

        return view('counselling.index', ['requests' => $requests]);
    }

    public function create(Request $request): View
    {
        abort_unless(StudentArea::allows($request->user()), 403);

        return view('counselling.create', [
            'topics' => config('safespace.support_request.topics'),
            'modes' => config('safespace.support_request.modes'),
        ]);
    }

    public function store(StoreSupportRequest $request, SafetyScreener $screener): RedirectResponse
    {
        $me = $request->user();

        $supportRequest = new SupportRequest($request->validated());
        $supportRequest->student()->associate($me);
        $supportRequest->campus_id = $me->campus_id;   // routes to the right campus, if the student chose one

        // The safety check only decides how urgently it is routed. The request always reaches a counsellor.
        $check = $screener->assess($supportRequest->message);
        $supportRequest->risk_level = $check['level']->value;
        $supportRequest->priority = $check['level']->needsCounsellorReview() ? 'urgent' : 'normal';
        $supportRequest->save();

        $screener->flag($me, $supportRequest, $check['level'], $check['score']);

        return redirect()->route('counselling.show', $supportRequest)
            ->with('status', 'Your request has been sent. A counsellor will reply here.')
            ->with('safety_urgent', $supportRequest->priority === 'urgent');
    }

    public function show(Request $request, SupportRequest $supportRequest): View
    {
        abort_unless($request->user()->can('view', $supportRequest), 404);

        $supportRequest->load(['counsellor:id,alias', 'counsellor.counsellorProfile:id,user_id,display_name,title,office_note', 'messages.sender:id,alias,role']);

        // PRIVACY: the phone number a student gave for a phone session is for the booked counsellor only, and each look is recorded.
        $isAssigned = (int) $supportRequest->counsellor_id === $request->user()->id;
        if ($isAssigned && $supportRequest->session_phone && $supportRequest->isBookedSession()) {
            AuditLog::record($request->user(), 'SESSION_PHONE_VIEWED', $supportRequest->student, 'Phone session');
        }

        return view('counselling.show', [
            'supportRequest' => $supportRequest,
            'topics' => config('safespace.support_request.topics'),
            'modes' => config('safespace.support_request.modes'),
            'isCounsellor' => (int) $supportRequest->counsellor_id === $request->user()->id,
        ]);
    }

    /** A message from the student or the assigned counsellor. */
    public function message(Request $request, SupportRequest $supportRequest): RedirectResponse
    {
        $me = $request->user();
        abort_unless($me->can('view', $supportRequest), 404);
        abort_unless($me->can('message', $supportRequest), 403);

        $data = $request->validateWithBag('message', [
            'body' => ['required', 'string', 'max:3000'],
        ], [
            'body.required' => 'Write a message before sending.',
            'body.max' => 'Messages can be up to 3,000 characters.',
        ]);

        $message = new SupportRequestMessage($data);
        $message->supportRequest()->associate($supportRequest);
        $message->sender()->associate($me);
        $message->save();
        $supportRequest->touch();

        return redirect()->to(route('counselling.show', $supportRequest) . '#latest')
            ->with('status', 'Message sent.');
    }

    /** A calendar file for a booked session. It deliberately leaves out the video link: join from SafeSpace. */
    public function calendar(Request $request, SupportRequest $supportRequest): StreamedResponse
    {
        abort_unless($request->user()->can('view', $supportRequest) && $supportRequest->isBookedSession(), 404);

        $start = $supportRequest->scheduled_for->copy()->utc();
        $end = $supportRequest->endsAt()->utc();
        $lines = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//SafeSpace//Counselling//EN', 'CALSCALE:GREGORIAN', 'BEGIN:VEVENT',
            'UID:session-' . $supportRequest->public_id . '@safespace',
            'DTSTAMP:' . now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:' . $start->format('Ymd\THis\Z'),
            'DTEND:' . $end->format('Ymd\THis\Z'),
            'SUMMARY:Counselling session',
            'DESCRIPTION:Open SafeSpace to join or to message your counsellor.',
            'BEGIN:VALARM', 'TRIGGER:-PT30M', 'ACTION:DISPLAY', 'DESCRIPTION:Counselling session in 30 minutes', 'END:VALARM',
            'END:VEVENT', 'END:VCALENDAR',
        ];

        return response()->streamDownload(fn () => print(implode("
", $lines) . "
"), 'counselling-session.ics', ['Content-Type' => 'text/calendar; charset=UTF-8']);
    }

    public function cancel(Request $request, SupportRequest $supportRequest): RedirectResponse
    {
        $me = $request->user();
        abort_unless($me->can('view', $supportRequest), 404);
        abort_unless($me->can('cancel', $supportRequest), 403);

        $supportRequest->releaseSession();
        $supportRequest->forceFill(['status' => 'cancelled', 'closed_at' => now()])->save();
        AuditLog::record($me, 'COUNSELLING_REQUEST_CANCELLED', $supportRequest);

        return redirect()->route('counselling.show', $supportRequest)
            ->with('status', 'Your request has been cancelled. You can ask again any time.');
    }
}
