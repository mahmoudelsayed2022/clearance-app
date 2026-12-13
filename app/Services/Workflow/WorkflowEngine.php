<?php

namespace App\Services\Workflow;

use App\Enums\RequestStatus;
use App\Enums\TaskStatus;
use App\Exceptions\InvalidTransitionException;
use App\Models\ClearanceRequest;
use App\Models\User;
use App\Models\WorkflowConfiguration;
use App\Support\Access;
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
    public function __construct(private readonly WorkflowConfigValidator $validator) {}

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
                    'submit' => ['Edit the draft and choose the employee\'s department from the list.'],
                ]);
            }

            $manager = $department->manager;
            if (! $manager || ! $manager->is_active || ! $manager->hasRole(Access::ROLE_MANAGER)) {
                throw ValidationException::withMessages([
                    'submit' => ["{$department->name} has no active manager. Ask the administrator to set one under Departments."],
                ]);
            }

            $locked->reporting_manager_id = $manager->id;
            $locked->employee_department = $department->name;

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

            return $locked;
        });
    }

    /**
     * Activate the lowest-sequence task still pending. Refuses to run while
     * another task of the request is active, so departments never overlap.
     * When nothing is left, completion takes over (T14).
     */
    private function activateNext(ClearanceRequest $request): void
    {
        $tasks = $request->tasks()->lockForUpdate()->get();

        $busy = $tasks->first(fn ($t) => in_array($t->status, [TaskStatus::InProgress, TaskStatus::PendingHrReview, TaskStatus::ReturnedToDepartment], true));
        if ($busy) {
            throw new InvalidTransitionException("{$busy->department_name} is still working on {$request->request_number}.");
        }

        $next = $tasks->where('status', TaskStatus::Pending)->sortBy('sequence')->first();

        if (! $next) {
            return; // Automatic completion is added in T14.
        }

        $next->forceFill(['status' => TaskStatus::InProgress, 'activated_at' => now()])->save();
        $request->forceFill(['current_task_id' => $next->id])->save();
    }

    private function assertIsTheirDecision(ClearanceRequest $request, User $manager): void
    {
        if ($request->reporting_manager_id !== $manager->id) {
            throw new InvalidTransitionException("{$request->request_number} is waiting for another manager.");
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
                "Request {$request->request_number} is {$request->status->label()} and cannot move to {$next->label()}."
            );
        }
    }
}
