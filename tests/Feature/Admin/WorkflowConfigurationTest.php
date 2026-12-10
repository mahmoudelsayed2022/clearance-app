<?php

namespace Tests\Feature\Admin;

use App\Models\Department;
use App\Models\DepartmentClearanceItem;
use App\Models\User;
use App\Models\WorkflowConfiguration;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowConfigurationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Department $it;

    private Department $finance;

    private User $itUser;

    private User $financeUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->userWithRoles(Access::ROLE_ADMIN);
        $this->it = Department::factory()->create(['code' => 'IT', 'name' => 'IT Department']);
        $this->finance = Department::factory()->create(['code' => 'FIN', 'name' => 'Finance Department']);
        DepartmentClearanceItem::factory()->for($this->it)->create();
        DepartmentClearanceItem::factory()->for($this->finance)->create();
        $this->itUser = User::factory()->create()->assignRole(Access::ROLE_DEPARTMENT);
        $this->financeUser = User::factory()->create()->assignRole(Access::ROLE_DEPARTMENT);
    }

    /** @return array<string, mixed> */
    private function payload(array $order, array $overrides = []): array
    {
        $steps = [
            $this->it->id => ['participates' => '1', 'approval_mode' => 'any', 'users' => [$this->itUser->id]],
            $this->finance->id => ['participates' => '1', 'approval_mode' => 'any', 'users' => [$this->financeUser->id]],
        ];

        // Overrides replace whole keys per department (so 'users' => [] really empties the list).
        foreach ($overrides as $departmentId => $fields) {
            $steps[$departmentId] = array_merge($steps[$departmentId], $fields);
        }

        return ['order' => $order, 'steps' => $steps];
    }

    public function test_admin_sees_the_configuration_screen(): void
    {
        $this->actingAs($this->admin)->get('/admin/workflow')
            ->assertOk()->assertSee('Department sequence')->assertSee('IT Department')->assertSee('Not configured yet');
    }

    public function test_saving_creates_an_active_version_in_the_chosen_order(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/workflow', $this->payload([$this->finance->id, $this->it->id]))
            ->assertRedirect('/admin/workflow')
            ->assertSessionHasNoErrors();

        $config = WorkflowConfiguration::current();
        $this->assertSame(1, $config->version);
        $this->assertSame([$this->finance->id, $this->it->id], $config->departments->pluck('department_id')->all());
        $this->assertSame([1, 2], $config->departments->pluck('sequence')->all());
        $this->assertSame([$this->financeUser->id], $config->departments->first()->users->pluck('id')->all());
    }

    public function test_saving_again_archives_the_previous_version(): void
    {
        $this->actingAs($this->admin)->put('/admin/workflow', $this->payload([$this->it->id, $this->finance->id]));
        $this->actingAs($this->admin)->put('/admin/workflow', $this->payload([$this->finance->id, $this->it->id]));

        $this->assertSame(['archived', 'active'], WorkflowConfiguration::orderBy('version')->pluck('status')->all());
        $this->assertSame(2, WorkflowConfiguration::current()->version);
    }

    public function test_a_department_that_takes_part_needs_an_assigned_user(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/workflow', $this->payload([$this->it->id, $this->finance->id], [$this->it->id => ['users' => []]]))
            ->assertSessionHasErrors('workflow');

        $this->assertNull(WorkflowConfiguration::current());
    }

    public function test_assigned_users_must_have_the_department_role(): void
    {
        $hrOnly = User::factory()->create()->assignRole(Access::ROLE_HR);

        $this->actingAs($this->admin)
            ->put('/admin/workflow', $this->payload([$this->it->id, $this->finance->id], [$this->it->id => ['users' => [$hrOnly->id]]]))
            ->assertSessionHasErrors('workflow');
    }

    public function test_a_department_without_active_items_is_rejected(): void
    {
        $this->it->items()->update(['is_active' => false]);

        $this->actingAs($this->admin)
            ->put('/admin/workflow', $this->payload([$this->it->id, $this->finance->id]))
            ->assertSessionHasErrors('workflow');
    }

    public function test_a_department_can_be_left_out(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/workflow', $this->payload([$this->it->id, $this->finance->id], [$this->finance->id => ['participates' => '0', 'users' => []]]))
            ->assertSessionHasNoErrors();

        $config = WorkflowConfiguration::current();
        $this->assertFalse($config->departments->firstWhere('department_id', $this->finance->id)->is_active);
    }

    public function test_at_least_one_department_must_take_part(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/workflow', $this->payload([$this->it->id, $this->finance->id], [
                $this->it->id => ['participates' => '0'],
                $this->finance->id => ['participates' => '0'],
            ]))
            ->assertSessionHasErrors('workflow');
    }

    public function test_only_admins_can_configure_the_workflow(): void
    {
        $hr = User::factory()->create()->assignRole(Access::ROLE_HR);

        $this->actingAs($hr)->get('/admin/workflow')->assertForbidden();
        $this->actingAs($hr)->put('/admin/workflow', $this->payload([$this->it->id]))->assertForbidden();
    }

    public function test_a_valid_saved_workflow_shows_no_warning(): void
    {
        $this->actingAs($this->admin)->put('/admin/workflow', $this->payload([$this->it->id, $this->finance->id]));

        $this->actingAs($this->admin)->get('/admin/workflow')
            ->assertOk()
            ->assertDontSee('HR cannot submit requests until this is fixed');
    }
}
