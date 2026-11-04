<?php

namespace App\Http\Controllers\Counsellor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SafetyEvent;
use Illuminate\View\View;

/**
 * PRIVACY: a counsellor sees ONLY the single flagged message (and who was in the chat),
 * never the rest of the conversation.
 */
class ChatAlertController extends Controller
{
    public function show(SafetyEvent $safetyEvent): View
    {
        abort_unless($safetyEvent->source_type === 'chat_message', 404);

        $message = $safetyEvent->source;
        abort_unless($message, 404);

        // Reading a private chat message is always recorded, and the sender can see it in Settings.
        AuditLog::record(request()->user(), 'CHAT_ALERT_VIEWED', $message);

        return view('counsellor.chat-alert', [
            'alert' => $safetyEvent,
            'message' => $message->load(['sender:id,alias,role', 'conversation.student:id,alias', 'conversation.supporter:id,alias']),
        ]);
    }
}
