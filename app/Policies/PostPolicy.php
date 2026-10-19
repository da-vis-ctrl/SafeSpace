<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    /** Visible posts: any logged-in user. Hidden or removed: only the author and moderators. */
    public function view(User $user, Post $post): bool
    {
        if ($post->status === 'visible') {
            return true;
        }

        return $this->isAuthor($user, $post) || $user->hasRole(Role::Moderator);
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