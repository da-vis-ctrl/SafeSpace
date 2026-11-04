<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Reaction;
use App\Support\StudentArea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Supportive reactions only (no dislikes). PRIVACY: only counts are shown, never who reacted. */
class ReactionController extends Controller
{
    public function toggle(Request $request, Post $post): RedirectResponse
    {
        $me = $request->user();
        abort_unless(StudentArea::allows($me), 403);
        abort_unless($post->status === 'visible' && $post->room?->is_active, 404);

        $data = $request->validate(['type' => ['required', Rule::in(array_keys(config('safespace.reaction_types')))]]);

        $existing = Reaction::where('post_id', $post->id)->where('user_id', $me->id)->where('type', $data['type'])->first();

        if ($existing) {
            $existing->delete();
        } else {
            $reaction = new Reaction(['type' => $data['type']]);
            $reaction->post()->associate($post);
            $reaction->user()->associate($me);
            $reaction->save();
        }

        return redirect()->to(route('posts.show', $post) . '#reactions');
    }
}
