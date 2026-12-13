<?php

namespace Tests\Feature\Workflow;

use App\Models\ClearanceIssueReview;
use App\Models\ClearanceRequest;
use App\Models\Department;
use App\Models\User;
use App\Notifications\WorkflowNotification;
use App\Services\ClearanceRequestService;
use App\Services\Workflow\WorkflowConfigurationService;
use App\Services\Workflow\WorkflowEngine;
use App\Support\Access;
use Database\Seeders\DepartmentsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationsTest extends TestCase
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

    public function test_each_person_is_notified_when_it_is_their_turn_with_a_direct_link(): void
    {
        Notification::fake();
        $request = $this->draft();

        $this->engine->submit($request, $this->admin);
        Notification::assertSentTo($this->manager, WorkflowNotification::class, function ($n, $channels) use ($request) {
            return $n->kind === 'approval_needed'
                && $n->params['number'] === $request->request_number
                && $n->url === route('requests.show', $request).'#decision';
        });
        Notification::assertSentTo($this->manager, WorkflowNotification::class, fn ($n, $channels) => $channels === ['mail']);
        Notification::assertSentTo($this->manager, WorkflowNotification::class, fn ($n, $channels) => $channels === ['database']);

        $this->engine->managerApprove($request, $this->manager, true, null);
        $finTask = $request->tasks()->where('sequence', 1)->first();
        Notification::assertSentTo($this->finance, WorkflowNotification::class, fn ($n) => $n->kind === 'task_ready' && $n->url === route('tasks.show', $finTask));
        Notification::assertNotSentTo($this->it, WorkflowNotification::class);

        $this->answer($finTask, issue: true);
        $review = ClearanceIssueReview::first();
        Notification::assertSentTo([$this->hr, $this->admin], WorkflowNotification::class, fn ($n) => $n->kind === 'issue_raised' && $n->url === route('issues.show', $review));

        $this->engine->returnIssue($review, $this->hr, 'Re-check');
        Notification::assertSentTo($this->finance, WorkflowNotification::class, fn ($n) => $n->kind === 'issue_returned' && $n->params['note'] === 'Re-check');

        $this->answer($finTask);
        $itTask = $request->tasks()->where('sequence', 2)->first();
        Notification::assertSentTo($this->it, WorkflowNotification::class, fn ($n) => $n->kind === 'task_ready' && $n->url === route('tasks.show', $itTask));

        $this->answer($itTask);
        Notification::assertSentTo([$this->hr, $this->admin], WorkflowNotification::class, fn ($n) => $n->kind === 'completed');
    }

    public function test_requester_is_told_when_the_manager_rejects(): void
    {
        Notification::fake();
        $request = $this->draft();
        $this->engine->submit($request, $this->admin);
        $this->engine->managerReject($request, $this->manager, null, 'Not yet');

        Notification::assertSentTo($this->admin, WorkflowNotification::class, fn ($n) => $n->kind === 'manager_rejected' && $n->params['reason'] === 'Not yet');
    }

    public function test_email_contains_the_request_number_and_the_link(): void
    {
        $request = $this->draft();
        $notification = new WorkflowNotification('approval_needed', 'Approval needed: :number', 'Please review.', ['number' => $request->request_number], route('requests.show', $request), 'Review and approve', $request);

        $html = (string) $notification->toMail($this->manager)->render();

        $this->assertStringContainsString($request->request_number, $html);
        $this->assertStringContainsString(route('requests.show', $request), $html);
        $this->assertStringContainsString('Review and approve', $html);
        $this->assertStringContainsString('Ahmed Saleh', $html);
    }

    public function test_emails_can_be_switched_off(): void
    {
        config(['clearance.mail_notifications' => false]);
        Notification::fake();
        $this->engine->submit($this->draft(), $this->admin);

        Notification::assertSentTo($this->manager, WorkflowNotification::class, fn ($n, $channels) => $channels === ['database']);
        Notification::assertNotSentTo($this->manager, WorkflowNotification::class, fn ($n, $channels) => $channels === ['mail']);
    }

    public function test_a_failing_mail_server_does_not_break_the_workflow(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 1]);
        $request = $this->draft();

        $this->engine->submit($request, $this->admin);

        $this->assertSame('pending_manager_approval', $request->fresh()->status->value);
        $this->assertSame(1, $this->manager->notifications()->count(), 'in-app copy kept');
    }

    public function test_bell_shows_unread_and_opening_marks_read_and_redirects(): void
    {
        $request = $this->draft();
        config(['clearance.mail_notifications' => false]);
        $this->engine->submit($request, $this->admin);
        $notification = $this->manager->notifications()->first();

        $this->actingAs($this->manager)->get('/dashboard')->assertSee('Approval needed: '.$request->request_number);

        $this->actingAs($this->manager)->get("/notifications/{$notification->id}/open")
            ->assertRedirect(route('requests.show', $request).'#decision');
        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($this->manager)->get('/notifications')->assertOk()->assertSee($request->request_number);
    }

    public function test_users_cannot_open_other_peoples_notifications(): void
    {
        config(['clearance.mail_notifications' => false]);
        $this->engine->submit($this->draft(), $this->admin);
        $id = $this->manager->notifications()->first()->id;

        $this->actingAs($this->finance)->get("/notifications/{$id}/open")->assertNotFound();
    }
}
