<?php

namespace App\Services\Workflow;

use App\Enums\ApprovalMode;
use App\Models\User;
use App\Models\WorkflowConfiguration;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saves the workflow configuration screen as a new version.
 *
 * The new version is validated before it is committed; if it is valid it
 * becomes the active version and the previous one is archived. Requests
 * already submitted keep their own copy, so they are never affected.
 */
class WorkflowConfigurationService
{
    public function __construct(
        private readonly WorkflowConfigValidator $validator,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<int, array{department_id: int, participates: bool, approval_mode: string, users: array<int, int>}>  $steps  in the order chosen by the admin
     */
    public function saveNewVersion(array $steps, User $admin, ?string $notes = null): WorkflowConfiguration
    {
        return DB::transaction(function () use ($steps, $admin, $notes) {
            // Serialise saves: lock the current active row (if any).
            $previous = WorkflowConfiguration::query()
                ->where('status', WorkflowConfiguration::STATUS_ACTIVE)
                ->lockForUpdate()
                ->get();

            $config = WorkflowConfiguration::create([
                'version' => (int) WorkflowConfiguration::query()->max('version') + 1,
                'status' => WorkflowConfiguration::STATUS_ACTIVE,
                'notes' => $notes,
                'created_by' => $admin->id,
                'activated_at' => now(),
            ]);

            $sequence = 0;

            foreach ($steps as $step) {
                $row = $config->departments()->create([
                    'department_id' => $step['department_id'],
                    'sequence' => ++$sequence,
                    'approval_mode' => ApprovalMode::from($step['approval_mode']),
                    'is_active' => $step['participates'],
                ]);

                $row->users()->sync(array_unique($step['users']));
            }

            $problems = $this->validator->problems($config->fresh());

            if ($problems !== []) {
                // Rolls back the whole transaction: nothing is saved.
                throw ValidationException::withMessages(['workflow' => $problems]);
            }

            $previous->each->update(['status' => WorkflowConfiguration::STATUS_ARCHIVED]);

            $describe = fn (WorkflowConfiguration $c) => $c->departments()->with('department:id,name', 'users:id,name')->get()
                ->map(fn ($d) => ($d->is_active ? '' : '(off) ').$d->department->name.' — '.$d->approval_mode->label().': '.$d->users->pluck('name')->join(', '))->all();
            $this->audit->log('workflow.saved', "Saved workflow version {$config->version}".($notes ? ": {$notes}" : ''), $config,
                $previous->isNotEmpty() ? ['version' => $previous->first()->version, 'steps' => $describe($previous->first())] : [],
                ['version' => $config->version, 'steps' => $describe($config)]);

            return $config;
        });
    }
}
