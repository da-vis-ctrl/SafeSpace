<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

/** PRIVATE: only the two people in a chat. No staff role is an exception. */
class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->involves($user);
    }

    public function send(User $user, Conversation $conversation): bool
    {
        return $conversation->involves($user) && $conversation->isOpen();
    }

    public function end(User $user, Conversation $conversation): bool
    {
        return $conversation->involves($user) && $conversation->isOpen();
    }

    /** Only the student can block, and only the person they're talking to. */
    public function block(User $user, Conversation $conversation): bool
    {
        return (int) $conversation->student_id === $user->id && ! $conversation->blocked_by_student;
    }
}
