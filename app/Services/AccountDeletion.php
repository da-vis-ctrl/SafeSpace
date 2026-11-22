<?php

namespace App\Services;

use App\Models\ChatMessage;
use App\Models\Comment;
use App\Models\Conversation;
use App\Models\Post;
use App\Models\WellnessEvent;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Permanently removes a student and everything that belongs to them.
 * Most of it goes through the cascade rules set up in the Milestone 2 migrations.
 *
 * NEEDS CONFIRMATION (ethics office): whether consent records must be kept after
 * deletion. Currently they are deleted with the account.
 */
class AccountDeletion
{
    public function delete(User $user): void
    {
        DB::transaction(function () use ($user) {
            // Reports by OTHER students about this student's posts and comments would
            // point at nothing once those are gone, so remove them first.
            $postIds = $user->posts()->pluck('id');
            $commentIds = Comment::where('user_id', $user->id)
                ->orWhereIn('post_id', $postIds) // comments on this student's posts go too
                ->pluck('id');

            Report::where(function ($q) use ($postIds) {
                $q->where('reportable_type', (new Post)->getMorphClass())->whereIn('reportable_id', $postIds);
            })->orWhere(function ($q) use ($commentIds) {
                $q->where('reportable_type', (new Comment)->getMorphClass())->whereIn('reportable_id', $commentIds);
            })->orWhere(function ($q) use ($user) {
                // Reports about messages in this person's chats (the chats are deleted with them).
                $conversationIds = Conversation::where('student_id', $user->id)->orWhere('supporter_id', $user->id)->pluck('id');
                $q->where('reportable_type', (new ChatMessage)->getMorphClass())
                    ->whereIn('reportable_id', ChatMessage::whereIn('conversation_id', $conversationIds)->pluck('id'));
            })->delete();

            // Events this student posted go with them, including their posters.
            WellnessEvent::where('organiser_id', $user->id)->where('is_community', true)->get()->each(function (WellnessEvent $event) {
                $event->reports()->delete();
                $event->delete();
            });

            // Sign out every device.
            DB::table('sessions')->where('user_id', $user->id)->delete();

            // Cascades remove identity, consents, recovery codes, moods, journals,
            // posts, comments, reactions, reports made, counselling requests, safety events,
            // peer applications, supporter profile, chats and chat messages.
            $user->delete();
        });
    }
}