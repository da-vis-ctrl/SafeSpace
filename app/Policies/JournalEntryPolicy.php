<?php

namespace App\Policies;

use App\Models\JournalEntry;
use App\Models\User;

/**
 * PRIVATE: journals belong to their owner ONLY.
 * No role is an exception: not moderators, not admins, not counsellors.
 */
class JournalEntryPolicy
{
    public function view(User $user, JournalEntry $entry): bool
    {
        return $user->id === (int) $entry->user_id;
    }

    public function update(User $user, JournalEntry $entry): bool
    {
        return $user->id === (int) $entry->user_id;
    }

    public function delete(User $user, JournalEntry $entry): bool
    {
        return $user->id === (int) $entry->user_id;
    }
}