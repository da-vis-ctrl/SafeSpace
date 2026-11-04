<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    public function delete(User $user, Comment $comment): bool
    {
        return $user->id === (int) $comment->user_id;
    }

    public function moderate(User $user, Comment $comment): bool
    {
        return $user->hasRole(Role::Moderator);
    }
}
