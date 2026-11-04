<?php

namespace App\Policies;

use App\Enums\Role;
use App\Enums\SafetyLevel;
use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    /**
     * Visible posts: any logged-in user.
     * Hidden, removed or held posts: only the author and moderators, plus counsellors
     * when the safety check flagged the post for a person to look at.
     */
    public function view(User $user, Post $post): bool
    {
        if ($post->status === 'visible') {
            return true;
        }

        if ($this->isAuthor($user, $post) || $user->hasRole(Role::Moderator)) {
            return true;
        }

        return $user->hasRole(Role::Counsellor)
            && SafetyLevel::tryFrom((string) $post->risk_level)?->needsCounsellorReview();
    }

    /** Replies go only on visible posts. */
    public function reply(User $user, Post $post): bool
    {
        return $post->status === 'visible';
    }

    public function update(User $user, Post $post): bool
    {
        return $this->isAuthor($user, $post);
    }

    public function delete(User $user, Post $post): bool
    {
        return $this->isAuthor($user, $post);
    }

    /** Hiding posts is a moderator job. Admins manage accounts, not content. */
    public function moderate(User $user, Post $post): bool
    {
        return $user->hasRole(Role::Moderator);
    }

    private function isAuthor(User $user, Post $post): bool
    {
        return $user->id === (int) $post->user_id;
    }
}
