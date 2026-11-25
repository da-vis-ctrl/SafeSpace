<?php

namespace App\Http\Controllers\Settings;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ChatMessage;
use App\Models\Comment;
use App\Models\CounsellorQuestion;
use App\Models\PeerApplication;
use App\Models\Post;
use App\Models\SafetyEvent;
use App\Models\SupporterProfile;
use App\Models\SupportRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Who has seen or acted on my data": every audit record about this student or their
 * content, made by someone else. Staff are shown by role only, never by name or alias.
 */
class DataAccessController extends Controller
{
    /** Plain-language descriptions of audit actions. Anything not listed is shown generically. */
    private const ACTIONS = [
        'POST_HIDDEN' => 'hid one of your posts after it was reported',
        'COMMENT_HIDDEN' => 'hid one of your replies after it was reported',
        'CHAT_MESSAGE_HIDDEN' => 'hid one of your chat messages after it was reported',
        'REPORT_DISMISSED' => 'looked at a report about something you wrote and left it up',
        'POST_RESTORED' => 'restored one of your posts',
        'HELD_CONTENT_RELEASED' => 'checked something you wrote that the safety check held back, and shared it',
        'SAFETY_EVENT_ACKNOWLEDGED' => 'looked at a safety alert about something you wrote',
        'SAFETY_EVENT_CLOSED' => 'closed a safety alert about something you wrote',
        'CHAT_ALERT_VIEWED' => 'read one flagged message from a chat of yours (not the rest of the chat)',
        'COUNSELLING_REQUEST_CLAIMED' => 'took on your counselling request',
        'COUNSELLING_REQUEST_UPDATED' => 'updated your counselling request',
        'PEER_APPLICATION_APPROVED' => 'approved your peer supporter application',
        'PEER_APPLICATION_DECLINED' => 'declined your peer supporter application',
        'ROLE_CHANGED' => 'changed your account type',
        'SUPPORTER_PROFILE_VERIFIED' => 'checked and approved your supporter profile',
        'SUPPORTER_PROFILE_UNVERIFIED' => 'took the approval off your supporter profile',
        'SESSION_PHONE_VIEWED' => 'looked at the phone number you gave for a phone session',
        'EMERGENCY_CONTACT_VIEWED' => 'looked at the emergency contact you saved, after a high-risk safety alert',
        'QUESTION_ANSWERED' => 'answered your question on Ask a counsellor',
        'QUESTION_DECLINED' => 'read your question on Ask a counsellor and did not publish it',
    ];

    public function __invoke(Request $request): View
    {
        $me = $request->user();

        $mine = [
            'User' => [$me->id],
            'Post' => Post::where('user_id', $me->id)->pluck('id'),
            'Comment' => Comment::where('user_id', $me->id)->pluck('id'),
            'ChatMessage' => ChatMessage::where('sender_id', $me->id)->pluck('id'),
            'SupportRequest' => SupportRequest::where('student_id', $me->id)->pluck('id'),
            'SafetyEvent' => SafetyEvent::where('user_id', $me->id)->pluck('id'),
            'PeerApplication' => PeerApplication::where('user_id', $me->id)->pluck('id'),
            'SupporterProfile' => SupporterProfile::where('user_id', $me->id)->pluck('id'),
            'CounsellorQuestion' => CounsellorQuestion::where('user_id', $me->id)->pluck('id'),
        ];

        $records = AuditLog::query()
            ->where(function ($q) use ($mine) {
                foreach ($mine as $type => $ids) {
                    $q->orWhere(fn ($q) => $q->where('target_type', $type)->whereIn('target_id', $ids));
                }
            })
            ->where(fn ($q) => $q->whereNull('actor_id')->orWhere('actor_id', '!=', $me->id))
            ->with('actor:id,role')
            ->latest('created_at')
            ->limit(200)
            ->get()
            ->map(fn (AuditLog $log) => [
                'who' => $this->who($log),
                'what' => self::ACTIONS[$log->action] ?? 'took an action on your account or content',
                'when' => $log->created_at,
                // Moderation reasons are shown so students know why; other reasons stay internal.
                'why' => str_ends_with($log->action, '_HIDDEN') ? $log->reason : null,
            ]);

        return view('settings.data-access', ['records' => $records]);
    }

    private function who(AuditLog $log): string
    {
        return match ($log->actor?->role) {
            Role::Counsellor => 'A counsellor',
            Role::Moderator => 'A moderator',
            Role::Admin => 'An administrator',
            null => 'SafeSpace',
            default => 'A staff member',
        };
    }
}
