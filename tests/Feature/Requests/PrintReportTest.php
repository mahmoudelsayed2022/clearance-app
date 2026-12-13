<?php

namespace Tests\Feature\Requests;

use App\Models\ClearanceRequest;
use App\Models\Department;
use App\Models\User;
use App\Services\Workflow\WorkflowConfigurationService;
use App\Services\Workflow\WorkflowEngine;
use App\Support\Access;
use Database\Seeders\DepartmentsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrintReportTest extends TestCase
{
    use RefreshDatabase;

    private User $hr;

    private User $admin;

    private User $manager;

    private ClearanceRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hr = $this->userWithRoles(Access::ROLE_HR);
        $this->admin = User::factory()->create()->assignRole(Access::ROLE_ADMIN);
        $this->manager = User::factory()->create(['name' => 'Mona Manager'])->assignRole(Access::ROLE_MANAGER);
        $this->seed(DepartmentsSeeder::class);
        $sales = Department::factory()->create(['name' => 'Sales Department', 'manager_id' => $this->manager->id]);

        $steps = collect(['FIN', 'IT', 'HR'])->map(fn ($code) => [
            'department_id' => Department::where('code', $code)->value('id'),
            'participates' => true,
            'approval_mode' => 'any',
            'users' => [User::factory()->create()->assignRole(Access::ROLE_DEPARTMENT)->id],
        ])->all();
        app(WorkflowConfigurationService::class)->saveNewVersion($steps, $this->admin);

        $draft = ClearanceRequest::factory()->create([
            'employee_name' => 'Ahmed Saleh',
            'employee_department_id' => $sales->id,
            'employee_department' => $sales->name,
            'reporting_manager_id' => $this->manager->id,
            'created_by' => $this->hr->id,
        ]);
        $engine = app(WorkflowEngine::class);
        $engine->submit($draft, $this->hr);
        $this->request = $engine->managerApprove($draft, $this->manager, true, 'Handover complete');
    }

    public function test_hr_and_admin_can_print_the_report_with_every_department_and_item(): void
    {
        foreach ([$this->hr, $this->admin] as $user) {
            $this->actingAs($user)->get("/requests/{$this->request->id}/print")
                ->assertOk()
                ->assertSee('Employee Clearance Form')
                ->assertSee($this->request->request_number)
                ->assertSee('Ahmed Saleh')
                ->assertSee('Handover complete')
                ->assertSee('Mona Manager')
                ->assertSeeInOrder(['Finance Department', 'Petty Cash', 'Loans', 'Expenses', 'Other Dues', 'IT Department', 'Email', 'Laptop', 'ERP User', 'SIM Card', 'Human Resources Department', 'Exit Interview', 'GOSI', 'Business Cards']);
        }
    }

    public function test_print_button_is_shown_to_hr_and_admin_only(): void
    {
        $this->actingAs($this->hr)->get("/requests/{$this->request->id}")->assertSee('Print report');
        $this->actingAs($this->manager)->get("/requests/{$this->request->id}")->assertDontSee('Print report');
    }

    public function test_others_cannot_print(): void
    {
        $deptUser = User::factory()->create()->assignRole(Access::ROLE_DEPARTMENT);

        $this->actingAs($this->manager)->get("/requests/{$this->request->id}/print")->assertForbidden();
        $this->actingAs($deptUser)->get("/requests/{$this->request->id}/print")->assertForbidden();
    }
}
