<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\SupporterProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Peer supporters and counsellors write their own profile. A counsellor then verifies it. */
class SupporterProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $me = $request->user();
        abort_unless($me->hasRole(Role::PeerSupporter, Role::Counsellor), 403);

        return view('supporters.edit', [
            'profile' => SupporterProfile::where('user_id', $me->id)->first() ?? new SupporterProfile(['kind' => $me->hasRole(Role::Counsellor) ? 'mentor' : 'peer', 'accepting_chats' => true]),
            'topics' => config('safespace.supporter_topics'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $me = $request->user();
        abort_unless($me->hasRole(Role::PeerSupporter, Role::Counsellor), 403);

        $data = $request->validate([
            'kind' => ['required', Rule::in(['peer', 'mentor'])],
            'share_name' => ['nullable', 'boolean'],
            'display_name' => ['nullable', 'required_if:share_name,1', 'string', 'max:80'],
            'headline' => ['required', 'string', 'max:120'],
            'story' => ['required', 'string', 'min:40', 'max:3000'],
            'credentials' => ['nullable', 'string', 'max:255'],
            'topics' => ['nullable', 'array'],
            'topics.*' => [Rule::in(array_keys(config('safespace.supporter_topics')))],
            'accepting_chats' => ['nullable', 'boolean'],
        ], [
            'display_name.required_if' => 'Type the name you want students to see, or untick the box.',
            'headline.required' => 'Write one line about how you can help.',
            'story.required' => 'Share a little of your story so students know who they are talking to.',
            'story.min' => 'Please write a little more (at least 40 characters).',
        ]);

        // Always read it fresh from the database (one profile per person).
        $profile = SupporterProfile::where('user_id', $me->id)->first() ?? new SupporterProfile();
        $before = [$profile->story, $profile->credentials, $profile->display_name, $profile->kind];

        $profile->fill([
            'kind' => $data['kind'],
            'display_name' => $request->boolean('share_name') ? $data['display_name'] : null,
            'headline' => $data['headline'],
            'story' => $data['story'],
            'credentials' => $data['credentials'] ?? null,
            'topics' => array_values($data['topics'] ?? []),
            'accepting_chats' => $request->boolean('accepting_chats'),
        ]);
        $profile->user()->associate($me);

        // Anything a counsellor checked must be checked again after it changes.
        $changed = $before !== [$profile->story, $profile->credentials, $profile->display_name, $profile->kind];
        if ($changed) {
            $profile->forceFill(['is_verified' => false, 'verified_by' => null, 'verified_at' => null]);
        }
        $profile->save();

        return redirect()->route('supporter-profile.edit')->with('status', $changed
            ? 'Saved. A counsellor will check your profile before students can see it.'
            : 'Saved.');
    }
}
