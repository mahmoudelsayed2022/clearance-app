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
            'Approval needed: :number',
            'The clearance request for :employee is waiting for your approval as reporting manager.',
            $this->params($request),
            route('requests.show', $request).'#decision',
            'Review and approve',
            $request,
        ));
    }

    public function managerRejected(ClearanceRequest $request): void
    {
        $this->send($request->creator, new WorkflowNotification(
            'manager_rejected',
            'Rejected by manager: :number',
            ':manager rejected the clearance request for :employee. Reason: :reason',
            $this->params($request, ['manager' => $request->reportingManager?->name, 'reason' => $request->manager_comment]),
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
            'Clearance needed from :department: :number',
            'It is now the turn of :department to clear the custody items of :employee.',
            $this->params($request, ['department' => $task->department_name, 'department_ar' => $task->department_name_ar]),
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
            'Issue to review: :number',
            ':department reported Issue Found for :employee. The clearance is paused until HR resolves it or returns it.',
            $this->params($request, ['department' => $task->department_name, 'department_ar' => $task->department_name_ar]),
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
            'Returned for correction: :number',
            'HR returned the :department clearance for :employee. HR note: :note',
            $this->params($request, ['department' => $task->department_name, 'department_ar' => $task->department_name_ar, 'note' => $review->hr_comment]),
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
            'Clearance completed: :number',
            'Every department has cleared :employee. The clearance report is ready to print.',
            $this->params($request),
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
            'Request cancelled: :number',
            'The clearance request for :employee was cancelled. Reason: :reason. No action is needed from you.',
            $this->params($request, ['reason' => $request->cancel_reason]),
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
    /**
     * @param  array<string, string|null>  $extra
     * @return array<string, string|null>
     */
    private function params(ClearanceRequest $request, array $extra = []): array
    {
        return ['number' => $request->request_number, 'employee' => $request->employee_name] + $extra;
    }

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
