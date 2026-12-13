<?php

namespace Tests\Feature\Admin;

use App\Models\Department;
use App\Models\DepartmentClearanceItem;
use App\Models\User;
use App\Support\Access;
use Database\Seeders\DepartmentsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->userWithRoles(Access::ROLE_ADMIN);
    }

    public function test_seeder_creates_the_three_departments_from_the_form(): void
    {
        $this->seed(DepartmentsSeeder::class);
        $this->seed(DepartmentsSeeder::class); // running twice must not duplicate

        $this->assertSame(['FIN', 'HR', 'IT'], Department::orderBy('code')->pluck('code')->all());
        $this->assertSame(['Email', 'Laptop', 'ERP User', 'SIM Card'], Department::where('code', 'IT')->first()->items->pluck('name')->all());
        $this->assertSame(4, Department::where('code', 'FIN')->first()->items()->count());
        $this->assertSame(8, Department::where('code', 'HR')->first()->items()->count());
        $this->assertFalse(DepartmentClearanceItem::where('name', 'Keys (If Any)')->first()->is_mandatory);
        $this->assertTrue(DepartmentClearanceItem::where('name', 'GOSI')->first()->is_mandatory);
    }

    public function test_admin_creates_and_edits_a_department(): void
    {
        $this->actingAs($this->admin)->post('/admin/departments', [
            'code' => 'adm', 'name' => 'Administration', 'is_active' => '1',
        ])->assertRedirect();

        $department = Department::where('code', 'ADM')->firstOrFail();
        $this->assertTrue($department->is_active);

        $this->actingAs($this->admin)->put("/admin/departments/{$department->id}", [
            'code' => 'ADM', 'name' => 'Admin Affairs', 'is_active' => '1',
        ])->assertRedirect();

        $this->assertSame('Admin Affairs', $department->fresh()->name);
        $this->actingAs($this->admin)->get('/admin/departments')->assertOk()->assertSee('Admin Affairs');
    }

    public function test_department_code_and_name_must_be_unique(): void
    {
        Department::factory()->create(['code' => 'IT', 'name' => 'IT Department']);

        $this->actingAs($this->admin)->post('/admin/departments', ['code' => 'it', 'name' => 'IT Department'])
            ->assertSessionHasErrors(['code', 'name']);
    }

    public function test_admin_adds_edits_and_deactivates_items(): void
    {
        $department = Department::factory()->create();

        $this->actingAs($this->admin)->post("/admin/departments/{$department->id}/items", [
            'name' => 'Access card', 'is_mandatory' => '1', 'is_active' => '1',
        ])->assertRedirect();

        $item = $department->items()->firstOrFail();
        $this->assertSame(1, $item->sort_order);

        $this->actingAs($this->admin)->put("/admin/departments/{$department->id}/items/{$item->id}", [
            'name' => 'Access card (building)', 'is_mandatory' => '0', 'is_active' => '1',
        ])->assertRedirect();
        $this->assertFalse($item->fresh()->is_mandatory);

        $this->actingAs($this->admin)->patch("/admin/departments/{$department->id}/items/{$item->id}/toggle-active");
        $this->assertFalse($item->fresh()->is_active);
        $this->assertSame(0, $department->activeItems()->count());
    }

    public function test_item_names_are_unique_within_a_department(): void
    {
        $department = Department::factory()->create();
        DepartmentClearanceItem::factory()->for($department)->create(['name' => 'Laptop']);

        $this->actingAs($this->admin)->post("/admin/departments/{$department->id}/items", ['name' => 'Laptop'])
            ->assertSessionHasErrors('name');
    }

    public function test_items_can_be_reordered(): void
    {
        $department = Department::factory()->create();
        $a = DepartmentClearanceItem::factory()->for($department)->create(['sort_order' => 1]);
        $b = DepartmentClearanceItem::factory()->for($department)->create(['sort_order' => 2]);
        $c = DepartmentClearanceItem::factory()->for($department)->create(['sort_order' => 3]);

        $this->actingAs($this->admin)->postJson("/admin/departments/{$department->id}/items/reorder", ['items' => [$c->id, $a->id, $b->id]])
            ->assertOk();

        $this->assertSame([$c->id, $a->id, $b->id], $department->items()->pluck('id')->all());
    }

    public function test_reorder_rejects_items_from_another_department(): void
    {
        $department = Department::factory()->create();
        $mine = DepartmentClearanceItem::factory()->for($department)->create();
        $foreign = DepartmentClearanceItem::factory()->create();

        $this->actingAs($this->admin)->postJson("/admin/departments/{$department->id}/items/reorder", ['items' => [$mine->id, $foreign->id]])
            ->assertStatus(422);
    }

    public function test_item_of_another_department_cannot_be_edited_through_this_one(): void
    {
        $department = Department::factory()->create();
        $foreign = DepartmentClearanceItem::factory()->create();

        $this->actingAs($this->admin)->put("/admin/departments/{$department->id}/items/{$foreign->id}", ['name' => 'X'])
            ->assertNotFound();
    }

    public function test_non_admins_cannot_manage_departments(): void
    {
        $hr = User::factory()->create()->assignRole(Access::ROLE_HR);
        $department = Department::factory()->create();

        $this->actingAs($hr)->get('/admin/departments')->assertForbidden();
        $this->actingAs($hr)->post("/admin/departments/{$department->id}/items", ['name' => 'X'])->assertForbidden();
    }

    public function test_admin_sets_a_department_manager(): void
    {
        $department = Department::factory()->create();
        $manager = User::factory()->create()->assignRole(Access::ROLE_MANAGER);

        $this->actingAs($this->admin)->put("/admin/departments/{$department->id}", [
            'code' => $department->code, 'name' => $department->name, 'manager_id' => $manager->id, 'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame($manager->id, $department->fresh()->manager_id);
        $this->actingAs($this->admin)->get('/admin/departments')->assertSee($manager->name);
    }

    public function test_department_manager_must_be_a_reporting_manager(): void
    {
        $department = Department::factory()->create();
        $notManager = User::factory()->create()->assignRole(Access::ROLE_DEPARTMENT);

        $this->actingAs($this->admin)->put("/admin/departments/{$department->id}", [
            'code' => $department->code, 'name' => $department->name, 'manager_id' => $notManager->id, 'is_active' => '1',
        ])->assertSessionHasErrors('manager_id');
    }
}
