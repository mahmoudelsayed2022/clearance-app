<?php

namespace Tests\Feature\Requests;

use App\Enums\IssueReviewStatus;
use App\Enums\RequestStatus;
use App\Enums\TaskStatus;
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

class CancelRequestTest extends TestCase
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

    public function test_hr_cancels_a_request_in_department_clearance_and_it_leaves_every_queue(): void
    {
        config(['clearance.mail_notifications' => false]);
        $r = $this->draft();
        $this->engine->submit($r, $this->admin);
        $this->engine->managerApprove($r, $this->manager, true, null);
        $finTask = $r->tasks()->where('sequence', 1)->first();

        $this->actingAs($this->hr)->post("/requests/{$r->id}/cancel", ['cancel_reason' => 'Employee withdrew the resignation'])
            ->assertRedirect("/requests/{$r->id}");

        $r->refresh();
        $this->assertSame(RequestStatus::Cancelled, $r->status);
        $this->assertSame($this->hr->id, $r->cancelled_by);
        $this->assertNull($r->current_task_id);
        $this->assertSame([TaskStatus::Cancelled], $r->tasks->pluck('status')->unique()->values()->all());

        $this->actingAs($this->finance)->get('/tasks')->assertViewHas('tasks', fn ($t) => $t->isEmpty());
        $this->actingAs($this->finance)->post("/tasks/{$finTask->id}/submit", $this->answersFor($finTask))->assertForbidden();
        $this->assertTrue($this->finance->notifications()->where('data->kind', 'cancelled')->exists());
        $this->actingAs($this->admin)->get("/requests/{$r->id}")->assertSee('Employee withdrew the resignation')->assertDontSee('id="cancelModal"', false);
    }

    public function test_cancelling_while_hr_reviews_an_issue_closes_the_issue(): void
    {
        config(['clearance.mail_notifications' => false]);
        $r = $this->draft();
        $this->engine->submit($r, $this->admin);
        $this->engine->managerApprove($r, $this->manager, true, null);
        $finTask = $r->tasks()->where('sequence', 1)->first();
        $this->actingAs($this->finance)->post("/tasks/{$finTask->id}/submit", $this->answersFor($finTask, 'Laptop not returned'));

        $this->engine->cancel($r->fresh(), $this->admin, 'Duplicate');

        $this->assertSame(IssueReviewStatus::Cancelled, $r->issueReviews()->first()->status);
        $this->actingAs($this->hr)->get('/issues')->assertViewHas('openCount', 0);
    }

    public function test_the_manager_is_told_when_a_request_waiting_for_them_is_cancelled(): void
    {
        config(['clearance.mail_notifications' => false]);
        $r = $this->draft();
        $this->engine->submit($r, $this->admin);
        $this->actingAs($this->admin)->post("/requests/{$r->id}/cancel", ['cancel_reason' => 'Wrong employee']);

        $this->assertTrue($this->manager->notifications()->where('data->kind', 'cancelled')->exists());
        $this->assertSame(0, ClearanceRequest::query()->awaitingManager($this->manager)->count());
    }

    public function test_reason_is_required_and_final_requests_cannot_be_cancelled(): void
    {
        $r = $this->draft();
        $this->actingAs($this->hr)->post("/requests/{$r->id}/cancel", ['cancel_reason' => ''])->assertSessionHasErrors('cancel_reason');

        $this->engine->cancel($r, $this->hr, 'Not needed');
        $this->actingAs($this->hr)->post("/requests/{$r->id}/cancel", ['cancel_reason' => 'Again'])->assertForbidden();
    }

    public function test_only_hr_and_admins_can_cancel(): void
    {
        $r = $this->draft();
        $this->engine->submit($r, $this->admin);

        foreach ([$this->manager, $this->finance] as $user) {
            $this->actingAs($user)->post("/requests/{$r->id}/cancel", ['cancel_reason' => 'No'])->assertForbidden();
        }
        $this->actingAs($this->manager)->get("/requests/{$r->id}")->assertDontSee('Cancel request');
        $this->actingAs($this->hr)->get("/requests/{$r->id}")->assertSee('Cancel request');
    }
}
