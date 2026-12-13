<?php

namespace Tests\Feature\Requests;

use App\Enums\RequestStatus;
use App\Enums\TaskStatus;
use App\Exceptions\InvalidTransitionException;
use App\Models\ClearanceRequest;
use App\Models\Department;
use App\Models\User;
use App\Models\WorkflowConfiguration;
use App\Services\Workflow\WorkflowConfigurationService;
use App\Services\Workflow\WorkflowEngine;
use App\Support\Access;
use Database\Seeders\DepartmentsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubmitRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $hr;

    private User $admin;

    private User $manager;

    /** @var array<string, User> */
    private array $deptUsers = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->hr = $this->userWithRoles(Access::ROLE_HR);
        $this->admin = User::factory()->create()->assignRole(Access::ROLE_ADMIN);
        $this->manager = User::factory()->create()->assignRole(Access::ROLE_MANAGER);
        $this->seed(DepartmentsSeeder::class);

        foreach (['IT', 'FIN', 'HR'] as $code) {
            $this->deptUsers[$code] = User::factory()->create()->assignRole(Access::ROLE_DEPARTMENT);
        }
    }

    /** @param array<int, string> $codes */
    private function configure(array $codes, array $skip = []): WorkflowConfiguration
    {
        $steps = collect($codes)->map(fn ($code) => [
            'department_id' => Department::where('code', $code)->value('id'),
            'participates' => ! in_array($code, $skip, true),
            'approval_mode' => 'any',
            'users' => [$this->deptUsers[$code]->id],
        ])->all();

        return app(WorkflowConfigurationService::class)->saveNewVersion($steps, $this->admin);
    }

    private function draft(): ClearanceRequest
    {
        $sales = Department::query()->firstOrCreate(
            ['code' => 'SALES'],
            ['name' => 'Sales Department', 'is_active' => true, 'manager_id' => $this->manager->id],
        );

        return ClearanceRequest::factory()->create([
            'employee_department_id' => $sales->id,
            'employee_department' => $sales->name,
            'reporting_manager_id' => $this->manager->id,
            'created_by' => $this->hr->id,
        ]);
    }

    public function test_hr_submits_a_valid_request_and_the_workflow_is_copied(): void
    {
        $this->configure(['IT', 'FIN', 'HR']);
        $request = $this->draft();

        $this->actingAs($this->hr)->post("/requests/{$request->id}/submit")
            ->assertRedirect(route('requests.show', $request))
            ->assertSessionHas('success');

        $request->refresh();
        $this->assertSame(RequestStatus::PendingManagerApproval, $request->status);
        $this->assertSame($this->hr->id, $request->submitted_by);
        $this->assertNotNull($request->submitted_at);

        $tasks = $request->tasks()->with('items', 'assignees')->get();
        $this->assertSame(['IT Department', 'Finance Department', 'Human Resources Department'], $tasks->pluck('department_name')->all());
        $this->assertSame([1, 2, 3], $tasks->pluck('sequence')->all());
        $this->assertTrue($tasks->every(fn ($t) => $t->status === TaskStatus::Pending));
        $this->assertSame(['Email', 'Laptop', 'ERP User', 'SIM Card'], $tasks[0]->items->pluck('name')->all());
        $this->assertSame([$this->deptUsers['IT']->id], $tasks[0]->assignees->pluck('id')->all());
        $this->assertSame(8, $tasks[2]->items->count());
    }

    public function test_department_tasks_do_not_start_before_manager_approval(): void
    {
        $this->configure(['IT', 'FIN']);
        $request = $this->draft();

        $this->actingAs($this->hr)->post("/requests/{$request->id}/submit");

        $this->assertSame(0, $request->tasks()->where('status', '!=', TaskStatus::Pending->value)->count());
    }

    public function test_changing_the_workflow_later_does_not_change_a_submitted_request(): void
    {
        $this->configure(['IT', 'FIN', 'HR']);
        $request = $this->draft();
        $this->actingAs($this->hr)->post("/requests/{$request->id}/submit");

        // Admin reorders, drops IT, renames an item and a department.
        $this->configure(['HR', 'FIN', 'IT'], skip: ['IT']);
        Department::where('code', 'FIN')->update(['name' => 'Finance & Accounts']);
        Department::where('code', 'IT')->first()->items()->where('name', 'Email')->update(['name' => 'Email account']);

        $tasks = $request->tasks()->with('items')->get();
        $this->assertSame(['IT Department', 'Finance Department', 'Human Resources Department'], $tasks->pluck('department_name')->all());
        $this->assertSame('Email', $tasks[0]->items->first()->name);
        $this->assertSame(1, $request->fresh()->workflowConfiguration->version);
    }

    public function test_inactive_departments_and_items_are_skipped_for_new_requests(): void
    {
        $this->configure(['IT', 'FIN', 'HR']);
        Department::where('code', 'FIN')->update(['is_active' => false]);
        Department::where('code', 'IT')->first()->items()->where('name', 'SIM Card')->update(['is_active' => false]);

        $request = $this->draft();
        $this->actingAs($this->hr)->post("/requests/{$request->id}/submit")->assertSessionHasNoErrors();

        $tasks = $request->tasks()->with('items')->get();
        $this->assertSame(['IT Department', 'Human Resources Department'], $tasks->pluck('department_name')->all());
        $this->assertSame([1, 2], $tasks->pluck('sequence')->all());
        $this->assertNotContains('SIM Card', $tasks[0]->items->pluck('name')->all());
    }

    public function test_submit_is_blocked_when_no_workflow_is_configured(): void
    {
        $request = $this->draft();

        $this->actingAs($this->hr)->post("/requests/{$request->id}/submit")->assertSessionHasErrors('submit');

        $this->assertSame(RequestStatus::Draft, $request->fresh()->status);
        $this->assertSame(0, $request->tasks()->count());
    }

    public function test_submit_is_blocked_when_the_workflow_became_invalid(): void
    {
        $this->configure(['IT', 'FIN']);
        $this->deptUsers['IT']->update(['is_active' => false]); // IT now has no active assignee

        $request = $this->draft();
        $this->actingAs($this->hr)->post("/requests/{$request->id}/submit")->assertSessionHasErrors('submit');

        $this->assertSame(RequestStatus::Draft, $request->fresh()->status);
        $this->assertSame(0, $request->tasks()->count());
    }

    public function test_submit_is_blocked_when_the_manager_is_no_longer_active(): void
    {
        $this->configure(['IT']);
        $request = $this->draft();
        $this->manager->update(['is_active' => false]);

        $this->actingAs($this->hr)->post("/requests/{$request->id}/submit")->assertSessionHasErrors('submit');
        $this->assertSame(RequestStatus::Draft, $request->fresh()->status);
    }

    public function test_a_request_cannot_be_submitted_twice(): void
    {
        $this->configure(['IT', 'FIN']);
        $request = $this->draft();

        $this->actingAs($this->hr)->post("/requests/{$request->id}/submit");
        $this->actingAs($this->hr)->post("/requests/{$request->id}/submit")->assertForbidden();

        $this->assertSame(2, $request->tasks()->count());
    }

    public function test_engine_refuses_a_second_submit_even_without_the_policy(): void
    {
        $this->configure(['IT']);
        $request = $this->draft();
        $engine = app(WorkflowEngine::class);

        $engine->submit($request, $this->hr);

        $this->expectException(InvalidTransitionException::class);
        $engine->submit($request, $this->hr);
    }

    public function test_only_hr_and_admins_can_submit(): void
    {
        $this->configure(['IT']);
        $request = $this->draft();

        foreach ([$this->manager, $this->deptUsers['IT']] as $user) {
            $this->actingAs($user)->post("/requests/{$request->id}/submit")->assertForbidden();
        }

        $this->assertSame(RequestStatus::Draft, $request->fresh()->status);
    }

    public function test_details_page_shows_the_copied_workflow(): void
    {
        $this->configure(['IT', 'FIN', 'HR']);
        $request = $this->draft();
        $this->actingAs($this->hr)->post("/requests/{$request->id}/submit");

        $this->actingAs($this->hr)->get("/requests/{$request->id}")
            ->assertOk()
            ->assertSee('Pending Manager Approval')
            ->assertSee('Waiting for approval')
            ->assertSeeInOrder(['IT Department', 'Finance Department', 'Human Resources Department'])
            ->assertDontSee('Submit to manager');
    }

    public function test_submit_routes_to_the_departments_current_manager(): void
    {
        $this->configure(['IT']);
        $request = $this->draft();

        // The department gets a new manager after the draft was saved.
        $newManager = User::factory()->create()->assignRole(Access::ROLE_MANAGER);
        Department::where('code', 'SALES')->update(['manager_id' => $newManager->id]);

        $this->actingAs($this->hr)->post("/requests/{$request->id}/submit")->assertSessionHasNoErrors();

        $this->assertSame($newManager->id, $request->fresh()->reporting_manager_id);
    }

    public function test_submit_is_blocked_when_the_department_has_no_manager(): void
    {
        $this->configure(['IT']);
        $request = $this->draft();
        Department::where('code', 'SALES')->update(['manager_id' => null]);

        $this->actingAs($this->hr)->post("/requests/{$request->id}/submit")->assertSessionHasErrors('submit');
        $this->assertSame(RequestStatus::Draft, $request->fresh()->status);
    }

    public function test_admin_can_submit_too(): void
    {
        $this->configure(['IT']);
        $request = $this->draft();

        $this->actingAs($this->admin)->post("/requests/{$request->id}/submit")->assertSessionHasNoErrors();

        $this->assertSame(RequestStatus::PendingManagerApproval, $request->fresh()->status);
    }
}
