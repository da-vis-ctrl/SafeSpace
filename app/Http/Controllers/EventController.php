<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Campus;
use App\Models\WellnessEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Students browse upcoming wellness events and say they're interested. */
class EventController extends Controller
{
    public function index(Request $request): View
    {
        $me = $request->user();
        $request->validate(['category' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(config('safespace.event_categories')))]]);
        $campusFilter = $request->query('campus', $me->campus_id ? 'mine' : 'all');
        $category = $request->query('category');

        $events = WellnessEvent::upcoming()
            ->with('campus:id,name')
            ->withCount('interestedUsers')
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($campusFilter === 'mine' && $me->campus_id, fn ($q) => $q->where(fn ($q) => $q->where('campus_id', $me->campus_id)->orWhereNull('campus_id')))
            ->get();

        $mine = $me->belongsToMany(WellnessEvent::class, 'event_interests')->pluck('wellness_events.id')->all();

        return view('events.index', [
            'events' => $events,
            'category' => $category,
            'categories' => config('safespace.event_categories'),
            'interested' => $mine,
            'campusFilter' => $campusFilter,
            'myCampus' => $me->campus_id ? Campus::find($me->campus_id) : null,
        ]);
    }

    public function show(Request $request, WellnessEvent $wellnessEvent): View
    {
        abort_unless($wellnessEvent->isVisible(), 404);

        return view('events.show', [
            'event' => $wellnessEvent->loadCount('interestedUsers')->load(['campus:id,name', 'organiser:id,alias']),
            'isInterested' => $wellnessEvent->interestedUsers()->whereKey($request->user()->id)->exists(),
        ]);
    }

    /**
     * The poster picture. Served through here (not a public link) so a poster waiting for approval can only be
     * seen by the student who posted it and by the people who review events.
     */
    public function poster(Request $request, WellnessEvent $wellnessEvent): Response
    {
        $me = $request->user();
        $mayView = $wellnessEvent->isVisible()
            || (int) $wellnessEvent->organiser_id === $me->id
            || $me->hasRole(Role::Moderator, Role::Admin, Role::Counsellor);

        abort_unless($mayView && $wellnessEvent->hasPoster() && Storage::disk('local')->exists($wellnessEvent->poster_path), 404);

        return response(Storage::disk('local')->get($wellnessEvent->poster_path), 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /** Toggle "I'm interested". Only the count is ever shown to anyone. */
    public function interest(Request $request, WellnessEvent $wellnessEvent): RedirectResponse
    {
        abort_unless($wellnessEvent->isVisible(), 404);

        $result = $wellnessEvent->interestedUsers()->toggle($request->user()->id);

        return back()->with('status', $result['attached'] ? "You're marked as interested. Only the number of interested students is shown." : 'You are no longer marked as interested.');
    }

    /** "Add to my calendar": a standard .ics file that works with phone and computer calendars. */
    public function calendar(WellnessEvent $wellnessEvent): Response
    {
        abort_unless($wellnessEvent->isVisible(), 404);

        $escape = fn (?string $text) => str_replace(["\\", ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], (string) $text);
        $stamp = fn ($date) => $date->clone()->utc()->format('Ymd\THis\Z');
        $ends = $wellnessEvent->ends_at ?? $wellnessEvent->starts_at->clone()->addHour();

        $ics = implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//SafeSpace//Wellness events//EN',
            'BEGIN:VEVENT',
            'UID:' . $wellnessEvent->public_id . '@safespace',
            'DTSTAMP:' . $stamp(now()),
            'DTSTART:' . $stamp($wellnessEvent->starts_at),
            'DTEND:' . $stamp($ends),
            'SUMMARY:' . $escape($wellnessEvent->title),
            'LOCATION:' . $escape($wellnessEvent->location),
            'DESCRIPTION:' . $escape($wellnessEvent->description),
            'END:VEVENT',
            'END:VCALENDAR',
        ]) . "\r\n";

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="safespace-event.ics"',
        ]);
    }
}
