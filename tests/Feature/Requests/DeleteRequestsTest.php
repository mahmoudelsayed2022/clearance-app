<?php

namespace Tests\Feature\Requests;

use App\Models\ClearanceItemResponse;
use App\Models\ClearanceRequest;
use App\Models\ClearanceRequestItem;
use App\Models\ClearanceWorkflowTask;
use App\Models\Department;
use App\Models\User;
use App\Models\WorkflowConfiguration;
use App\Services\ClearanceRequestService;
use App\Services\Workflow\WorkflowConfigurationService;
use App\Services\Workflow\WorkflowEngine;
use App\Support\Access;
use Database\Seeders\DepartmentsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DeleteRequestsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $hr;

    private User $manager;

    private User $finance;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->userWithRoles(Access::ROLE_ADMIN);
        $this->hr = User::factory()->create()->assignRole(Access::ROLE_HR);
        $this->manager = User::factory()->create()->assignRole(Access::ROLE_MANAGER);
        $this->finance = User::factory()->create()->assignRole(Access::ROLE_DEPARTMENT);
        $this->seed(DepartmentsSeeder::class);

        app(WorkflowConfigurationService::class)->saveNewVersion([[
            'department_id' => Department::where('code', 'FIN')->value('id'),
            'participates' => true, 'approval_mode' => 'any', 'users' => [$this->finance->id],
        ]], $this->admin);
    }

    /** A request that went through the workflow, with answers saved. */
    private function workedRequest(): ClearanceRequest
    {
        $dept = Department::query()->firstOrCreate(['code' => 'SALES'], ['name' => 'Sales', 'manager_id' => $this->manager->id]);
        $request = app(ClearanceRequestService::class)->createDraft([
            'request_date' => now()->toDateString(), 'employee_code' => 'E1', 'employee_name' => 'Test Person',
            'employee_department_id' => $dept->id, 'clearance_reason' => 'resignation',
        ], $this->admin);
        $engine = app(WorkflowEngine::class);
        $engine->submit($request, $this->admin);
        $engine->managerApprove($request, $this->manager, true, null);
        $task = $request->tasks()->first();
        $engine->submitDepartment($task, $this->finance, $task->items->mapWithKeys(fn ($i) => [$i->id => ['status' => 'cleared', 'note' => null]])->all(), null, 1);

        return $request->refresh();
    }

    public function test_admin_deletes_one_request_with_everything_attached(): void
    {
        $doomed = $this->workedRequest();
        $kept = $this->workedRequest();

        $this->actingAs($this->admin)->delete("/requests/{$doomed->id}")
            ->assertRedirect('/requests')->assertSessionHas('success');

        $this->assertNull(ClearanceRequest::find($doomed->id));
        $this->assertSame(0, ClearanceWorkflowTask::where('clearance_request_id', $doomed->id)->count());
        $this->assertSame(0, ClearanceRequestItem::where('clearance_request_id', $doomed->id)->count());
        $this->assertNotNull(ClearanceRequest::find($kept->id));
        $this->assertSame(4, ClearanceItemResponse::count(), 'only the kept request\'s 4 Finance answers remain');
    }

    public function test_admin_deletes_all_requests_and_numbering_restarts(): void
    {
        $this->workedRequest();
        $this->workedRequest();

        $this->actingAs($this->admin)->delete('/requests/delete-all', ['confirmation' => 'DELETE'])
            ->assertRedirect('/requests')->assertSessionHas('success');

        $this->assertSame(0, ClearanceRequest::count());
        $this->assertSame(0, ClearanceWorkflowTask::count());
        $this->assertSame(0, ClearanceItemResponse::count());
        $this->assertSame(0, DB::table('request_number_sequences')->count());

        // Setup data is untouched.
        $this->assertSame(4, User::count());
        $this->assertSame(3, Department::where('code', '!=', 'SALES')->count());
        $this->assertNotNull(WorkflowConfiguration::current());

        $this->assertStringEndsWith('-00001', $this->workedRequest()->request_number);
    }

    public function test_delete_all_requires_typing_delete(): void
    {
        $this->workedRequest();

        $this->actingAs($this->admin)->delete('/requests/delete-all', ['confirmation' => 'delete'])->assertSessionHasErrors('confirmation');
        $this->actingAs($this->admin)->delete('/requests/delete-all', [])->assertSessionHasErrors('confirmation');

        $this->assertSame(1, ClearanceRequest::count());
    }

    public function test_only_admins_can_delete(): void
    {
        $request = $this->workedRequest();

        foreach ([$this->hr, $this->manager, $this->finance] as $user) {
            $this->actingAs($user)->delete("/requests/{$request->id}")->assertForbidden();
            $this->actingAs($user)->delete('/requests/delete-all', ['confirmation' => 'DELETE'])->assertForbidden();
        }

        $this->assertSame(1, ClearanceRequest::count());
    }

    public function test_delete_buttons_are_shown_to_admins_only(): void
    {
        $request = $this->workedRequest();

        $this->actingAs($this->admin)->get('/requests')->assertSee('Delete all requests');
        $this->actingAs($this->admin)->get("/requests/{$request->id}")->assertSee('permanently');
        $this->actingAs($this->hr)->get('/requests')->assertDontSee('Delete all requests');
        $this->actingAs($this->hr)->get("/requests/{$request->id}")->assertDontSee('permanently');
    }
}
