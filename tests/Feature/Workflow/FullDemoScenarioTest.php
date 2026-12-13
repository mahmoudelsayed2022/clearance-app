<?php

namespace Tests\Feature\Workflow;

use App\Enums\RequestStatus;
use App\Models\ClearanceRequest;
use App\Models\ClearanceWorkflowTask;
use App\Models\Department;
use App\Models\User;
use App\Services\ClearanceRequestService;
use App\Services\Workflow\WorkflowConfigurationService;
use App\Services\Workflow\WorkflowEngine;
use App\Support\Access;
use Database\Seeders\DepartmentsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FullDemoScenarioTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $hr;

    private User $manager;

    private User $finance;

    private User $it;

    private WorkflowEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->userWithRoles(Access::ROLE_ADMIN);
        $this->hr = User::factory()->create()->assignRole(Access::ROLE_HR);
        $this->manager = User::factory()->create()->assignRole(Access::ROLE_MANAGER);
        $this->finance = User::factory()->create()->assignRole(Access::ROLE_DEPARTMENT);
        $this->it = User::factory()->create()->assignRole(Access::ROLE_DEPARTMENT);
        $this->seed(DepartmentsSeeder::class);
        $this->engine = app(WorkflowEngine::class);

        $steps = [['FIN', $this->finance], ['IT', $this->it]];
        app(WorkflowConfigurationService::class)->saveNewVersion(array_map(fn ($s) => [
            'department_id' => Department::where('code', $s[0])->value('id'),
            'participates' => true, 'approval_mode' => 'any', 'users' => [$s[1]->id],
        ], $steps), $this->admin);
    }

    private function draft(): ClearanceRequest
    {
        $dept = Department::query()->firstOrCreate(['code' => 'SALES'], ['name' => 'Sales', 'manager_id' => $this->manager->id]);

        return app(ClearanceRequestService::class)->createDraft([
            'request_date' => now()->toDateString(), 'employee_code' => 'E1', 'employee_name' => 'Ahmed Saleh',
            'employee_department_id' => $dept->id, 'clearance_reason' => 'resignation',
        ], $this->admin);
    }

    private function answer($task, bool $issue = false): void
    {
        $answers = $task->items->mapWithKeys(fn ($i) => [$i->id => ['status' => 'cleared', 'note' => null]])->all();
        if ($issue) {
            $answers[$task->items->first()->id] = ['status' => 'issue_found', 'note' => 'Missing'];
        }
        $this->engine->submitDepartment($task->fresh(), $task->assignees->first(), $answers, null, $task->fresh()->cycle);
    }

    private function answersFor(ClearanceWorkflowTask $task, ?string $issueItem = null): array
    {
        $items = [];
        foreach ($task->items as $item) {
            $items[$item->id] = ['status' => 'cleared', 'note' => null];
        }
        if ($issueItem) {
            $items[$task->items->first()->id] = ['status' => 'issue_found', 'note' => $issueItem];
        }

        return ['cycle' => $task->fresh()->cycle, 'items' => $items, 'department_comment' => 'Checked'];
    }

    /**
     * T20 demo script, driven only through the screens:
     * admin creates → manager approves → Finance raises an issue → HR returns it →
     * Finance clears → IT clears → Completed automatically → report printed.
     */
    public function test_the_full_demo_runs_from_new_request_to_completed_through_the_screens(): void
    {
        config(['clearance.mail_notifications' => false]);
        $dept = Department::query()->firstOrCreate(['code' => 'SALES'], ['name' => 'Sales', 'manager_id' => $this->manager->id]);

        $this->actingAs($this->admin)->post('/requests', [
            'request_date' => now()->toDateString(), 'employee_code' => 'E900', 'employee_name' => 'Demo Employee',
            'employee_department_id' => $dept->id, 'clearance_reason' => 'resignation',
        ])->assertSessionHasNoErrors();
        $r = ClearanceRequest::where('employee_code', 'E900')->firstOrFail();
        $this->assertSame($this->manager->id, $r->reporting_manager_id);

        $this->actingAs($this->admin)->post("/requests/{$r->id}/submit")->assertSessionHasNoErrors();
        $this->actingAs($this->manager)->get('/manager/approvals')->assertSee($r->request_number);
        $this->actingAs($this->manager)->post("/requests/{$r->id}/manager-decision", ['decision' => 'approve', 'handover' => 'yes'])
            ->assertSessionHasNoErrors();

        $fin = $r->tasks()->where('sequence', 1)->first();
        $this->actingAs($this->it)->get('/tasks')->assertViewHas('tasks', fn ($t) => $t->isEmpty());
        $this->actingAs($this->finance)->post("/tasks/{$fin->id}/submit", $this->answersFor($fin, 'Loan balance open'))->assertSessionHasNoErrors();
        $this->assertSame(RequestStatus::PendingHrReview, $r->fresh()->status);

        $review = $r->issueReviews()->first();
        $this->actingAs($this->hr)->post("/issues/{$review->id}/return", ['hr_comment' => 'Loan was settled, please re-check'])->assertSessionHasNoErrors();
        $this->actingAs($this->finance)->post("/tasks/{$fin->id}/submit", $this->answersFor($fin))->assertSessionHasNoErrors();

        $it = $r->tasks()->where('sequence', 2)->first();
        $this->actingAs($this->it)->post("/tasks/{$it->id}/submit", $this->answersFor($it))->assertSessionHasNoErrors();

        $r->refresh();
        $this->assertSame(RequestStatus::Completed, $r->status);
        $this->assertNotNull($r->completed_at);
        $this->actingAs($this->hr)->get("/requests/{$r->id}/print")->assertOk()->assertSee('Demo Employee');
        $this->actingAs($this->admin)->get('/admin/audit')->assertSee('completed automatically');
        $this->assertTrue($this->manager->notifications()->where('data->kind', 'completed')->exists());
    }
}
