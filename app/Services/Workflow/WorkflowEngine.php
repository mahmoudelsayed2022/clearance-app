<?php

namespace App\Services\Workflow;

use App\Enums\ApprovalMode;
use App\Enums\IssueReviewStatus;
use App\Enums\ItemStatus;
use App\Enums\RequestStatus;
use App\Enums\TaskStatus;
use App\Exceptions\InvalidTransitionException;
use App\Models\ClearanceIssueReview;
use App\Models\ClearanceItemResponse;
use App\Models\ClearanceRequest;
use App\Models\ClearanceRequestItem;
use App\Models\ClearanceWorkflowTask;
use App\Models\User;
use App\Models\WorkflowConfiguration;
use App\Services\AuditLogger;
use App\Services\WorkflowNotifier;
use App\Support\Access;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only place where a clearance request changes status.
 *
 * Every public method runs in one transaction, locks the request row first,
 * re-checks the status after the lock, and refuses moves that the status
 * enum does not allow. Later tasks add the manager decision, department
 * submissions, HR issue review and automatic completion here.
 */
class WorkflowEngine
{
    public function __construct(
        private readonly WorkflowConfigValidator $validator,
        private readonly AuditLogger $audit,
        private readonly WorkflowNotifier $notify,
    ) {}

    /**
     * HR submits a draft: the active workflow is copied onto the request
     * and the request goes to the reporting manager.
     */
    public function submit(ClearanceRequest $request, User $hrUser): ClearanceRequest
    {
        return DB::transaction(function () use ($request, $hrUser) {
            $locked = $this->lock($request);
            $this->assertCanMove($locked, RequestStatus::PendingManagerApproval);

            // Route to the department's manager as it stands now (it may have changed since the draft was saved).
            $department = $locked->employeeDepartment;
            if (! $department) {
                throw ValidationException::withMessages([
                    'submit' => [__('Edit the draft and choose the employee department from the list.')],
                ]);
            }

            $manager = $department->manager;
            if (! $manager || ! $manager->is_active || ! $manager->hasRole(Access::ROLE_MANAGER)) {
                throw ValidationException::withMessages([
                    'submit' => [__(':department has no active manager. Ask the administrator to set one under Departments.', ['department' => $department->label])],
                ]);
            }

            $locked->reporting_manager_id = $manager->id;
            $locked->employee_department = $department->name;
            $locked->employee_department_ar = $department->name_ar;

            $config = WorkflowConfiguration::current();
            $problems = $this->validator->problems($config);

            if ($problems !== []) {
                throw ValidationException::withMessages(['submit' => $problems]);
            }

            $this->snapshot($locked, $config);

            $locked->forceFill([
                'status' => RequestStatus::PendingManagerApproval,
                'workflow_configuration_id' => $config->id,
                'submitted_by' => $hrUser->id,
                'submitted_at' => now(),
                'updated_by' => $hrUser->id,
            ])->save();

            $steps = $locked->tasks()->orderBy('sequence')->pluck('department_name')->all();
            $this->audit->log('request.submitted', "Submitted {$locked->request_number} to {$manager->name} for approval", $locked,
                ['status' => RequestStatus::Draft->value],
                ['status' => RequestStatus::PendingManagerApproval->value, 'reporting_manager' => $manager->name, 'workflow_version' => $config->version, 'departments' => $steps],
                request: $locked);

            $this->notify->requestSubmitted($locked);

            return $locked;
        });
    }

    /**
     * The reporting manager approves: the request moves into department
     * clearance and the first department in its sequence becomes active.
     */
    public function managerApprove(ClearanceRequest $request, User $manager, bool $handover, ?string $comment): ClearanceRequest
    {
        return DB::transaction(function () use ($request, $manager, $handover, $comment) {
            $locked = $this->lock($request);
            $this->assertIsTheirDecision($locked, $manager);
            $this->assertCanMove($locked, RequestStatus::InDepartmentClearance);

            $locked->forceFill([
                'status' => RequestStatus::InDepartmentClearance,
                'manager_decision' => 'approved',
                'manager_handover' => $handover,
                'manager_comment' => $comment,
                'manager_decided_by' => $manager->id,
                'manager_decided_at' => now(),
            ])->save();

            $this->audit->log('manager.approved', "Manager approved {$locked->request_number}", $locked,
                ['status' => RequestStatus::PendingManagerApproval->value],
                ['status' => RequestStatus::InDepartmentClearance->value, 'handover' => $handover ? 'Yes' : 'No', 'comment' => $comment],
                request: $locked);

            $this->activateNext($locked);

            return $locked;
        });
    }

    /**
     * The reporting manager rejects: the request ends here.
     */
    public function managerReject(ClearanceRequest $request, User $manager, ?bool $handover, string $comment): ClearanceRequest
    {
        return DB::transaction(function () use ($request, $manager, $handover, $comment) {
            $locked = $this->lock($request);
            $this->assertIsTheirDecision($locked, $manager);
            $this->assertCanMove($locked, RequestStatus::RejectedByManager);

            $locked->forceFill([
                'status' => RequestStatus::RejectedByManager,
                'manager_decision' => 'rejected',
                'manager_handover' => $handover,
                'manager_comment' => $comment,
                'manager_decided_by' => $manager->id,
                'manager_decided_at' => now(),
            ])->save();

            $this->audit->log('manager.rejected', "Manager rejected {$locked->request_number}", $locked,
                ['status' => RequestStatus::PendingManagerApproval->value],
                ['status' => RequestStatus::RejectedByManager->value, 'handover' => $handover === null ? null : ($handover ? 'Yes' : 'No'), 'comment' => $comment],
                request: $locked);

            $this->notify->managerRejected($locked);

            return $locked;
        });
    }

    /**
     * A department user submits their department's clearance.
     *
     * @param  array<int, array{status: string, note: ?string}>  $answers  keyed by clearance_request_items.id
     * @param  int  $cycle  the cycle the form was opened on (stale forms are refused)
     */
    public function submitDepartment(ClearanceWorkflowTask $task, User $user, array $answers, ?string $comment, int $cycle): ClearanceWorkflowTask
    {
        return DB::transaction(function () use ($task, $user, $answers, $comment, $cycle) {
            $request = $this->lock($task->request);
            /** @var ClearanceWorkflowTask $task */
            $task = ClearanceWorkflowTask::query()->whereKey($task->getKey())->lockForUpdate()->firstOrFail();

            if (! $task->isOpenForDepartment()) {
                $by = $task->submitter?->name;
                throw new InvalidTransitionException(
                    $by ? __(':department clearance was already submitted by :name at :date.', ['department' => $task->department_label, 'name' => $by, 'date' => $task->submitted_at?->translatedFormat('d M Y H:i')])
                        : __('It is not the turn of :department on :number.', ['department' => $task->department_label, 'number' => $request->request_number])
                );
            }

            if ($request->status !== RequestStatus::InDepartmentClearance || $request->current_task_id !== $task->id) {
                throw new InvalidTransitionException(__('It is not the turn of :department on :number.', ['department' => $task->department_label, 'number' => $request->request_number]));
            }

            if ($task->cycle !== $cycle) {
                throw new InvalidTransitionException(__('This form is out of date because the task was updated. Open it again.'));
            }

            if (! $task->isAssignedTo($user)) {
                throw new InvalidTransitionException(__('You are not assigned to :department on this request.', ['department' => $task->department_label]));
            }

            $items = $task->items()->get()->keyBy('id');
            $this->assertAnswersComplete($items, $answers);

            foreach ($items as $item) {
                ClearanceItemResponse::query()->updateOrCreate(
                    ['clearance_request_item_id' => $item->id, 'cycle' => $task->cycle],
                    [
                        'clearance_workflow_task_id' => $task->id,
                        'status' => ItemStatus::from($answers[$item->id]['status']),
                        'note' => $answers[$item->id]['note'] ?? null,
                        'responded_by' => $user->id,
                        'responded_at' => now(),
                    ],
                );
            }

            $task->forceFill([
                'department_comment' => $comment,
                'submitted_by' => $user->id,
                'submitted_at' => now(),
            ]);

            $hasIssue = $items->contains(fn ($item) => $answers[$item->id]['status'] === ItemStatus::IssueFound->value);

            $this->audit->log('task.submitted', "{$task->department_name} submitted clearance for {$request->request_number}".($task->cycle > 1 ? " (resubmission {$task->cycle})" : ''), $task,
                new: [
                    'items' => $items->mapWithKeys(fn ($item) => [$item->name => ItemStatus::from($answers[$item->id]['status'])->label().(filled($answers[$item->id]['note'] ?? null) ? ' — '.$answers[$item->id]['note'] : '')])->all(),
                    'comment' => $comment,
                ],
                request: $request, departmentId: $task->department_id, departmentName: $task->department_name);

            if ($hasIssue) {
                // Pause the workflow until HR resolves or returns it.
                $task->status = TaskStatus::PendingHrReview;
                $task->save();

                $this->assertCanMove($request, RequestStatus::PendingHrReview);
                $request->forceFill(['status' => RequestStatus::PendingHrReview])->save();

                $review = ClearanceIssueReview::create([
                    'clearance_request_id' => $request->id,
                    'clearance_workflow_task_id' => $task->id,
                    'cycle' => $task->cycle,
                    'status' => IssueReviewStatus::Open,
                    'raised_by' => $user->id,
                    'raised_at' => now(),
                ]);

                $issues = $items->filter(fn ($item) => $answers[$item->id]['status'] === ItemStatus::IssueFound->value)
                    ->mapWithKeys(fn ($item) => [$item->name => $answers[$item->id]['note']])->all();
                $this->audit->log('issue.raised', "{$task->department_name} reported an issue on {$request->request_number}; sent to HR review", $review,
                    ['status' => RequestStatus::InDepartmentClearance->value],
                    ['status' => RequestStatus::PendingHrReview->value, 'issues' => $issues],
                    request: $request, departmentId: $task->department_id, departmentName: $task->department_name);

                $this->notify->issueRaised($review);

                return $task;
            }

            if ($task->approval_mode === ApprovalMode::All) {
                $task->assignees()->updateExistingPivot($user->id, ['approved_at' => now()]);
                $waiting = $task->assignees()->wherePivotNull('approved_at')->exists();

                if ($waiting) {
                    $task->save(); // answers saved; other assignees still have to sign off
                    $this->audit->log('task.signed_off', "{$user->name} signed off {$task->department_name} on {$request->request_number}; waiting for the other assigned users", $task,
                        request: $request, departmentId: $task->department_id, departmentName: $task->department_name);

                    return $task;
                }
            }

            $this->approveTask($task, $user);
            $this->activateNext($request);

            return $task;
        });
    }

    /**
     * HR accepts the reported issue: the department's clearance counts as done
     * and the next department starts.
     */
    public function resolveIssue(ClearanceIssueReview $review, User $hr, string $comment): ClearanceIssueReview
    {
        return DB::transaction(function () use ($review, $hr, $comment) {
            [$request, $review, $task] = $this->lockReview($review);

            $review->forceFill([
                'status' => IssueReviewStatus::Resolved,
                'hr_comment' => $comment,
                'decided_by' => $hr->id,
                'decided_at' => now(),
            ])->save();

            $this->audit->log('issue.resolved', "HR resolved the {$task->department_name} issue on {$request->request_number}", $review,
                ['status' => IssueReviewStatus::Open->value], ['status' => IssueReviewStatus::Resolved->value, 'comment' => $comment],
                request: $request, departmentId: $task->department_id, departmentName: $task->department_name);

            $this->approveTask($task, $task->submitter ?? $hr);

            $this->assertCanMove($request, RequestStatus::InDepartmentClearance);
            $request->forceFill(['status' => RequestStatus::InDepartmentClearance])->save();

            $this->activateNext($request);

            return $review;
        });
    }

    /**
     * HR sends the department back to correct its answers. Earlier answers
     * are kept; the department answers again in a new cycle.
     */
    public function returnIssue(ClearanceIssueReview $review, User $hr, string $reason): ClearanceIssueReview
    {
        return DB::transaction(function () use ($review, $hr, $reason) {
            [$request, $review, $task] = $this->lockReview($review);

            $review->forceFill([
                'status' => IssueReviewStatus::Returned,
                'hr_comment' => $reason,
                'decided_by' => $hr->id,
                'decided_at' => now(),
            ])->save();

            $task->forceFill([
                'status' => TaskStatus::ReturnedToDepartment,
                'cycle' => $task->cycle + 1,
            ])->save();

            $this->audit->log('issue.returned', "HR returned {$request->request_number} to {$task->department_name} for correction", $review,
                ['status' => IssueReviewStatus::Open->value, 'task_status' => TaskStatus::PendingHrReview->value],
                ['status' => IssueReviewStatus::Returned->value, 'task_status' => TaskStatus::ReturnedToDepartment->value, 'reason' => $reason],
                request: $request, departmentId: $task->department_id, departmentName: $task->department_name);
            $task->assignees()->newPivotStatement()->where('clearance_workflow_task_id', $task->id)->update(['approved_at' => null]);

            $this->assertCanMove($request, RequestStatus::InDepartmentClearance);
            $request->forceFill(['status' => RequestStatus::InDepartmentClearance])->save();

            $this->notify->issueReturned($review);

            return $review;
        });
    }

    /**
     * @return array{0: ClearanceRequest, 1: ClearanceIssueReview, 2: ClearanceWorkflowTask}
     */
    /**
     * HR or an admin stops a request that has not finished. Open department
     * tasks and open issue reviews are closed so they leave every queue.
     */
    public function cancel(ClearanceRequest $request, User $user, string $reason): ClearanceRequest
    {
        return DB::transaction(function () use ($request, $user, $reason) {
            $locked = $this->lock($request);
            $before = $locked->status;
            $this->assertCanMove($locked, RequestStatus::Cancelled);

            $waiting = $locked->currentTask && $locked->currentTask->isOpenForDepartment() ? $locked->currentTask : null;
            $waitingUsers = $waiting ? $waiting->assignees()->wherePivotNull('approved_at')->get() : collect();
            $wasWithManager = $before === RequestStatus::PendingManagerApproval;

            $locked->tasks()->where('status', '!=', TaskStatus::Approved->value)->update(['status' => TaskStatus::Cancelled->value]);
            $locked->issueReviews()->where('status', IssueReviewStatus::Open->value)->update(['status' => IssueReviewStatus::Cancelled->value]);

            $locked->forceFill([
                'status' => RequestStatus::Cancelled,
                'cancelled_by' => $user->id,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
                'current_task_id' => null,
                'updated_by' => $user->id,
            ])->save();

            $this->audit->log('request.cancelled', "{$locked->request_number} cancelled by {$user->name}", $locked,
                ['status' => $before->value], ['status' => RequestStatus::Cancelled->value, 'reason' => $reason],
                request: $locked);

            if ($before !== RequestStatus::Draft) {
                $this->notify->requestCancelled($locked, $wasWithManager ? $locked->reportingManager : null, $waitingUsers);
            }

            return $locked;
        });
    }

    private function lockReview(ClearanceIssueReview $review): array
    {
        $request = $this->lock($review->request);
        $review = ClearanceIssueReview::query()->whereKey($review->getKey())->lockForUpdate()->firstOrFail();
        $task = ClearanceWorkflowTask::query()->whereKey($review->clearance_workflow_task_id)->lockForUpdate()->firstOrFail();

        if (! $review->isOpen() || $task->status !== TaskStatus::PendingHrReview || $request->status !== RequestStatus::PendingHrReview) {
            throw new InvalidTransitionException(__('This issue on :number was already decided.', ['number' => $request->request_number]));
        }

        return [$request, $review, $task];
    }

    private function approveTask(ClearanceWorkflowTask $task, User $completedBy): void
    {
        $previous = $task->status;
        $task->forceFill([
            'status' => TaskStatus::Approved,
            'completed_by' => $completedBy->id,
            'completed_at' => now(),
        ])->save();

        $this->audit->log('task.approved', "{$task->department_name} clearance approved on {$task->request->request_number} (signed by {$completedBy->name})", $task,
            ['status' => $previous->value], ['status' => TaskStatus::Approved->value, 'completed_by' => $completedBy->name],
            request: $task->request, departmentId: $task->department_id, departmentName: $task->department_name);
    }

    /**
     * @param  Collection<int, ClearanceRequestItem>  $items
     * @param  array<int, array{status: string, note: ?string}>  $answers
     */
    private function assertAnswersComplete($items, array $answers): void
    {
        $errors = [];

        foreach ($items as $item) {
            $answer = $answers[$item->id] ?? null;
            $status = ItemStatus::tryFrom((string) ($answer['status'] ?? ''));

            if (! $status || $status === ItemStatus::Pending) {
                $errors["items.{$item->id}.status"] = __('Choose a status for ":item".', ['item' => $item->label]);
            } elseif ($status === ItemStatus::IssueFound && blank($answer['note'] ?? null)) {
                $errors["items.{$item->id}.note"] = __('Explain the issue for ":item".', ['item' => $item->label]);
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Activate the lowest-sequence task still pending. Refuses to run while
     * another task of the request is active, so departments never overlap.
     * When nothing is left, the request completes automatically.
     */
    private function activateNext(ClearanceRequest $request): void
    {
        $tasks = $request->tasks()->lockForUpdate()->get();

        $busy = $tasks->first(fn ($t) => in_array($t->status, [TaskStatus::InProgress, TaskStatus::PendingHrReview, TaskStatus::ReturnedToDepartment], true));
        if ($busy) {
            throw new InvalidTransitionException(__(':department is still working on :number.', ['department' => $busy->department_label, 'number' => $request->request_number]));
        }

        $next = $tasks->where('status', TaskStatus::Pending)->sortBy('sequence')->first();

        if ($next) {
            $next->forceFill(['status' => TaskStatus::InProgress, 'activated_at' => now()])->save();
            $request->forceFill(['current_task_id' => $next->id])->save();

            $this->audit->log('task.activated', "{$request->request_number} moved to {$next->department_name} (step {$next->sequence})", $next,
                ['status' => TaskStatus::Pending->value], ['status' => TaskStatus::InProgress->value],
                request: $request, departmentId: $next->department_id, departmentName: $next->department_name);

            $this->notify->taskActivated($next);

            return;
        }

        $this->completeIfDone($request, $tasks);
    }

    /**
     * T14: mark the request Completed once every department has approved,
     * no issue is open and the manager approved. No HR click needed.
     *
     * @param  Collection<int, ClearanceWorkflowTask>  $tasks
     */
    private function completeIfDone(ClearanceRequest $request, $tasks): void
    {
        $allApproved = $tasks->isNotEmpty() && $tasks->every(fn ($t) => $t->status === TaskStatus::Approved);
        $openIssue = $request->issueReviews()->where('status', IssueReviewStatus::Open->value)->exists();
        $managerApproved = $request->manager_decision === 'approved';

        if (! $allApproved || $openIssue || ! $managerApproved) {
            throw new InvalidTransitionException(__(':number cannot be completed yet.', ['number' => $request->request_number]));
        }

        $before = $request->status;
        $this->assertCanMove($request, RequestStatus::Completed);
        $request->forceFill([
            'status' => RequestStatus::Completed,
            'completed_at' => now(),
            'current_task_id' => null,
        ])->save();

        $this->audit->log('request.completed', "{$request->request_number} completed automatically: every department cleared it", $request,
            ['status' => $before->value], ['status' => RequestStatus::Completed->value],
            request: $request, system: true);

        $this->notify->requestCompleted($request);
    }

    private function assertIsTheirDecision(ClearanceRequest $request, User $manager): void
    {
        if ($request->reporting_manager_id !== $manager->id) {
            throw new InvalidTransitionException(__(':number is waiting for another manager.', ['number' => $request->request_number]));
        }
    }

    /**
     * Copy departments, assigned users and items into the request.
     * Steps are renumbered 1..n so skipped departments leave no gaps.
     */
    private function snapshot(ClearanceRequest $request, WorkflowConfiguration $config): void
    {
        $sequence = 0;

        foreach ($this->validator->usableSteps($config) as $step) {
            $task = $request->tasks()->create([
                'department_id' => $step->department_id,
                'department_name' => $step->department->name,
                'department_name_ar' => $step->department->name_ar,
                'sequence' => ++$sequence,
                'approval_mode' => $step->approval_mode,
                'status' => TaskStatus::Pending,
            ]);

            $task->assignees()->attach($this->validator->eligibleUsers($step)->pluck('id')->all());

            foreach ($step->department->activeItems as $item) {
                $task->items()->create([
                    'clearance_request_id' => $request->id,
                    'source_item_id' => $item->id,
                    'name' => $item->name,
                    'name_ar' => $item->name_ar,
                    'is_mandatory' => $item->is_mandatory,
                    'sort_order' => $item->sort_order,
                ]);
            }
        }
    }

    private function lock(ClearanceRequest $request): ClearanceRequest
    {
        return ClearanceRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();
    }

    private function assertCanMove(ClearanceRequest $request, RequestStatus $next): void
    {
        if (! $request->status->canTransitionTo($next)) {
            throw new InvalidTransitionException(
                __('Request :number is :status and cannot move to :next.', ['number' => $request->request_number, 'status' => $request->status->label(), 'next' => $next->label()])
            );
        }
    }
}
