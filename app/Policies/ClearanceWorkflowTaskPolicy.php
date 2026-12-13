<?php

namespace App\Policies;

use App\Enums\RequestStatus;
use App\Enums\TaskStatus;
use App\Models\ClearanceWorkflowTask;
use App\Models\User;

class ClearanceWorkflowTaskPolicy
{
    /**
     * Assigned department users see their task once it has started (never
     * before their turn). HR and admins see every task.
     */
    public function view(User $user, ClearanceWorkflowTask $task): bool
    {
        if ($user->can('requests.view_all')) {
            return true;
        }

        return $user->can('tasks.process')
            && $task->status !== TaskStatus::Pending
            && $task->isAssignedTo($user);
    }

    /**
     * Only an assigned user, only for the department whose turn it is.
     */
    public function process(User $user, ClearanceWorkflowTask $task): bool
    {
        $request = $task->request;

        return $user->can('tasks.process')
            && $task->isOpenForDepartment()
            && $request->status === RequestStatus::InDepartmentClearance
            && $request->current_task_id === $task->id
            && $task->isAssignedTo($user)
            && ! $this->alreadySignedOff($user, $task);
    }

    /** In "All assigned users" mode, a user who already signed off waits for the others. */
    private function alreadySignedOff(User $user, ClearanceWorkflowTask $task): bool
    {
        return $task->assignees()->whereKey($user->getKey())->wherePivotNotNull('approved_at')->exists();
    }
}
