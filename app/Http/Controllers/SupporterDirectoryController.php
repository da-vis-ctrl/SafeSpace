<?php

namespace App\Http\Controllers;

use App\Models\SupporterProfile;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Verified peer supporters and mentors that students can ask to talk to. */
class SupporterDirectoryController extends Controller
{
    public function index(Request $request): View
    {
        $topics = config('safespace.supporter_topics');
        $request->validate(['topic' => ['nullable', Rule::in(array_keys($topics))]]);
        $topic = $request->query('topic');

        $profiles = SupporterProfile::listed()
            ->with('user:id,alias,role,status')
            ->when($topic, fn ($query) => $query->whereJsonContains('topics', $topic))
            ->orderByDesc('accepting_chats')
            ->latest('verified_at')
            ->get();

        return view('supporters.index', ['profiles' => $profiles, 'topics' => $topics, 'topic' => $topic]);
    }

    public function show(SupporterProfile $supporterProfile): View
    {
        abort_unless(SupporterProfile::listed()->whereKey($supporterProfile->id)->exists(), 404);

        return view('supporters.show', [
            'profile' => $supporterProfile->load(['user:id,alias,role,status', 'verifier:id,alias']),
            'topics' => config('safespace.supporter_topics'),
        ]);
    }
}
