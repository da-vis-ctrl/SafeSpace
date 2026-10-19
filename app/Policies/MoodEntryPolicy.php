<?php

namespace App\Policies;

use App\Models\MoodEntry;
use App\Models\User;

/** PRIVATE: mood check-ins belong to their owner only, the same as journals. */
class MoodEntryPolicy
{
    public function view(User $user, MoodEntry $entry): bool
    {
        return $user->id === (int) $entry->user_id;
    }

    public function update(User $user, MoodEntry $entry): bool
    {
        return $user->id === (int) $entry->user_id;
    }

    public function delete(User $user, MoodEntry $entry): bool
    {
        return $user->id === (int) $entry->user_id;
    }
}