<?php

namespace App\Policies;

use App\Models\ClearanceRequest;
use App\Models\User;

class ClearanceRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('requests.view_all');
    }

    /**
     * HR and admins see every request; a reporting manager sees the ones
     * assigned to them once submitted. Department users gain access in T12.
     */
    public function view(User $user, ClearanceRequest $request): bool
    {
        if ($user->can('requests.view_all')) {
            return true;
        }

        return $user->can('requests.view_assigned')
            && $request->reporting_manager_id === $user->id
            && ! $request->isDraft();
    }

    public function create(User $user): bool
    {
        return $user->can('requests.create');
    }

    public function update(User $user, ClearanceRequest $request): bool
    {
        return $user->can('requests.create') && $request->isDraft();
    }

    public function submit(User $user, ClearanceRequest $request): bool
    {
        return $user->can('requests.submit') && $request->isDraft();
    }
}
