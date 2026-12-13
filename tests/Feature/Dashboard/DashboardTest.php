<?php

namespace Tests\Feature\Dashboard;

use App\Models\ClearanceRequest;
use App\Models\Department;
use App\Models\User;
use App\Services\ClearanceRequestService;
use App\Services\Workflow\WorkflowConfigurationService;
use App\Services\Workflow\WorkflowEngine;
use App\Support\Access;
use Database\Seeders\DepartmentsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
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

    public function test_tiles_count_requests_by_status(): void
    {
        config(['clearance.mail_notifications' => false]);
        $this->draft();
        $submitted = $this->draft();
        $this->engine->submit($submitted, $this->admin);
        $approved = $this->draft();
        $this->engine->submit($approved, $this->admin);
        $this->engine->managerApprove($approved, $this->manager, true, null);

        $html = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/Total Requests<\/span>\s*<\/div>\s*<div class="stat-value">3</', $html);
        $this->assertMatchesRegularExpression('/Pending Manager Approval<\/span>\s*<\/div>\s*<div class="stat-value">1</', $html);
        $this->assertMatchesRegularExpression('/In Department Clearance<\/span>\s*<\/div>\s*<div class="stat-value">1</', $html);
        $this->assertMatchesRegularExpression('/Draft<\/span>\s*<\/div>\s*<div class="stat-value">1</', $html);
    }

    public function test_table_shows_current_department_and_progress_and_filters(): void
    {
        config(['clearance.mail_notifications' => false]);
        $r = $this->draft();
        $this->engine->submit($r, $this->admin);
        $this->engine->managerApprove($r, $this->manager, true, null);

        $this->actingAs($this->admin)->get('/dashboard')
            ->assertSee($r->request_number)->assertSee('0/2')->assertSee('Department clearance');

        $this->actingAs($this->admin)->get('/dashboard?status=completed')->assertDontSee($r->request_number)->assertSee('No requests match.');
        $this->actingAs($this->admin)->get('/dashboard?q='.$r->request_number)->assertSee($r->request_number);
        $this->actingAs($this->admin)->get('/dashboard?status=bogus')->assertSessionHasErrors('status');
    }

    public function test_department_users_only_see_requests_that_reached_them(): void
    {
        config(['clearance.mail_notifications' => false]);
        $r = $this->draft();
        $this->engine->submit($r, $this->admin);
        $this->engine->managerApprove($r, $this->manager, true, null);

        $this->actingAs($this->finance)->get('/dashboard')->assertSee($r->request_number);
        $this->actingAs($this->it)->get('/dashboard')->assertDontSee($r->request_number);
        $this->actingAs($this->manager)->get('/dashboard')->assertSee($r->request_number);
    }
}
