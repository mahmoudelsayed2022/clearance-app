<?php

namespace Tests\Feature\Requests;

use App\Enums\ClearanceReason;
use App\Enums\RequestStatus;
use App\Models\ClearanceRequest;
use App\Models\Department;
use App\Models\User;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClearanceRequestDraftTest extends TestCase
{
    use RefreshDatabase;

    private User $hr;

    private User $manager;

    private Department $sales;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hr = $this->userWithRoles(Access::ROLE_HR);
        $this->manager = User::factory()->create()->assignRole(Access::ROLE_MANAGER);
        $this->sales = Department::factory()->create(['code' => 'SALES', 'name' => 'Sales Department', 'manager_id' => $this->manager->id]);
    }

    /** @return array<string, mixed> */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'request_date' => now()->toDateString(),
            'employee_code' => 'EMP-1001',
            'employee_name' => 'Ahmed Saleh',
            'employee_department_id' => $this->sales->id,
            'clearance_reason' => 'resignation',
            'hr_notes' => 'Last working day is the 31st.',
        ], $overrides);
    }

    public function test_hr_can_open_the_form_and_sees_managers(): void
    {
        $this->actingAs($this->hr)->get('/requests/create')
            ->assertOk()
            ->assertSee('New Clearance Request')
            ->assertSee('Sales Department')
            ->assertSee($this->manager->name);
    }

    public function test_hr_creates_a_draft_with_an_automatic_number(): void
    {
        $response = $this->actingAs($this->hr)->post('/requests', $this->validData());

        $request = ClearanceRequest::firstOrFail();
        $response->assertRedirect(route('requests.show', $request));

        $this->assertSame(sprintf('CLR-%d-00001', now()->year), $request->request_number);
        $this->assertSame(RequestStatus::Draft, $request->status);
        $this->assertSame($this->hr->id, $request->created_by);
        $this->assertSame('Ahmed Saleh', $request->employee_name);
        $this->assertSame($this->sales->id, $request->employee_department_id);
        $this->assertSame('Sales Department', $request->employee_department);
        $this->assertSame($this->manager->id, $request->reporting_manager_id, 'manager comes from the department');
    }

    public function test_end_of_contract_is_a_clearance_reason_in_both_languages(): void
    {
        $this->actingAs($this->hr)->get('/requests/create')->assertSee('End of Contract');

        $this->actingAs($this->hr)->post('/requests', $this->validData(['clearance_reason' => 'contract_end']))->assertSessionHasNoErrors();
        $request = ClearanceRequest::firstOrFail();
        $this->assertSame(ClearanceReason::ContractEnd, $request->clearance_reason);

        $this->actingAs($this->hr)->get('/requests?reason=contract_end')->assertSee($request->request_number);

        app()->setLocale('ar');
        $this->assertSame('انتهاء العقد', $request->clearance_reason->label());
    }

    public function test_request_numbers_increase_one_by_one(): void
    {
        $this->actingAs($this->hr)->post('/requests', $this->validData());
        $this->actingAs($this->hr)->post('/requests', $this->validData(['employee_code' => 'EMP-1002']));

        $this->assertSame(
            [sprintf('CLR-%d-00001', now()->year), sprintf('CLR-%d-00002', now()->year)],
            ClearanceRequest::orderBy('id')->pluck('request_number')->all(),
        );
    }

    public function test_required_fields_are_validated(): void
    {
        $this->actingAs($this->hr)
            ->post('/requests', [])
            ->assertSessionHasErrors(['request_date', 'employee_code', 'employee_name', 'employee_department_id', 'clearance_reason']);

        $this->assertSame(0, ClearanceRequest::count());
    }

    public function test_reason_must_be_one_of_the_four_options(): void
    {
        $this->actingAs($this->hr)
            ->post('/requests', $this->validData(['clearance_reason' => 'holiday']))
            ->assertSessionHasErrors('clearance_reason');
    }

    public function test_request_date_cannot_be_in_the_future(): void
    {
        $this->actingAs($this->hr)
            ->post('/requests', $this->validData(['request_date' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors('request_date');
    }

    public function test_department_without_a_manager_is_rejected(): void
    {
        $noManager = Department::factory()->create(['manager_id' => null]);

        $this->actingAs($this->hr)
            ->post('/requests', $this->validData(['employee_department_id' => $noManager->id]))
            ->assertSessionHasErrors('employee_department_id');
    }

    public function test_department_whose_manager_is_inactive_is_rejected(): void
    {
        $this->manager->update(['is_active' => false]);

        $this->actingAs($this->hr)
            ->post('/requests', $this->validData())
            ->assertSessionHasErrors('employee_department_id');
    }

    public function test_inactive_department_cannot_be_chosen(): void
    {
        $this->sales->update(['is_active' => false]);

        $this->actingAs($this->hr)
            ->post('/requests', $this->validData())
            ->assertSessionHasErrors('employee_department_id');
    }

    public function test_reporting_manager_cannot_be_chosen_by_hand(): void
    {
        $other = User::factory()->create()->assignRole(Access::ROLE_MANAGER);

        $this->actingAs($this->hr)->post('/requests', $this->validData(['reporting_manager_id' => $other->id]));

        $this->assertSame($this->manager->id, ClearanceRequest::firstOrFail()->reporting_manager_id);
    }

    public function test_admin_can_create_a_request_too(): void
    {
        $admin = User::factory()->create()->assignRole(Access::ROLE_ADMIN);

        $this->actingAs($admin)->post('/requests', $this->validData())->assertRedirect();

        $this->assertSame($admin->id, ClearanceRequest::firstOrFail()->created_by);
    }

    public function test_only_hr_and_admins_can_create_requests(): void
    {
        foreach ([Access::ROLE_MANAGER, Access::ROLE_DEPARTMENT] as $role) {
            $user = User::factory()->create()->assignRole($role);

            $this->actingAs($user)->get('/requests/create')->assertForbidden();
            $this->actingAs($user)->post('/requests', $this->validData())->assertForbidden();
        }

        $this->assertSame(0, ClearanceRequest::count());
    }

    public function test_status_and_number_cannot_be_injected(): void
    {
        $this->actingAs($this->hr)->post('/requests', $this->validData([
            'status' => 'completed',
            'request_number' => 'HACK-1',
            'created_by' => $this->manager->id,
        ]));

        $request = ClearanceRequest::firstOrFail();
        $this->assertSame(RequestStatus::Draft, $request->status);
        $this->assertStringStartsWith('CLR-', $request->request_number);
        $this->assertSame($this->hr->id, $request->created_by);
    }

    public function test_hr_can_edit_a_draft(): void
    {
        $this->actingAs($this->hr)->post('/requests', $this->validData());
        $request = ClearanceRequest::firstOrFail();

        $this->actingAs($this->hr)->get("/requests/{$request->id}/edit")->assertOk();

        $this->actingAs($this->hr)
            ->put("/requests/{$request->id}", $this->validData(['employee_name' => 'Ahmed S. Saleh']))
            ->assertRedirect(route('requests.show', $request));

        $request->refresh();
        $this->assertSame('Ahmed S. Saleh', $request->employee_name);
        $this->assertSame($this->hr->id, $request->updated_by);
    }

    public function test_submitted_requests_cannot_be_edited(): void
    {
        $request = ClearanceRequest::factory()->create([
            'status' => RequestStatus::PendingManagerApproval,
            'reporting_manager_id' => $this->manager->id,
        ]);

        $this->actingAs($this->hr)->get("/requests/{$request->id}/edit")->assertRedirect(route('requests.show', $request));
        $this->actingAs($this->hr)->put("/requests/{$request->id}", $this->validData())->assertForbidden();
    }

    public function test_index_lists_and_filters_requests(): void
    {
        ClearanceRequest::factory()->create(['employee_name' => 'Sara Ali', 'employee_code' => 'ZX-777']);
        ClearanceRequest::factory()->create(['employee_name' => 'Omar Khaled', 'status' => RequestStatus::Completed]);

        $this->actingAs($this->hr)->get('/requests')
            ->assertOk()->assertSee('Sara Ali')->assertSee('Omar Khaled');

        $this->actingAs($this->hr)->get('/requests?q=ZX-777')
            ->assertSee('Sara Ali')->assertDontSee('Omar Khaled');

        $this->actingAs($this->hr)->get('/requests?status=completed')
            ->assertSee('Omar Khaled')->assertDontSee('Sara Ali');
    }

    public function test_manager_sees_only_submitted_requests_assigned_to_them(): void
    {
        $draft = ClearanceRequest::factory()->create(['reporting_manager_id' => $this->manager->id]);
        $submitted = ClearanceRequest::factory()->create([
            'reporting_manager_id' => $this->manager->id,
            'status' => RequestStatus::PendingManagerApproval,
        ]);
        $someoneElses = ClearanceRequest::factory()->create(['status' => RequestStatus::PendingManagerApproval]);

        $this->actingAs($this->manager)->get("/requests/{$submitted->id}")->assertOk();
        $this->actingAs($this->manager)->get("/requests/{$draft->id}")->assertForbidden();
        $this->actingAs($this->manager)->get("/requests/{$someoneElses->id}")->assertForbidden();
        $this->actingAs($this->manager)->get('/requests')->assertForbidden();
    }
}
