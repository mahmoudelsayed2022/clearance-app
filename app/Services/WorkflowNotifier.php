<?php

namespace App\Services;

use App\Models\ClearanceIssueReview;
use App\Models\ClearanceRequest;
use App\Models\ClearanceWorkflowTask;
use App\Models\User;
use App\Notifications\WorkflowNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Who is told what at each workflow step. Notifications go out only after the
 * database transaction commits, and a mail failure (e.g. SMTP down) is logged
 * instead of breaking the workflow action the user just took.
 */
class WorkflowNotifier
{
    public function requestSubmitted(ClearanceRequest $request): void
    {
        $this->send($request->reportingManager, new WorkflowNotification(
            'approval_needed',
            "Approval needed: {$request->request_number}",
            "The clearance request for {$request->employee_name} is waiting for your approval as reporting manager.",
            route('requests.show', $request).'#decision',
            'Review and approve',
            $request,
        ));
    }

    public function managerRejected(ClearanceRequest $request): void
    {
        $this->send($request->creator, new WorkflowNotification(
            'manager_rejected',
            "Rejected by manager: {$request->request_number}",
            "{$request->reportingManager?->name} rejected the clearance request for {$request->employee_name}. Reason: {$request->manager_comment}",
            route('requests.show', $request),
            'Open the request',
            $request,
            actionRequired: false,
        ));
    }

    public function taskActivated(ClearanceWorkflowTask $task): void
    {
        $request = $task->request;

        $this->send($this->pendingAssignees($task), new WorkflowNotification(
            'task_ready',
            "Clearance needed from {$task->department_name}: {$request->request_number}",
            "It is now {$task->department_name}'s turn to clear the custody items of {$request->employee_name}.",
            route('tasks.show', $task),
            'Clear the items',
            $request,
        ));
    }

    public function issueRaised(ClearanceIssueReview $review): void
    {
        $task = $review->task;
        $request = $review->request;

        $this->send($this->usersWithPermission('issues.review'), new WorkflowNotification(
            'issue_raised',
            "Issue to review: {$request->request_number}",
            "{$task->department_name} reported Issue Found for {$request->employee_name}. The clearance is paused until HR resolves it or returns it.",
            route('issues.show', $review),
            'Review the issue',
            $request,
        ));
    }

    public function issueReturned(ClearanceIssueReview $review): void
    {
        $task = $review->task;
        $request = $review->request;

        $this->send($this->pendingAssignees($task), new WorkflowNotification(
            'issue_returned',
            "Returned for correction: {$request->request_number}",
            "HR returned {$task->department_name}'s clearance for {$request->employee_name}. HR's note: {$review->hr_comment}",
            route('tasks.show', $task),
            'Correct and resubmit',
            $request,
        ));
    }

    public function requestCompleted(ClearanceRequest $request): void
    {
        $recipients = $this->usersWithPermission('issues.review')->push($request->creator)->push($request->reportingManager)->filter()->unique('id');

        $this->send($recipients, new WorkflowNotification(
            'completed',
            "Clearance completed: {$request->request_number}",
            "Every department has cleared {$request->employee_name}. The clearance report is ready to print.",
            route('requests.print', $request),
            'Open the clearance report',
            $request,
            actionRequired: false,
        ));
    }

    /**
     * People who were expected to act on the request, and the requester.
     *
     * @param  Collection<int, User>  $waitingUsers
     */
    public function requestCancelled(ClearanceRequest $request, ?User $manager, Collection $waitingUsers): void
    {
        $recipients = collect($waitingUsers)->push($manager)->push($request->creator)
            ->filter()->reject(fn (User $u) => $u->id === $request->cancelled_by);

        $this->send($recipients, new WorkflowNotification(
            'cancelled',
            "Request cancelled: {$request->request_number}",
            "The clearance request for {$request->employee_name} was cancelled. Reason: {$request->cancel_reason}. No action is needed from you.",
            route('requests.show', $request),
            'View the request',
            $request,
            actionRequired: false,
        ));
    }

    /**
     * Assigned users who still have to act (in "All assigned users" mode, those not signed off).
     *
     * @return Collection<int, User>
     */
    private function pendingAssignees(ClearanceWorkflowTask $task): Collection
    {
        return $task->assignees()->wherePivotNull('approved_at')->get()->filter(fn (User $u) => $u->is_active);
    }

    /**
     * @return Collection<int, User>
     */
    private function usersWithPermission(string $permission): Collection
    {
        return User::query()->active()->permission($permission)->get();
    }

    /**
     * @param  User|Collection<int, User>|null  $recipients
     */
    private function send(User|Collection|null $recipients, WorkflowNotification $notification): void
    {
        $users = collect($recipients instanceof User ? [$recipients] : ($recipients ?? []))
            ->filter(fn ($u) => $u instanceof User && $u->is_active)
            ->unique('id')
            ->values();

        if ($users->isEmpty()) {
            return;
        }

        DB::afterCommit(function () use ($users, $notification) {
            foreach ($users as $user) {
                // In-app first, so it is kept even if the email fails.
                Notification::sendNow($user, $notification, ['database']);

                if (! in_array('mail', $notification->via($user), true)) {
                    continue;
                }

                try {
                    Notification::sendNow($user, $notification, ['mail']);
                } catch (Throwable $e) {
                    Log::warning("Email '{$notification->kind}' to {$user->email} failed: ".$e->getMessage());
                }
            }
        });
    }
}
