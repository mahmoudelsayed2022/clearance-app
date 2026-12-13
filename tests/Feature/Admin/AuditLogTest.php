<?php

namespace Tests\Feature\Admin;

use App\Exceptions\AuditLogIsReadOnly;
use App\Models\AuditLog;
use App\Models\ClearanceRequest;
use App\Models\Department;
use App\Models\User;
use App\Services\ClearanceRequestService;
use App\Services\Workflow\WorkflowConfigurationService;
use App\Services\Workflow\WorkflowEngine;
use App\Support\Access;
use Database\Seeders\DepartmentsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $finance;

    private User $hr;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->userWithRoles(Access::ROLE_ADMIN);
        $this->manager = User::factory()->create(['name' => 'Mona Manager'])->assignRole(Access::ROLE_MANAGER);
        $this->finance = User::factory()->create(['name' => 'Fatima Finance'])->assignRole(Access::ROLE_DEPARTMENT);
        $this->hr = User::factory()->create(['name' => 'Huda HR'])->assignRole(Access::ROLE_HR);
        $this->seed(DepartmentsSeeder::class);
        $this->actingAs($this->admin);

        app(WorkflowConfigurationService::class)->saveNewVersion([[
            'department_id' => Department::where('code', 'FIN')->value('id'),
            'participates' => true, 'approval_mode' => 'any', 'users' => [$this->finance->id],
        ]], $this->admin);
    }

    private function runFullFlow(bool $withIssue = false): ClearanceRequest
    {
        $dept = Department::query()->firstOrCreate(['code' => 'SALES'], ['name' => 'Sales', 'manager_id' => $this->manager->id]);
        $request = app(ClearanceRequestService::class)->createDraft([
            'request_date' => now()->toDateString(), 'employee_code' => 'E1', 'employee_name' => 'Ahmed Saleh',
            'employee_department_id' => $dept->id, 'clearance_reason' => 'resignation',
        ], $this->admin);
        $engine = app(WorkflowEngine::class);
        $engine->submit($request, $this->admin);

        $this->actingAs($this->manager);
        $engine->managerApprove($request, $this->manager, true, 'ok');

        $this->actingAs($this->finance);
        $task = $request->tasks()->first();
        $answers = $task->items->mapWithKeys(fn ($i) => [$i->id => ['status' => 'cleared', 'note' => null]])->all();
        if ($withIssue) {
            $answers[$task->items->first()->id] = ['status' => 'issue_found', 'note' => 'Petty cash missing'];
        }
        $engine->submitDepartment($task, $this->finance, $answers, null, 1);

        if ($withIssue) {
            $this->actingAs($this->hr);
            $engine->resolveIssue($request->issueReviews()->first(), $this->hr, 'Deducted');
        }

        $this->actingAs($this->admin);

        return $request->refresh();
    }

    public function test_the_whole_workflow_is_recorded_in_order(): void
    {
        $request = $this->runFullFlow(withIssue: true);

        $actions = AuditLog::where('clearance_request_id', $request->id)->orderBy('id')->pluck('action')->all();
        $this->assertSame([
            'request.created', 'request.submitted', 'manager.approved', 'task.activated',
            'task.submitted', 'issue.raised', 'issue.resolved', 'task.approved', 'request.completed',
        ], $actions);

        $approved = AuditLog::where('action', 'manager.approved')->first();
        $this->assertSame($this->manager->id, $approved->user_id);
        $this->assertSame('Mona Manager', $approved->user_name);
        $this->assertSame('pending_manager_approval', $approved->old_values['status']);
        $this->assertSame('in_department_clearance', $approved->new_values['status']);

        $completed = AuditLog::where('action', 'request.completed')->first();
        $this->assertNull($completed->user_id, 'completion is done by the system');

        $submitted = AuditLog::where('action', 'task.submitted')->first();
        $this->assertSame('Issue Found — Petty cash missing', $submitted->new_values['items']['Petty Cash']);
        $this->assertSame('Finance Department', $submitted->department_name);
    }

    public function test_admin_changes_are_recorded(): void
    {
        $this->post('/admin/users', ['name' => 'New User', 'email' => 'new@example.com', 'password' => 'secret-123', 'password_confirmation' => 'secret-123', 'roles' => [Access::ROLE_HR], 'is_active' => '1']);
        $user = User::where('email', 'new@example.com')->first();
        $this->put("/admin/users/{$user->id}", ['name' => 'New Name', 'email' => 'new@example.com', 'roles' => [Access::ROLE_HR, Access::ROLE_DEPARTMENT], 'is_active' => '1']);
        $dept = Department::where('code', 'IT')->first();
        $this->patch("/admin/departments/{$dept->id}/toggle-active");

        $this->assertDatabaseHas('audit_logs', ['action' => 'user.created', 'auditable_id' => $user->id]);
        $update = AuditLog::where('action', 'user.updated')->first();
        $this->assertSame('New User', $update->old_values['name']);
        $this->assertSame('New Name', $update->new_values['name']);
        $this->assertContains(Access::ROLE_DEPARTMENT, $update->new_values['roles']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'department.deactivated', 'department_name' => 'IT Department']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'workflow.saved']);
    }

    public function test_deleting_requests_is_recorded_and_history_survives(): void
    {
        $request = $this->runFullFlow();
        $number = $request->request_number;

        $this->delete("/requests/{$request->id}");

        $this->assertDatabaseHas('audit_logs', ['action' => 'request.deleted', 'request_number' => $number, 'user_id' => $this->admin->id]);
        $this->assertGreaterThan(5, AuditLog::where('request_number', $number)->count(), 'earlier entries are kept');

        $this->runFullFlow();
        $this->delete('/requests/delete-all', ['confirmation' => 'DELETE']);
        $this->assertSame(1, AuditLog::where('action', 'request.deleted_all')->first()->old_values['count']);
    }

    public function test_entries_cannot_be_changed_or_deleted(): void
    {
        $log = AuditLog::firstOrFail();

        try {
            $log->update(['description' => 'tampered']);
            $this->fail('Update should be refused');
        } catch (AuditLogIsReadOnly) {
        }

        $this->expectException(QueryException::class);
        DB::table('audit_logs')->where('id', $log->id)->delete();
    }

    public function test_sign_in_is_recorded(): void
    {
        auth()->logout();
        $user = User::factory()->create(['password' => 'pass-12345'])->assignRole(Access::ROLE_HR);

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        $this->post('/login', ['email' => $user->email, 'password' => 'pass-12345']);

        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.failed']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login', 'user_id' => $user->id]);
    }

    public function test_admin_sees_and_filters_the_audit_log(): void
    {
        $request = $this->runFullFlow();

        $this->get('/admin/audit')->assertOk()->assertSee('Manager approved')->assertSee($request->request_number);
        $this->get('/admin/audit?area=manager')->assertOk()->assertSee('Manager approved')->assertDontSee('Workflow saved');
        $this->get('/admin/audit?user='.$this->finance->id)->assertOk()->assertSee('Department submitted')->assertDontSee('Request created');
        $this->get("/requests/{$request->id}")->assertSee('Audit log')->assertSee('Request completed');
    }

    public function test_only_admins_see_the_audit_log(): void
    {
        $request = $this->runFullFlow();

        $this->actingAs($this->hr)->get('/admin/audit')->assertForbidden();
        $this->actingAs($this->hr)->get("/requests/{$request->id}")->assertOk()->assertDontSee('Everything that happened to this request');
    }
}
