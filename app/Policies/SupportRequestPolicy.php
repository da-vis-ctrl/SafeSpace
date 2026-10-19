<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\SupportRequest;
use App\Models\User;

/**
 * CONFIDENTIAL: a counselling request is seen only by the student who made it
 * and the counsellor ASSIGNED to it. Admins and moderators: never.
 *
 * NEEDS CONFIRMATION: whether counsellors see a queue of unassigned requests,
 * and what it shows, depends on the counselling office's workflow.
 */
class SupportRequestPolicy
{
    public function view(User $user, SupportRequest $supportRequest): bool
    {
        if ($user->id === (int) $supportRequest->student_id) {
            return true;
        }

        return $user->hasRole(Role::Counsellor)
            && $user->id === (int) $supportRequest->counsellor_id;
    }
}