<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\SupporterProfile;
use App\Services\SafetyScreener;
use App\Support\ContactInfoFilter;
use App\Support\StudentArea;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * One-to-one chats with peer supporters and mentors.
 * Safeguards: the student always starts; either side can end; the student can block;
 * contact details can't be shared; messages are safety-checked and a counsellor is alerted
 * when a message may mean someone is at risk.
 */
class ChatController extends Controller
{
    public function index(Request $request): View
    {
        $me = $request->user();

        $conversations = Conversation::query()
            ->where(fn (Builder $q) => $q->where('student_id', $me->id)->orWhere('supporter_id', $me->id))
            ->with(['student:id,alias,role', 'supporter:id,alias,role', 'supporter.supporterProfile:id,user_id,display_name,kind'])
            ->orderByRaw("case status when 'open' then 0 else 1 end")
            ->latest('last_message_at')
            ->latest()
            ->get();

        return view('chats.index', ['conversations' => $conversations]);
    }

    /** "Ask to talk": only a student (or peer supporter) can start a chat, never the supporter. */
    public function start(Request $request, SupporterProfile $supporterProfile): RedirectResponse
    {
        $me = $request->user();
        abort_unless(StudentArea::allows($me), 403);
        abort_unless($supporterProfile->canTakeChats(), 404);
        abort_if((int) $supporterProfile->user_id === $me->id, 422, "You can't start a chat with yourself.");

        $previous = Conversation::where('student_id', $me->id)->where('supporter_id', $supporterProfile->user_id);

        if ((clone $previous)->where('blocked_by_student', true)->exists()) {
            return back()->with('status', 'You blocked this person earlier, so a new chat can\'t be started.');
        }

        if ($open = (clone $previous)->where('status', 'open')->first()) {
            return redirect()->route('chats.show', $open);
        }

        $limit = (int) config('safespace.chat.max_open_per_student', 5);
        if (Conversation::where('student_id', $me->id)->where('status', 'open')->count() >= $limit) {
            return back()->with('status', "You can have up to {$limit} open chats. End one you no longer need to start another.");
        }

        $conversation = new Conversation();
        $conversation->student()->associate($me);
        $conversation->supporter()->associate($supporterProfile->user);
        $conversation->save();

        return redirect()->route('chats.show', $conversation);
    }

    public function show(Request $request, Conversation $conversation): View|Response
    {
        $me = $request->user();
        abort_unless($me->can('view', $conversation), 404);

        $conversation->load(['student:id,alias,role', 'supporter:id,alias,role', 'supporter.supporterProfile', 'messages.sender:id,alias']);

        // Mark as read for whoever is looking.
        $conversation->forceFill([
            (int) $conversation->student_id === $me->id ? 'student_read_at' : 'supporter_read_at' => now(),
        ])->saveQuietly();

        $data = ['conversation' => $conversation, 'me' => $me];

        // The page checks for new messages every few seconds and asks only for the message list.
        if ($request->boolean('fragment')) {
            return response()->view('chats.partials.messages', $data)->header('Cache-Control', 'no-store');
        }

        return view('chats.show', $data);
    }

    public function send(Request $request, Conversation $conversation, SafetyScreener $screener): RedirectResponse
    {
        $me = $request->user();
        abort_unless($me->can('view', $conversation), 404);
        abort_unless($me->can('send', $conversation), 403);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000', function (string $attribute, mixed $value, \Closure $fail) {
                if ($found = ContactInfoFilter::find((string) $value)) {
                    $fail("For everyone's safety, chats can't include {$found}. Keep talking here, or ask a counsellor if you need more support.");
                }
            }],
        ], [
            'body.required' => 'Write a message before sending.',
            'body.max' => 'Messages can be up to 2,000 characters.',
        ]);

        $message = new ChatMessage($data);
        $message->conversation()->associate($conversation);
        $message->sender()->associate($me);

        $check = $screener->assess($message->body);
        $message->risk_level = $check['level']->value;
        $message->save();

        $conversation->forceFill([
            'last_message_at' => now(),
            (int) $conversation->student_id === $me->id ? 'student_read_at' : 'supporter_read_at' => now(),
        ])->save();

        $flagged = $screener->flag($me, $message, $check['level'], $check['score']);

        return redirect()->to(route('chats.show', $conversation) . '#latest')
            ->with($flagged ? 'safety_held' : 'sent', true);
    }

    public function end(Request $request, Conversation $conversation): RedirectResponse
    {
        $me = $request->user();
        abort_unless($me->can('view', $conversation), 404);
        abort_unless($me->can('end', $conversation), 403);

        $conversation->forceFill(['status' => 'ended', 'ended_by' => $me->id, 'ended_at' => now()])->save();

        return redirect()->route('chats.show', $conversation)->with('status', 'This chat has ended. Thank you for looking after each other.');
    }

    public function block(Request $request, Conversation $conversation): RedirectResponse
    {
        $me = $request->user();
        abort_unless($me->can('view', $conversation), 404);
        abort_unless($me->can('block', $conversation), 403);

        $conversation->forceFill([
            'status' => 'ended',
            'blocked_by_student' => true,
            'ended_by' => $me->id,
            'ended_at' => $conversation->ended_at ?? now(),
        ])->save();

        return redirect()->route('chats.index')->with('status', 'Blocked. They can\'t message you, and you won\'t be matched again. You can report anything that worried you from the chat page.');
    }
}
