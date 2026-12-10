<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use App\Models\WorkflowConfiguration;
use App\Services\Workflow\WorkflowConfigurationService;
use Illuminate\Database\Seeder;

/**
 * Demo workflow: IT -> Finance -> HR, each with the demo department users.
 * Skipped when a workflow already exists. Not run in production.
 */
class DemoWorkflowSeeder extends Seeder
{
    public function run(WorkflowConfigurationService $service): void
    {
        if (WorkflowConfiguration::query()->exists()) {
            return;
        }

        $users = fn (array $emails) => User::query()->whereIn('email', $emails)->pluck('id')->all();
        $steps = [];

        foreach ([
            'IT' => ['it@example.com'],
            'FIN' => ['finance@example.com'],
            'HR' => ['hr.dept@example.com', 'hr.lead@example.com'],
        ] as $code => $emails) {
            $steps[] = [
                'department_id' => Department::where('code', $code)->value('id'),
                'participates' => true,
                'approval_mode' => 'any',
                'users' => $users($emails),
            ];
        }

        $service->saveNewVersion($steps, User::where('email', 'admin@example.com')->firstOrFail(), 'Initial demo workflow');
    }
}
