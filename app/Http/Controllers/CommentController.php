<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Post;
use App\Services\SafetyScreener;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(StoreCommentRequest $request, Post $post, SafetyScreener $screener): RedirectResponse
    {
        $me = $request->user();
        abort_unless($me->can('view', $post) && $post->room?->is_active, 404);
        abort_unless($me->can('reply', $post), 403);

        $comment = new Comment($request->validated());
        $comment->post()->associate($post);
        $comment->author()->associate($me);

        $check = $screener->assess($comment->body);
        $comment->risk_level = $check['level']->value;
        $comment->status = $screener->shouldHold($check['level']) ? 'held' : 'visible';
        $comment->save();

        $screener->flag($me, $comment, $check['level'], $check['score']);

        $redirect = redirect()->to(route('posts.show', $post) . '#reply-' . $comment->public_id);

        return $comment->status === 'held'
            ? $redirect->with('safety_held', true)
            : $redirect->with('status', 'Your reply has been posted.');
    }

    public function destroy(Request $request, Comment $comment): RedirectResponse
    {
        abort_unless($request->user()->can('delete', $comment), 404);

        $post = $comment->post;
        $comment->delete();

        return redirect()->route('posts.show', $post)->with('status', 'Your reply has been deleted.');
    }
}
