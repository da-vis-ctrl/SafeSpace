<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\PeerApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Students apply to become peer supporters. Nobody can make themselves one:
 * a counsellor approves each application after the counselling office's training.
 */
class PeerApplicationController extends Controller
{
    public function show(Request $request): View
    {
        $me = $request->user();
        abort_unless($me->hasRole(Role::Student, Role::PeerSupporter), 403);

        return view('peer.apply', [
            'latest' => $me->peerApplications()->latest()->first(),
            'isPeer' => $me->hasRole(Role::PeerSupporter),
            'academyDone' => \App\Models\TrainingCompletion::modulesPassedBy($me),
            'academyTotal' => \App\Models\TrainingCompletion::moduleCount(),
            'academyRequired' => (bool) config('safespace.peer_training.required'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $me = $request->user();
        abort_unless($me->hasRole(Role::Student), 403);
        abort_if($me->peerApplications()->where('status', 'pending')->exists(), 409, 'You already have an application waiting.');

        if (config('safespace.peer_training.required') && ! \App\Models\TrainingCompletion::hasFinished($me)) {
            return redirect()->route('academy.index')->with('status', 'Please finish the peer supporter academy first. It takes about half an hour.');
        }

        $data = $request->validate([
            'motivation' => ['required', 'string', 'min:30', 'max:2000'],
            'experience' => ['nullable', 'string', 'max:2000'],
            'availability' => ['nullable', 'string', 'max:120'],
            'agree' => ['accepted'],
        ], [
            'motivation.required' => 'Tell us why you would like to support other students.',
            'motivation.min' => 'Please write a little more (at least 30 characters).',
            'agree.accepted' => 'Please confirm you have read the peer supporter commitments.',
        ]);

        $application = new PeerApplication($data);
        $application->user()->associate($me);
        $application->save();

        return redirect()->route('peer.apply')->with('status', 'Your application has been sent to the counselling team.');
    }

    public function withdraw(Request $request, PeerApplication $peerApplication): RedirectResponse
    {
        abort_unless((int) $peerApplication->user_id === $request->user()->id, 404);
        abort_unless($peerApplication->status === 'pending', 409);

        $peerApplication->forceFill(['status' => 'withdrawn'])->save();

        return redirect()->route('peer.apply')->with('status', 'Your application has been withdrawn.');
    }
}
