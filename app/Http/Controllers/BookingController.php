<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CounsellorProfile;
use App\Models\SupportRequest;
use App\Services\SafetyScreener;
use App\Services\SlotFinder;
use App\Support\StudentArea;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Books a counselling session. The session is stored as a counselling request already assigned to the chosen
 * counsellor, so the private chat, cancelling and the student's data export all work as they already do.
 * CONFIDENTIAL: the note and the phone number are encrypted and seen only by the booked counsellor.
 */
class BookingController extends Controller
{
    public function store(Request $request, CounsellorProfile $profile, SlotFinder $finder, SafetyScreener $screener): RedirectResponse
    {
        $me = $request->user();
        abort_unless(StudentArea::allows($me), 403);
        abort_unless($profile->is_listed && $profile->user?->role->value === 'counsellor', 404);

        $data = $request->validate([
            'slot' => ['required', 'date_format:Y-m-d\TH:i'],
            'topic' => ['required', Rule::in(array_keys(config('safespace.support_request.topics')))],
            'mode' => ['required', Rule::in(array_keys(CounsellorDirectoryController::MODE_LABELS))],
            'note' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'required_if:mode,phone', 'string', 'max:20', 'regex:/^\+?[0-9][0-9\s-]{7,18}$/'],
        ], [
            'slot.required' => 'Choose a time for your session.',
            'slot.date_format' => 'Choose one of the times shown.',
            'topic.required' => 'Choose what you would like to talk about.',
            'mode.required' => 'Choose how you would like to talk.',
            'phone.required_if' => 'Enter the number your counsellor should call.',
            'phone.regex' => 'Enter a phone number using digits only (you can start with +254 or 07).',
        ]);

        if (! $profile->offers($data['mode'])) {
            throw ValidationException::withMessages(['mode' => 'This counsellor doesn\'t offer that way of talking. Choose another.']);
        }

        if ($data['mode'] === 'online' && ! $profile->meeting_url) {
            throw ValidationException::withMessages(['mode' => 'This counsellor hasn\'t added a video link yet. Choose another way to talk.']);
        }

        $start = Carbon::createFromFormat('Y-m-d\TH:i', $data['slot']);

        $upcoming = SupportRequest::where('student_id', $me->id)->where('status', 'scheduled')->where('scheduled_for', '>', now())->count();
        if ($upcoming >= (int) config('safespace.booking.max_upcoming_per_student', 2)) {
            throw ValidationException::withMessages(['slot' => 'You already have ' . $upcoming . ' sessions booked. Please attend or cancel one before booking another.']);
        }

        $note = trim((string) ($data['note'] ?? ''));
        $check = $screener->assess($note);

        try {
            $session = DB::transaction(function () use ($me, $profile, $finder, $data, $start, $note, $check) {
                if (! $finder->isAvailable($profile, $start)) {
                    throw ValidationException::withMessages(['slot' => 'That time has just been taken. Please choose another.']);
                }

                $session = new SupportRequest(['topic' => $data['topic'], 'message' => $note !== '' ? $note : 'I booked a session.', 'preferred_mode' => $data['mode']]);
                $session->student()->associate($me);
                $session->forceFill([
                    'counsellor_id' => $profile->user_id,
                    'status' => 'scheduled',
                    'priority' => $check['level']->needsCounsellorReview() ? 'urgent' : 'normal',
                    'risk_level' => $check['level']->value,
                    'campus_id' => $me->campus_id,
                    'scheduled_for' => $start,
                    'duration_minutes' => $profile->session_minutes,
                    'booked_directly' => true,
                    'meeting_url' => $data['mode'] === 'online' ? $profile->meeting_url : null,
                    'session_phone' => $data['mode'] === 'phone' ? trim($data['phone']) : null,
                    'slot_key' => SlotFinder::key($profile->user_id, $start),
                ])->save();

                return $session;
            });
        } catch (QueryException $e) {
            // Two students clicked the same slot at the same moment: the database let only one through.
            throw ValidationException::withMessages(['slot' => 'That time has just been taken. Please choose another.']);
        }

        $screener->flag($me, $session, $check['level'], $check['score']);
        AuditLog::record($me, 'SESSION_BOOKED', $session);

        return redirect()->route('counselling.show', $session)->with('status', 'Your session is booked for ' . $start->format('l j M, g:i a') . '.');
    }
}
