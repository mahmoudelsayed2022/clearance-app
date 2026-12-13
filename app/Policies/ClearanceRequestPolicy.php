<?php

namespace App\Policies;

use App\Enums\RequestStatus;
use App\Enums\TaskStatus;
use App\Models\ClearanceRequest;
use App\Models\User;

class ClearanceRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('requests.view_all');
    }

    /**
     * HR and admins see every request. A manager sees submitted requests sent
     * to them or belonging to a department they manage. Department users
     * gain access in T12.
     */
    public function view(User $user, ClearanceRequest $request): bool
    {
        if ($user->can('requests.view_all')) {
            return true;
        }

        if ($request->isDraft() || ! $user->can('requests.view_assigned')) {
            return false;
        }

        if ($request->reporting_manager_id === $user->id || $request->employeeDepartment?->manager_id === $user->id) {
            return true;
        }

        // Department users: once their department's turn has come.
        return $user->can('tasks.process') && $request->tasks()
            ->where('status', '!=', TaskStatus::Pending->value)
            ->whereHas('assignees', fn ($q) => $q->whereKey($user->getKey()))
            ->exists();
    }

    /**
     * Only the manager the request was sent to, while it waits for them.
     */
    public function decide(User $user, ClearanceRequest $request): bool
    {
        return $user->can('manager.decide')
            && $request->reporting_manager_id === $user->id
            && $request->status === RequestStatus::PendingManagerApproval;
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

    /**
     * The printable clearance report: HR and administrators.
     */
    public function print(User $user, ClearanceRequest $request): bool
    {
        return $user->can('requests.view_all');
    }

    /**
     * Permanent deletion: administrators only.
     */
    public function delete(User $user, ClearanceRequest $request): bool
    {
        return $user->can('requests.delete');
    }

    public function deleteAll(User $user): bool
    {
        return $user->can('requests.delete');
    }

    /**
     * HR and admins may stop a request that has not reached a final status.
     */
    public function cancel(User $user, ClearanceRequest $request): bool
    {
        return $user->can('requests.cancel') && ! $request->status->isFinal();
    }
}
