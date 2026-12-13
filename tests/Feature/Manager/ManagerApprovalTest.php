<?php

namespace Tests\Feature\Manager;

use App\Enums\RequestStatus;
use App\Enums\TaskStatus;
use App\Exceptions\InvalidTransitionException;
use App\Models\ClearanceRequest;
use App\Models\Department;
use App\Models\User;
use App\Services\Workflow\WorkflowConfigurationService;
use App\Services\Workflow\WorkflowEngine;
use App\Support\Access;
use Database\Seeders\DepartmentsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagerApprovalTest extends TestCase
{
    use RefreshDatabase;

    private User $hr;

    private User $manager;

    private User $otherManager;

    private Department $sales;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hr = $this->userWithRoles(Access::ROLE_HR);
        $admin = User::factory()->create()->assignRole(Access::ROLE_ADMIN);
        $this->manager = User::factory()->create(['name' => 'Mona Manager'])->assignRole(Access::ROLE_MANAGER);
        $this->otherManager = User::factory()->create()->assignRole(Access::ROLE_MANAGER);
        $this->seed(DepartmentsSeeder::class);
        $this->sales = Department::factory()->create(['code' => 'SALES', 'name' => 'Sales Department', 'manager_id' => $this->manager->id]);

        $steps = collect(['IT', 'FIN', 'HR'])->map(fn ($code) => [
            'department_id' => Department::where('code', $code)->value('id'),
            'participates' => true,
            'approval_mode' => 'any',
            'users' => [User::factory()->create()->assignRole(Access::ROLE_DEPARTMENT)->id],
        ])->all();
        app(WorkflowConfigurationService::class)->saveNewVersion($steps, $admin);
    }

    /** A submitted request for an employee of the given department. */
    private function submitted(?Department $department = null, array $attributes = []): ClearanceRequest
    {
        $department ??= $this->sales;

        $request = ClearanceRequest::factory()->create(array_merge([
            'employee_department_id' => $department->id,
            'employee_department' => $department->name,
            'reporting_manager_id' => $department->manager_id,
            'created_by' => $this->hr->id,
        ], $attributes));

        return app(WorkflowEngine::class)->submit($request, $this->hr);
    }

    public function test_manager_sees_requests_waiting_for_them(): void
    {
        $mine = $this->submitted(attributes: ['employee_name' => 'Waiting Walid']);
        $otherDept = Department::factory()->create(['manager_id' => $this->otherManager->id]);
        $this->submitted($otherDept, ['employee_name' => 'Other Omar']);

        $this->actingAs($this->manager)->get('/manager/approvals')
            ->assertOk()
            ->assertSee('Waiting Walid')
            ->assertSee($mine->request_number)
            ->assertDontSee('Other Omar');
    }

    public function test_drafts_are_not_shown_to_the_manager(): void
    {
        ClearanceRequest::factory()->create([
            'employee_department_id' => $this->sales->id,
            'reporting_manager_id' => $this->manager->id,
            'employee_name' => 'Draft Dina',
        ]);

        $this->actingAs($this->manager)->get('/manager/approvals?tab=department')->assertDontSee('Draft Dina');
    }

    public function test_department_tab_lists_all_submitted_requests_of_their_department(): void
    {
        $approved = $this->submitted(attributes: ['employee_name' => 'Approved Amal']);
        app(WorkflowEngine::class)->managerApprove($approved, $this->manager, true, null);
        $this->submitted(attributes: ['employee_name' => 'Pending Paul']);
        $this->manager->notifications()->delete(); // the bell would list both names

        $this->actingAs($this->manager)->get('/manager/approvals?tab=department')
            ->assertOk()->assertSee('Approved Amal')->assertSee('Pending Paul');

        $this->actingAs($this->manager)->get('/manager/approvals?tab=pending')
            ->assertSee('Pending Paul')->assertDontSee('Approved Amal');
    }

    public function test_sidebar_and_dashboard_show_the_waiting_count(): void
    {
        $this->submitted();
        $this->submitted();

        $this->actingAs($this->manager)->get('/dashboard')
            ->assertSee('2 requests are waiting for your approval');
    }

    public function test_manager_approves_and_the_first_department_becomes_active(): void
    {
        $request = $this->submitted();

        $this->actingAs($this->manager)
            ->post("/requests/{$request->id}/manager-decision", ['decision' => 'approve', 'handover' => 'yes', 'comment' => 'All good'])
            ->assertRedirect('/manager/approvals')
            ->assertSessionHas('success');

        $request->refresh();
        $this->assertSame(RequestStatus::InDepartmentClearance, $request->status);
        $this->assertSame('approved', $request->manager_decision);
        $this->assertTrue($request->manager_handover);
        $this->assertSame('All good', $request->manager_comment);
        $this->assertSame($this->manager->id, $request->manager_decided_by);
        $this->assertNotNull($request->manager_decided_at);

        $tasks = $request->tasks()->get();
        $this->assertSame([TaskStatus::InProgress, TaskStatus::Pending, TaskStatus::Pending], $tasks->pluck('status')->all());
        $this->assertSame($tasks[0]->id, $request->current_task_id);
        $this->assertNotNull($tasks[0]->activated_at);
    }

    public function test_manager_rejects_with_a_reason(): void
    {
        $request = $this->submitted();

        $this->actingAs($this->manager)
            ->post("/requests/{$request->id}/manager-decision", ['decision' => 'reject', 'comment' => 'Handover not started'])
            ->assertRedirect('/manager/approvals');

        $request->refresh();
        $this->assertSame(RequestStatus::RejectedByManager, $request->status);
        $this->assertSame('rejected', $request->manager_decision);
        $this->assertTrue($request->tasks()->get()->every(fn ($t) => $t->status === TaskStatus::Pending));
    }

    public function test_reject_requires_a_comment(): void
    {
        $request = $this->submitted();

        $this->actingAs($this->manager)
            ->post("/requests/{$request->id}/manager-decision", ['decision' => 'reject'])
            ->assertSessionHasErrors('comment');

        $this->assertSame(RequestStatus::PendingManagerApproval, $request->fresh()->status);
    }

    public function test_approve_requires_handover_answer_and_comment_when_no(): void
    {
        $request = $this->submitted();

        $this->actingAs($this->manager)
            ->post("/requests/{$request->id}/manager-decision", ['decision' => 'approve'])
            ->assertSessionHasErrors('handover');

        $this->actingAs($this->manager)
            ->post("/requests/{$request->id}/manager-decision", ['decision' => 'approve', 'handover' => 'no'])
            ->assertSessionHasErrors('comment');

        $this->actingAs($this->manager)
            ->post("/requests/{$request->id}/manager-decision", ['decision' => 'approve', 'handover' => 'no', 'comment' => 'Laptop files pending'])
            ->assertSessionHasNoErrors();

        $this->assertFalse($request->fresh()->manager_handover);
    }

    public function test_another_manager_cannot_decide(): void
    {
        $request = $this->submitted();

        $this->actingAs($this->otherManager)
            ->post("/requests/{$request->id}/manager-decision", ['decision' => 'approve', 'handover' => 'yes'])
            ->assertForbidden();

        $this->actingAs($this->otherManager)->get("/requests/{$request->id}")->assertForbidden();
    }

    public function test_hr_and_department_users_cannot_decide(): void
    {
        $request = $this->submitted();
        $deptUser = User::factory()->create()->assignRole(Access::ROLE_DEPARTMENT);

        foreach ([$this->hr, $deptUser] as $user) {
            $this->actingAs($user)
                ->post("/requests/{$request->id}/manager-decision", ['decision' => 'approve', 'handover' => 'yes'])
                ->assertForbidden();
        }
    }

    public function test_a_decision_cannot_be_made_twice(): void
    {
        $request = $this->submitted();

        $this->actingAs($this->manager)->post("/requests/{$request->id}/manager-decision", ['decision' => 'approve', 'handover' => 'yes']);
        $this->actingAs($this->manager)->post("/requests/{$request->id}/manager-decision", ['decision' => 'reject', 'comment' => 'x'])
            ->assertForbidden();

        $this->assertSame(RequestStatus::InDepartmentClearance, $request->fresh()->status);
        $this->assertSame(1, $request->tasks()->where('status', TaskStatus::InProgress->value)->count());
    }

    public function test_engine_refuses_a_second_approval_even_without_the_policy(): void
    {
        $request = $this->submitted();
        $engine = app(WorkflowEngine::class);

        $engine->managerApprove($request, $this->manager, true, null);

        $this->expectException(InvalidTransitionException::class);
        $engine->managerApprove($request, $this->manager, true, null);
    }

    public function test_request_page_shows_the_decision_form_only_to_the_manager(): void
    {
        $request = $this->submitted();

        $this->actingAs($this->manager)->get("/requests/{$request->id}")
            ->assertOk()->assertSee('Your decision')->assertSee('Approve');

        $this->actingAs($this->hr)->get("/requests/{$request->id}")
            ->assertOk()->assertDontSee('Your decision');
    }

    public function test_decision_is_shown_on_the_request_after_it_is_made(): void
    {
        $request = $this->submitted();
        app(WorkflowEngine::class)->managerApprove($request, $this->manager, false, 'Keys still with employee');

        $this->actingAs($this->hr)->get("/requests/{$request->id}")
            ->assertSee('Reporting manager approval')
            ->assertSee('Keys still with employee')
            ->assertSee('In Department Clearance')
            ->assertDontSee('Your decision');
    }
}
