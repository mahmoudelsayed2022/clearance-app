<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use App\Models\WorkflowConfiguration;
use App\Services\Workflow\WorkflowConfigurationService;
use Illuminate\Database\Seeder;

/**
 * Demo workflow after the reporting manager: Finance -> IT -> HR, each cleared by its demo user.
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
            'FIN' => ['finance@example.com'],
            'IT' => ['it@example.com'],
            'HR' => ['hr@example.com'],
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
