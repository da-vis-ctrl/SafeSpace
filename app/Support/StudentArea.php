<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\User;

/**
 * Personal wellbeing features (mood check-ins, journal) are for students and
 * peer supporters only. Staff accounts are for work and do not get them.
 */
final class StudentArea
{
    public static function allows(?User $user): bool
    {
        return $user !== null
            && ($user->hasRole(Role::Student) || $user->hasRole(Role::PeerSupporter));
    }
}