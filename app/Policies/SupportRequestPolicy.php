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
 * and what it shows, depends on the counselling office's workflow
 * (config safespace.support_request.show_unassigned_queue).
 */
class SupportRequestPolicy
{
    public function view(User $user, SupportRequest $supportRequest): bool
    {
        return $this->isStudent($user, $supportRequest) || $this->isAssignedCounsellor($user, $supportRequest);
    }

    /** Both sides can write while the request is still open. */
    public function message(User $user, SupportRequest $supportRequest): bool
    {
        return $this->view($user, $supportRequest) && $supportRequest->isOpen();
    }

    public function cancel(User $user, SupportRequest $supportRequest): bool
    {
        return $this->isStudent($user, $supportRequest) && $supportRequest->isOpen();
    }

    /** Taking an unassigned request: counsellors only. */
    public function claim(User $user, SupportRequest $supportRequest): bool
    {
        return $user->hasRole(Role::Counsellor)
            && $supportRequest->counsellor_id === null
            && $supportRequest->isOpen();
    }

    /** Changing the status or booking a session: the assigned counsellor only. */
    public function manage(User $user, SupportRequest $supportRequest): bool
    {
        return $this->isAssignedCounsellor($user, $supportRequest);
    }

    private function isStudent(User $user, SupportRequest $supportRequest): bool
    {
        return $user->id === (int) $supportRequest->student_id;
    }

    private function isAssignedCounsellor(User $user, SupportRequest $supportRequest): bool
    {
        return $user->hasRole(Role::Counsellor) && $user->id === (int) $supportRequest->counsellor_id;
    }
}
