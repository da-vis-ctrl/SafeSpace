<?php

namespace App\Http\Controllers\Counsellor;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PeerApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** NEEDS CONFIRMATION: the counselling office decides the training and who approves. */
class PeerApplicationController extends Controller
{
    public function index(): View
    {
        return view('counsellor.applications', [
            'pending' => PeerApplication::where('status', 'pending')->with('user:id,alias,created_at')->oldest()->get(),
            'recent' => PeerApplication::whereIn('status', ['approved', 'declined'])->with(['user:id,alias', 'reviewer:id,alias'])->latest('reviewed_at')->limit(10)->get(),
        ]);
    }

    public function decide(Request $request, PeerApplication $peerApplication): RedirectResponse
    {
        abort_unless($peerApplication->status === 'pending', 409);

        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'decline'])],
            'trained' => ['exclude_unless:decision,approve', 'accepted'],
            'decision_note' => ['nullable', 'string', 'max:255'],
        ], [
            'trained.accepted' => 'Confirm the student has completed peer supporter training before approving.',
        ]);

        $me = $request->user();
        $approve = $data['decision'] === 'approve';

        DB::transaction(function () use ($peerApplication, $approve, $data, $me) {
            $peerApplication->forceFill([
                'status' => $approve ? 'approved' : 'declined',
                'reviewed_by' => $me->id,
                'reviewed_at' => now(),
                'decision_note' => $data['decision_note'] ?? null,
            ])->save();

            $applicant = $peerApplication->user;
            if ($approve && $applicant->hasRole(Role::Student)) {
                $applicant->forceFill(['role' => Role::PeerSupporter])->save();
                AuditLog::record($me, 'ROLE_CHANGED', $applicant, 'Student to peer supporter (application approved)');
            }

            AuditLog::record($me, $approve ? 'PEER_APPLICATION_APPROVED' : 'PEER_APPLICATION_DECLINED', $peerApplication);
        });

        return redirect()->route('counsellor.applications')
            ->with('status', $approve ? 'Approved. They are now a peer supporter and can set up their profile.' : 'The application has been declined.');
    }
}
