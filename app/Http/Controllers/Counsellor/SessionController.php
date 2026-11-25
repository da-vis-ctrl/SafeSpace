<?php

namespace App\Http\Controllers\Counsellor;

use App\Http\Controllers\Controller;
use App\Models\SupportRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The counsellor's upcoming booked sessions. */
class SessionController extends Controller
{
    public function index(Request $request): View
    {
        return view('counsellor.sessions', [
            'sessions' => SupportRequest::where('counsellor_id', $request->user()->id)->where('status', 'scheduled')->whereNotNull('scheduled_for')
                ->with('student:id,alias')->orderBy('scheduled_for')->get(),
            'modeLabels' => \App\Http\Controllers\CounsellorDirectoryController::MODE_LABELS,
        ]);
    }
}
