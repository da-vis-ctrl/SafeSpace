<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Campus;
use App\Models\WellnessEvent;
use App\Support\ContactInfoFilter;
use App\Support\PosterStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Students post their own events (a study group, a sports day, a club talk), with an optional poster.
 *
 * SAFETY: nothing a student posts is public until a moderator approves it.
 * PRIVACY: the event shows the poster's ALIAS only. Contact details are refused, like in chats.
 */
class CommunityEventController extends Controller
{
    public function create(): View
    {
        return view('events.submit', [
            'campuses' => Campus::active()->get(),
            'canUsePosters' => PosterStore::available(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $me = $request->user();
        $maxKb = (int) config('safespace.events.poster_max_kb', 4096);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:3000'],
            'category' => ['required', Rule::in(array_keys(config('safespace.event_categories')))],
            'location' => ['required', 'string', 'max:150'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'campus_id' => ['nullable', Rule::exists('campuses', 'id')],
            'poster' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', "max:$maxKb"],
            'poster_alt' => ['nullable', 'required_with:poster', 'string', 'max:160'],
            'contact_phone' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9][0-9\s-]{7,18}$/'],
            'contact_name' => ['nullable', 'required_with:contact_phone', 'string', 'max:60'],
            'contact_shared' => [Rule::when($request->filled('contact_phone'), ['accepted'], ['nullable'])],
        ], [
            'starts_at.after' => 'Choose a start time in the future.',
            'ends_at.after' => 'The end time must be after the start time.',
            'contact_phone.regex' => 'Enter a phone number using digits only (you can start with +254 or 07).',
            'contact_name.required_with' => 'Say whose number it is, for example the club or office name.',
            'contact_shared.accepted' => 'Please tick the box to confirm this is a club, office or shared number and not your own.',
            'poster.mimes' => 'The poster must be a JPG, PNG or WebP picture.',
            'poster.max' => 'The poster is too big. Please use a picture under ' . round($maxKb / 1024) . ' MB.',
            'poster_alt.required_with' => 'Describe the poster in a few words, for people who use a screen reader.',
        ]);

        // PRIVACY: no phone numbers, emails, links or social handles in what everyone can read.
        foreach (['title', 'description', 'location', 'poster_alt', 'contact_name'] as $field) {
            if ($found = ContactInfoFilter::find((string) ($data[$field] ?? ''))) {
                throw ValidationException::withMessages([$field => "Please take out {$found}. To keep everyone safe, events on SafeSpace can't include contact details."]);
            }
        }

        $waiting = WellnessEvent::where('organiser_id', $me->id)->where('approval', 'pending')->count();
        if ($waiting >= (int) config('safespace.events.max_pending_per_student', 3)) {
            throw ValidationException::withMessages(['title' => 'You already have ' . $waiting . ' events waiting for a moderator. Please wait for them to be reviewed first.']);
        }

        $posterPath = $request->file('poster') ? PosterStore::store($request->file('poster')) : null;

        try {
            $event = new WellnessEvent(collect($data)->only(['title', 'description', 'category', 'location', 'starts_at', 'ends_at', 'campus_id', 'contact_phone', 'contact_name'])->all());
            $event->forceFill([
                'organiser_id' => $me->id,
                'is_community' => true,
                'is_published' => true,
                'approval' => 'pending',
                'poster_path' => $posterPath,
                'poster_alt' => $posterPath ? $data['poster_alt'] : null,
            ])->save();
        } catch (\Throwable $e) {
            PosterStore::delete($posterPath);
            throw $e;
        }

        AuditLog::record($me, 'EVENT_SUBMITTED', $event);

        return redirect()->route('events.mine')->with('status', 'Thank you. A moderator will look at your event before it appears for other students.');
    }

    /** The student's own submissions and what happened to each. */
    public function mine(Request $request): View
    {
        return view('events.mine', [
            'events' => WellnessEvent::where('organiser_id', $request->user()->id)->where('is_community', true)
                ->withCount('interestedUsers')->latest('created_at')->get(),
        ]);
    }

    /** Take your own event down (pending, approved or rejected). */
    public function withdraw(Request $request, WellnessEvent $wellnessEvent): RedirectResponse
    {
        abort_unless($wellnessEvent->is_community && (int) $wellnessEvent->organiser_id === $request->user()->id, 404);

        AuditLog::record($request->user(), 'EVENT_WITHDRAWN', $wellnessEvent);
        $wellnessEvent->reports()->delete();
        $wellnessEvent->delete();

        return redirect()->route('events.mine')->with('status', 'Your event has been removed.');
    }
}
