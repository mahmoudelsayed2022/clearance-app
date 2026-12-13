<?php

namespace Tests\Feature\Workflow;

use App\Enums\IssueReviewStatus;
use App\Enums\RequestStatus;
use App\Enums\TaskStatus;
use App\Exceptions\InvalidTransitionException;
use App\Models\ClearanceIssueReview;
use App\Models\ClearanceRequest;
use App\Models\ClearanceWorkflowTask;
use App\Models\Department;
use App\Models\User;
use App\Services\Workflow\WorkflowConfigurationService;
use App\Services\Workflow\WorkflowEngine;
use App\Support\Access;
use Database\Seeders\DepartmentsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Department clearance, HR issue review and automatic completion,
 * following the mandatory test scenarios of the brief.
 */
class DepartmentClearanceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $hr;

    private User $manager;

    private User $finance;

    private User $finance2;

    private User $it;

    private User $hrDept;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->userWithRoles(Access::ROLE_ADMIN);
        $this->hr = User::factory()->create(['name' => 'Huda HR'])->assignRole(Access::ROLE_HR);
        $this->manager = User::factory()->create()->assignRole(Access::ROLE_MANAGER);
        $this->finance = User::factory()->create(['name' => 'Fatima Finance'])->assignRole(Access::ROLE_DEPARTMENT);
        $this->finance2 = User::factory()->create(['name' => 'Faisal Finance'])->assignRole(Access::ROLE_DEPARTMENT);
        $this->it = User::factory()->create(['name' => 'Ibrahim IT'])->assignRole(Access::ROLE_DEPARTMENT);
        $this->hrDept = User::factory()->create(['name' => 'Hassan HR'])->assignRole(Access::ROLE_DEPARTMENT);

        $this->seed(DepartmentsSeeder::class);
        $this->configure();
    }

    private function configure(string $financeMode = 'any'): void
    {
        $users = ['FIN' => [$this->finance->id, $this->finance2->id], 'IT' => [$this->it->id], 'HR' => [$this->hrDept->id]];
        $steps = collect(['FIN', 'IT', 'HR'])->map(fn ($code) => [
            'department_id' => Department::where('code', $code)->value('id'),
            'participates' => true,
            'approval_mode' => $code === 'FIN' ? $financeMode : 'any',
            'users' => $users[$code],
        ])->all();

        app(WorkflowConfigurationService::class)->saveNewVersion($steps, $this->admin);
    }

    /** Created by admin, submitted, approved by the manager. */
    private function approvedRequest(): ClearanceRequest
    {
        $sales = Department::query()->firstOrCreate(['code' => 'SALES'], ['name' => 'Sales Department', 'manager_id' => $this->manager->id]);
        $request = ClearanceRequest::factory()->create([
            'employee_department_id' => $sales->id, 'employee_department' => $sales->name,
            'reporting_manager_id' => $this->manager->id, 'created_by' => $this->admin->id,
        ]);
        $engine = app(WorkflowEngine::class);
        $engine->submit($request, $this->admin);
        $engine->managerApprove($request, $this->manager, true, null);

        return $request->refresh();
    }

    private function task(ClearanceRequest $request, int $sequence): ClearanceWorkflowTask
    {
        return $request->tasks()->where('sequence', $sequence)->firstOrFail();
    }

    /** Every item answered with $status, optionally one item overridden. */
    private function answers(ClearanceWorkflowTask $task, string $status = 'cleared', array $override = []): array
    {
        $items = [];
        foreach ($task->items as $item) {
            $items[$item->id] = $override[$item->name] ?? ['status' => $status, 'note' => null];
        }

        return ['cycle' => $task->cycle, 'items' => $items, 'department_comment' => 'Checked'];
    }

    public function test_first_department_sees_the_task_and_the_next_one_does_not(): void
    {
        $request = $this->approvedRequest();

        $this->actingAs($this->finance)->get('/tasks')->assertOk()->assertSee($request->request_number);
        $this->actingAs($this->it)->get('/tasks')->assertOk()->assertDontSee($request->request_number);
    }

    public function test_second_department_cannot_process_before_the_first_finishes(): void
    {
        $request = $this->approvedRequest();
        $itTask = $this->task($request, 2);

        $this->actingAs($this->it)->get("/tasks/{$itTask->id}")->assertForbidden();
        $this->actingAs($this->it)->post("/tasks/{$itTask->id}/submit", $this->answers($itTask))->assertForbidden();

        $this->assertSame(TaskStatus::Pending, $itTask->fresh()->status);
    }

    public function test_one_assigned_user_completes_the_department_and_the_next_one_starts(): void
    {
        $request = $this->approvedRequest();
        $finTask = $this->task($request, 1);

        $this->actingAs($this->finance)->get("/tasks/{$finTask->id}")->assertOk()->assertSee('Petty Cash')->assertSee('Submit clearance');
        $this->actingAs($this->finance)->post("/tasks/{$finTask->id}/submit", $this->answers($finTask))->assertRedirect('/tasks');

        $finTask->refresh();
        $this->assertSame(TaskStatus::Approved, $finTask->status);
        $this->assertSame($this->finance->id, $finTask->completed_by);
        $this->assertSame('Checked', $finTask->department_comment);
        $this->assertSame(4, $finTask->items->filter(fn ($i) => $i->responseFor()?->status->value === 'cleared')->count());

        $this->assertSame(TaskStatus::InProgress, $this->task($request, 2)->status);
        $this->assertSame($this->task($request, 2)->id, $request->fresh()->current_task_id);
    }

    public function test_other_assigned_users_cannot_submit_an_already_completed_task(): void
    {
        $request = $this->approvedRequest();
        $finTask = $this->task($request, 1);

        $this->actingAs($this->finance)->post("/tasks/{$finTask->id}/submit", $this->answers($finTask));
        $this->actingAs($this->finance2)->post("/tasks/{$finTask->id}/submit", $this->answers($finTask))->assertForbidden();

        $this->assertSame($this->finance->id, $finTask->fresh()->completed_by);
    }

    public function test_engine_rejects_a_second_submission_even_without_the_policy(): void
    {
        $request = $this->approvedRequest();
        $finTask = $this->task($request, 1);
        $answers = collect($this->answers($finTask)['items'])->all();
        $engine = app(WorkflowEngine::class);

        $engine->submitDepartment($finTask, $this->finance, $answers, null, 1);

        $this->expectException(InvalidTransitionException::class);
        $engine->submitDepartment($finTask->fresh(), $this->finance2, $answers, null, 1);
    }

    public function test_every_item_needs_a_status_and_issue_needs_a_note(): void
    {
        $request = $this->approvedRequest();
        $finTask = $this->task($request, 1);
        $payload = $this->answers($finTask);
        $first = array_key_first($payload['items']);

        unset($payload['items'][$first]);
        $this->actingAs($this->finance)->post("/tasks/{$finTask->id}/submit", $payload)->assertSessionHasErrors("items.{$first}.status");

        $payload = $this->answers($finTask, override: ['Loans' => ['status' => 'issue_found', 'note' => '']]);
        $loans = $finTask->items->firstWhere('name', 'Loans')->id;
        $this->actingAs($this->finance)->post("/tasks/{$finTask->id}/submit", $payload)->assertSessionHasErrors("items.{$loans}.note");

        $this->assertSame(TaskStatus::InProgress, $finTask->fresh()->status);
    }

    public function test_not_applicable_is_an_explicit_answer(): void
    {
        $request = $this->approvedRequest();
        $finTask = $this->task($request, 1);

        $this->actingAs($this->finance)->post("/tasks/{$finTask->id}/submit", $this->answers($finTask, 'not_applicable'))->assertSessionHasNoErrors();

        $this->assertSame(TaskStatus::Approved, $finTask->fresh()->status);
    }

    public function test_issue_found_routes_to_hr_and_pauses_the_workflow(): void
    {
        $request = $this->approvedRequest();
        $finTask = $this->task($request, 1);

        $this->actingAs($this->finance)->post("/tasks/{$finTask->id}/submit",
            $this->answers($finTask, override: ['Loans' => ['status' => 'issue_found', 'note' => 'Loan of 5,000 SAR outstanding']]))
            ->assertRedirect('/tasks');

        $this->assertSame(RequestStatus::PendingHrReview, $request->fresh()->status);
        $this->assertSame(TaskStatus::PendingHrReview, $finTask->fresh()->status);
        $this->assertSame(TaskStatus::Pending, $this->task($request, 2)->status, 'IT must not start');

        $review = ClearanceIssueReview::firstOrFail();
        $this->assertSame(IssueReviewStatus::Open, $review->status);

        $this->actingAs($this->hr)->get('/issues')->assertOk()->assertSee($request->request_number);
        $this->actingAs($this->hr)->get("/issues/{$review->id}")->assertOk()->assertSee('Loan of 5,000 SAR outstanding');
    }

    public function test_hr_resolves_the_issue_and_the_workflow_continues(): void
    {
        $request = $this->approvedRequest();
        $finTask = $this->task($request, 1);
        $this->actingAs($this->finance)->post("/tasks/{$finTask->id}/submit",
            $this->answers($finTask, override: ['Loans' => ['status' => 'issue_found', 'note' => 'Loan outstanding']]));
        $review = ClearanceIssueReview::firstOrFail();

        $this->actingAs($this->hr)->post("/issues/{$review->id}/resolve", [])->assertSessionHasErrors('hr_comment');

        $this->actingAs($this->hr)->post("/issues/{$review->id}/resolve", ['hr_comment' => 'Deducted from final settlement'])
            ->assertRedirect('/issues');

        $this->assertSame(IssueReviewStatus::Resolved, $review->fresh()->status);
        $this->assertSame($this->hr->id, $review->fresh()->decided_by);
        $this->assertSame(TaskStatus::Approved, $finTask->fresh()->status);
        $this->assertSame($this->finance->id, $finTask->fresh()->completed_by);
        $this->assertSame(RequestStatus::InDepartmentClearance, $request->fresh()->status);
        $this->assertSame(TaskStatus::InProgress, $this->task($request, 2)->status);
    }

    public function test_hr_returns_the_issue_and_the_department_resubmits(): void
    {
        $request = $this->approvedRequest();
        $finTask = $this->task($request, 1);
        $this->actingAs($this->finance)->post("/tasks/{$finTask->id}/submit",
            $this->answers($finTask, override: ['Loans' => ['status' => 'issue_found', 'note' => 'Loan outstanding']]));
        $review = ClearanceIssueReview::firstOrFail();

        $this->actingAs($this->hr)->post("/issues/{$review->id}/return", ['hr_comment' => 'Loan was paid yesterday, please re-check'])
            ->assertRedirect('/issues');

        $finTask->refresh();
        $this->assertSame(TaskStatus::ReturnedToDepartment, $finTask->status);
        $this->assertSame(2, $finTask->cycle);
        $this->assertSame(RequestStatus::InDepartmentClearance, $request->fresh()->status);
        $this->assertSame(TaskStatus::Pending, $this->task($request, 2)->status, 'IT still waits');

        // Department sees the return reason and its previous answers, then resubmits cleanly.
        $this->actingAs($this->finance)->get("/tasks/{$finTask->id}")
            ->assertSee('HR returned this clearance for correction')
            ->assertSee('Loan was paid yesterday, please re-check')
            ->assertSee('Loan outstanding');

        $this->actingAs($this->finance)->post("/tasks/{$finTask->id}/submit", $this->answers($finTask))->assertSessionHasNoErrors();

        $finTask->refresh();
        $this->assertSame(TaskStatus::Approved, $finTask->status);
        $loans = $finTask->items->firstWhere('name', 'Loans');
        $this->assertSame('issue_found', $loans->responseFor(1)->status->value, 'first answer kept');
        $this->assertSame('cleared', $loans->responseFor(2)->status->value);
        $this->assertSame(TaskStatus::InProgress, $this->task($request, 2)->status);
    }

    public function test_a_resubmission_with_another_issue_goes_back_to_hr(): void
    {
        $request = $this->approvedRequest();
        $finTask = $this->task($request, 1);
        $issue = ['Loans' => ['status' => 'issue_found', 'note' => 'Still outstanding']];
        $this->actingAs($this->finance)->post("/tasks/{$finTask->id}/submit", $this->answers($finTask, override: $issue));
        $this->actingAs($this->hr)->post('/issues/'.ClearanceIssueReview::first()->id.'/return', ['hr_comment' => 'Re-check']);

        $this->actingAs($this->finance)->post("/tasks/{$finTask->id}/submit", $this->answers($finTask->fresh(), override: $issue));

        $this->assertSame(RequestStatus::PendingHrReview, $request->fresh()->status);
        $this->assertSame(2, ClearanceIssueReview::count());
        $this->assertSame(1, ClearanceIssueReview::where('status', 'open')->count());
    }

    public function test_an_issue_cannot_be_decided_twice(): void
    {
        $request = $this->approvedRequest();
        $finTask = $this->task($request, 1);
        $this->actingAs($this->finance)->post("/tasks/{$finTask->id}/submit",
            $this->answers($finTask, override: ['Loans' => ['status' => 'issue_found', 'note' => 'x']]));
        $review = ClearanceIssueReview::firstOrFail();

        $this->actingAs($this->hr)->post("/issues/{$review->id}/resolve", ['hr_comment' => 'ok']);
        $this->actingAs($this->hr)->from("/issues/{$review->id}")->post("/issues/{$review->id}/return", ['hr_comment' => 'no'])
            ->assertSessionHas('warning');

        $this->assertSame(IssueReviewStatus::Resolved, $review->fresh()->status);
    }

    public function test_last_department_completes_the_request_automatically(): void
    {
        $request = $this->approvedRequest();

        foreach ([1 => $this->finance, 2 => $this->it, 3 => $this->hrDept] as $seq => $user) {
            $task = $this->task($request, $seq);
            $this->actingAs($user)->post("/tasks/{$task->id}/submit", $this->answers($task))->assertSessionHasNoErrors();
        }

        $request->refresh();
        $this->assertSame(RequestStatus::Completed, $request->status);
        $this->assertNotNull($request->completed_at);
        $this->assertNull($request->current_task_id);

        $this->actingAs($this->admin)->get("/requests/{$request->id}/print")
            ->assertOk()->assertSee('Completed')->assertSee('Fatima Finance')->assertSee('Hassan HR');
    }

    public function test_all_assigned_users_mode_waits_for_everyone(): void
    {
        $this->configure('all');
        $request = $this->approvedRequest();
        $finTask = $this->task($request, 1);

        $this->actingAs($this->finance)->post("/tasks/{$finTask->id}/submit", $this->answers($finTask))->assertSessionHasNoErrors();
        $this->assertSame(TaskStatus::InProgress, $finTask->fresh()->status);
        $this->actingAs($this->finance)->post("/tasks/{$finTask->id}/submit", $this->answers($finTask))->assertForbidden();

        $this->actingAs($this->finance2)->post("/tasks/{$finTask->id}/submit", $this->answers($finTask))->assertSessionHasNoErrors();
        $this->assertSame(TaskStatus::Approved, $finTask->fresh()->status);
        $this->assertSame(TaskStatus::InProgress, $this->task($request, 2)->status);
    }

    public function test_unassigned_users_cannot_see_or_process_tasks(): void
    {
        $request = $this->approvedRequest();
        $finTask = $this->task($request, 1);
        $stranger = User::factory()->create()->assignRole(Access::ROLE_DEPARTMENT);

        $this->actingAs($stranger)->get("/tasks/{$finTask->id}")->assertForbidden();
        $this->actingAs($stranger)->post("/tasks/{$finTask->id}/submit", $this->answers($finTask))->assertForbidden();
        $this->actingAs($stranger)->get("/requests/{$request->id}")->assertForbidden();
        $this->actingAs($this->manager)->post("/tasks/{$finTask->id}/submit", $this->answers($finTask))->assertForbidden();
    }

    public function test_stale_form_is_refused(): void
    {
        $request = $this->approvedRequest();
        $finTask = $this->task($request, 1);
        $payload = $this->answers($finTask);
        $payload['cycle'] = 5;

        $this->actingAs($this->finance)->from("/tasks/{$finTask->id}")->post("/tasks/{$finTask->id}/submit", $payload)->assertSessionHas('warning');
        $this->assertSame(TaskStatus::InProgress, $finTask->fresh()->status);
    }

    public function test_assigned_department_user_can_open_the_request_once_their_turn_came(): void
    {
        $request = $this->approvedRequest();

        $this->actingAs($this->finance)->get("/requests/{$request->id}")->assertOk();
        $this->actingAs($this->it)->get("/requests/{$request->id}")->assertForbidden();
    }
}
