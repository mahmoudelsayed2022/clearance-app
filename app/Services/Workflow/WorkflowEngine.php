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
