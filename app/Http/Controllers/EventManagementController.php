<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Campus;
use App\Models\WellnessEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Counsellors and admins add and update wellness events. */
class EventManagementController extends Controller
{
    public function index(): View
    {
        return view('events.manage', [
            'events' => WellnessEvent::with('campus:id,name')->withCount('interestedUsers')->latest('starts_at')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('events.form', ['event' => new WellnessEvent(['is_published' => true, 'category' => 'workshop']), 'campuses' => Campus::active()->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $event = new WellnessEvent($this->validated($request));
        $event->organiser()->associate($request->user());
        $event->save();
        AuditLog::record($request->user(), 'EVENT_CREATED', $event);

        return redirect()->route('events.manage')->with('status', 'The event has been added.');
    }

    public function edit(WellnessEvent $wellnessEvent): View
    {
        return view('events.form', ['event' => $wellnessEvent, 'campuses' => Campus::active()->get()]);
    }

    public function update(Request $request, WellnessEvent $wellnessEvent): RedirectResponse
    {
        $wellnessEvent->update($this->validated($request));
        AuditLog::record($request->user(), 'EVENT_UPDATED', $wellnessEvent);

        return redirect()->route('events.manage')->with('status', 'The event has been updated.');
    }

    public function destroy(Request $request, WellnessEvent $wellnessEvent): RedirectResponse
    {
        AuditLog::record($request->user(), 'EVENT_DELETED', $wellnessEvent);
        $wellnessEvent->delete();

        return redirect()->route('events.manage')->with('status', 'The event has been deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:3000'],
            'category' => ['required', Rule::in(array_keys(config('safespace.event_categories')))],
            'location' => ['required', 'string', 'max:150'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'campus_id' => ['nullable', Rule::exists('campuses', 'id')],
            'is_published' => ['nullable', 'boolean'],
            'contact_phone' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9][0-9\s-]{7,18}$/'],
            'contact_name' => ['nullable', 'string', 'max:60'],
        ], [
            'ends_at.after' => 'The end time must be after the start time.',
            'contact_phone.regex' => 'Enter a phone number using digits only (you can start with +254 or 07).',
        ]);

        $data['is_published'] = $request->boolean('is_published');

        return $data;
    }
}
