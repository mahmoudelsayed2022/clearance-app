<?php

namespace App\Services\Workflow;

use App\Models\User;
use App\Models\WorkflowConfiguration;
use App\Models\WorkflowConfigurationDepartment;
use App\Support\Access;
use Illuminate\Support\Collection;

/**
 * Checks a workflow configuration against the current state of departments,
 * items and users. Used when the admin saves a configuration and again when
 * HR submits a request, because a department, item or user may have been
 * deactivated in between.
 */
class WorkflowConfigValidator
{
    /**
     * The steps a new request would actually go through, in order: the
     * department takes part, is active, and has active items.
     *
     * @return Collection<int, WorkflowConfigurationDepartment>
     */
    public function usableSteps(WorkflowConfiguration $config): Collection
    {
        $config->loadMissing(['departments.department.activeItems', 'departments.users']);

        return $config->departments
            ->filter(fn (WorkflowConfigurationDepartment $step) => $step->is_active && $step->department->is_active)
            ->values();
    }

    /**
     * Users who may process a department step right now.
     *
     * @return Collection<int, User>
     */
    public function eligibleUsers(WorkflowConfigurationDepartment $step): Collection
    {
        return $step->users->filter(
            fn (User $user) => $user->is_active && $user->hasRole(Access::ROLE_DEPARTMENT)
        )->values();
    }

    /**
     * Problems that make the configuration unusable. Empty means valid.
     *
     * @return array<int, string>
     */
    public function problems(?WorkflowConfiguration $config): array
    {
        if (! $config) {
            return ['No workflow has been configured yet. An administrator must set it up under Workflow Configuration.'];
        }

        $steps = $this->usableSteps($config);

        if ($steps->isEmpty()) {
            return ['The workflow has no active departments.'];
        }

        $problems = [];
        $sequences = [];

        foreach ($steps as $step) {
            $name = $step->department->name;

            if (in_array($step->sequence, $sequences, true)) {
                $problems[] = "{$name} shares sequence number {$step->sequence} with another department.";
            }
            $sequences[] = $step->sequence;

            if ($this->eligibleUsers($step)->isEmpty()) {
                $problems[] = "{$name} has no active assigned user with the Department User role.";
            }

            if ($step->department->activeItems->isEmpty()) {
                $problems[] = "{$name} has no active clearance items.";
            }
        }

        return $problems;
    }

    public function isValid(?WorkflowConfiguration $config): bool
    {
        return $this->problems($config) === [];
    }
}
