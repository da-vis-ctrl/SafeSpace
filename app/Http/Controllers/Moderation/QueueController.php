<?php

namespace App\Http\Controllers\Moderation;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ChatMessage;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Models\WellnessEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The moderation queue: reported posts, replies, chat messages and student-posted events.
 * PRIVACY: moderators see the reported item only. No journals, moods, counselling content or whole chats.
 */
class QueueController extends Controller
{
    public function index(): View
    {
        $open = Report::open()->with(['reportable', 'reporter:id,alias'])->oldest()->get();

        // One row per reported item, with every reason given for it.
        $items = $open->groupBy(fn (Report $r) => $r->reportable_type . ':' . $r->reportable_id)
            ->map(fn ($reports) => ['item' => $reports->first()->reportable, 'type' => $reports->first()->reportable_type, 'reports' => $reports])
            ->filter(fn ($row) => $row['item'] !== null)
            ->sortByDesc(fn ($row) => $row['reports']->count())
            ->values();

        $hidden = Post::where('status', 'hidden')->with('room:id,name,slug')->latest('updated_at')->limit(10)->get();

        return view('moderation.queue', ['items' => $items, 'hidden' => $hidden]);
    }

    public function decide(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['post', 'comment', 'chat_message', 'event'])],
            'item' => ['required', 'string', 'max:26'],
            'decision' => ['required', Rule::in(['hide', 'dismiss'])],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $class = ['post' => Post::class, 'comment' => Comment::class, 'chat_message' => ChatMessage::class, 'event' => WellnessEvent::class][$data['type']];
        $item = $class::where('public_id', $data['item'])->firstOrFail();
        $me = $request->user();

        if ($data['decision'] === 'hide') {
            if ($item instanceof WellnessEvent) {
                // Taken down: the poster sees it as turned down, with the reason.
                $item->forceFill(['approval' => 'rejected', 'reviewed_by' => $me->id, 'reviewed_at' => now(), 'review_note' => $data['note'] ?? 'Removed after a report'])->save();
            } elseif ($item instanceof ChatMessage) {
                $item->forceFill(['is_removed' => true, 'body' => '[removed]'])->save();   // the text is wiped
            } else {
                $item->forceFill(['status' => 'hidden'])->save();
            }
            AuditLog::record($me, strtoupper($data['type']) . '_HIDDEN', $item, $data['note'] ?? 'Reported content');
        } else {
            AuditLog::record($me, 'REPORT_DISMISSED', $item, $data['note'] ?? null);
        }

        Report::where('reportable_type', $data['type'])->where('reportable_id', $item->getKey())->open()
            ->update([
                'status' => $data['decision'] === 'hide' ? 'actioned' : 'dismissed',
                'reviewed_by' => $me->id,
                'reviewed_at' => now(),
            ]);

        return redirect()->route('moderation.home')->with('status', $data['decision'] === 'hide' ? 'Hidden. The author can still see it, marked as hidden.' : 'Dismissed.');
    }

    public function restore(Request $request, Post $post): RedirectResponse
    {
        abort_unless($post->status === 'hidden', 409);
        $post->forceFill(['status' => 'visible'])->save();
        AuditLog::record($request->user(), 'POST_RESTORED', $post);

        return redirect()->route('moderation.home')->with('status', 'The post is visible again.');
    }
}
