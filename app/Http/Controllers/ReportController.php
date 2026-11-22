<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Models\WellnessEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Reporting a post, reply, chat message or student-posted event to the moderators.
 * PRIVACY: the author is never told who reported them. For chats, a moderator sees ONLY the reported message.
 */
class ReportController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['post', 'comment', 'chat_message', 'event'])],
            'item' => ['required', 'string', 'max:26'],
            'reason' => ['required', Rule::in(array_keys(config('safespace.report_reasons')))],
            'details' => ['nullable', 'string', 'max:500'],
        ], [
            'reason.required' => 'Choose why you are reporting this.',
        ]);

        $me = $request->user();
        $item = $this->findReportable($data['type'], $data['item']);
        abort_unless($item && $this->canReport($me, $item), 404);

        $already = Report::where('reporter_id', $me->id)
            ->where('reportable_type', $item->getMorphClass())
            ->where('reportable_id', $item->getKey())
            ->exists();

        if (! $already) {
            $report = new Report(['reason' => $data['reason'], 'details' => $data['details'] ?? null]);
            $report->reporter()->associate($me);
            $report->reportable()->associate($item);
            $report->save();
        }

        return back()->with('status', $already
            ? 'You have already reported this. The moderators will look at it.'
            : 'Thank you. A moderator will look at it. The person won\'t be told who reported it.');
    }

    private function findReportable(string $type, string $publicId): ?Model
    {
        $class = ['post' => Post::class, 'comment' => Comment::class, 'chat_message' => ChatMessage::class, 'event' => WellnessEvent::class][$type];

        return $class::where('public_id', $publicId)->first();
    }

    /** You can only report what you can see, and never your own words. */
    private function canReport($me, Model $item): bool
    {
        return match (true) {
            $item instanceof Post => $item->status === 'visible' && (int) $item->user_id !== $me->id,
            $item instanceof Comment => $item->status === 'visible' && $item->post?->status === 'visible' && (int) $item->user_id !== $me->id,
            $item instanceof ChatMessage => $item->conversation?->involves($me) && (int) $item->sender_id !== $me->id && ! $item->is_removed,
            $item instanceof WellnessEvent => $item->is_community && $item->isVisible() && (int) $item->organiser_id !== $me->id,
            default => false,
        };
    }
}
