<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePostRequest;
use App\Models\Post;
use App\Models\Room;
use App\Services\SafetyScreener;
use App\Support\StudentArea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PostController extends Controller
{
    /**
     * One post with its replies.
     * Hidden or held posts: only the author, moderators and (for flagged posts) counsellors.
     * Everyone else gets 404, so a hidden post looks exactly like one that never existed.
     */
    public function show(Request $request, Post $post): View
    {
        abort_unless($request->user()->can('view', $post), 404);

        $post->load(['room', 'author:id,alias,role', 'author.supporterProfile']);
        abort_unless($post->room->is_active, 404);

        $me = $request->user();

        // Visible replies, plus the reader's own hidden or held ones (so they know what happened).
        $comments = $post->comments()
            ->where(fn ($query) => $query->visible()->orWhere('user_id', $me->id))
            ->with('author:id,alias,role')
            ->oldest()
            ->get();

        // PRIVACY: counts only, plus which ones THIS reader gave (so they can undo them).
        $reactionCounts = $post->reactions()->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type');
        $myReactions = $post->reactions()->where('user_id', $me->id)->pluck('type')->all();

        return view('posts.show', [
            'post' => $post,
            'comments' => $comments,
            'reactionCounts' => $reactionCounts,
            'myReactions' => $myReactions,
            'canReply' => StudentArea::allows($me) && $me->can('reply', $post),
        ]);
    }

    public function create(Request $request, Room $room): View
    {
        abort_unless(StudentArea::allows($request->user()), 403);
        abort_unless($room->is_active, 404);

        return view('posts.create', ['room' => $room]);
    }

    public function store(StorePostRequest $request, Room $room, SafetyScreener $screener): RedirectResponse
    {
        abort_unless($room->is_active, 404);

        $post = new Post($request->validated());
        $post->room()->associate($room);
        $post->author()->associate($request->user());   // set by the server, never by the form

        $check = $screener->assess($post->title, $post->body);
        $post->risk_level = $check['level']->value;
        $post->status = $screener->shouldHold($check['level']) ? 'held' : 'visible';
        $post->save();

        $screener->flag($request->user(), $post, $check['level'], $check['score']);

        if ($post->status === 'held') {
            return redirect()->route('posts.show', $post)->with('safety_held', true);
        }

        return redirect()->route('posts.show', $post)->with('status', 'Your post is live. Thank you for sharing.');
    }

    public function destroy(Request $request, Post $post): RedirectResponse
    {
        abort_unless($request->user()->can('delete', $post), 404);

        $room = $post->room;
        $post->delete();   // replies and reactions go with it

        return redirect()->route('rooms.show', $room)->with('status', 'Your post has been deleted.');
    }
}
