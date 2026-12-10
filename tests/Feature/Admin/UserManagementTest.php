<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Services\UserService;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->userWithRoles(Access::ROLE_ADMIN);
    }

    public function test_admin_sees_the_user_list_and_can_search(): void
    {
        User::factory()->create(['name' => 'Fatima Finance', 'email' => 'fatima@example.com']);
        User::factory()->create(['name' => 'Ibrahim IT']);

        $this->actingAs($this->admin)->get('/admin/users')->assertOk()->assertSee('Fatima Finance')->assertSee('Ibrahim IT');
        $this->actingAs($this->admin)->get('/admin/users?q=fatima')->assertSee('Fatima Finance')->assertDontSee('Ibrahim IT');
    }

    public function test_admin_creates_an_hr_user_who_can_log_in(): void
    {
        $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'New HR',
            'email' => 'New.HR@Example.com',
            'employee_no' => 'E-77',
            'password' => 'strong-pass-1',
            'password_confirmation' => 'strong-pass-1',
            'roles' => [Access::ROLE_HR],
            'is_active' => '1',
        ])->assertRedirect('/admin/users');

        $user = User::where('email', 'new.hr@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole(Access::ROLE_HR));
        $this->assertTrue($user->is_active);

        auth()->logout();
        $this->post('/login', ['email' => 'new.hr@example.com', 'password' => 'strong-pass-1'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_hold_two_roles(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->put("/admin/users/{$user->id}", [
            'name' => $user->name,
            'email' => $user->email,
            'roles' => [Access::ROLE_HR, Access::ROLE_DEPARTMENT],
            'is_active' => '1',
        ])->assertRedirect('/admin/users');

        $this->assertEqualsCanonicalizing([Access::ROLE_HR, Access::ROLE_DEPARTMENT], $user->fresh()->getRoleNames()->all());
    }

    public function test_blank_password_on_edit_keeps_the_old_one(): void
    {
        $user = User::factory()->create(['password' => 'original-pass']);

        $this->actingAs($this->admin)->put("/admin/users/{$user->id}", [
            'name' => 'Renamed', 'email' => $user->email, 'roles' => [], 'is_active' => '1', 'password' => '',
        ]);

        $this->assertTrue(password_verify('original-pass', $user->fresh()->password));
        $this->assertSame('Renamed', $user->fresh()->name);
    }

    public function test_email_must_be_unique(): void
    {
        $other = User::factory()->create();

        $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Dup', 'email' => $other->email, 'password' => 'strong-pass-1', 'password_confirmation' => 'strong-pass-1',
        ])->assertSessionHasErrors('email');
    }

    public function test_deactivated_user_cannot_sign_in(): void
    {
        $user = User::factory()->create(['password' => 'pass-12345'])->assignRole(Access::ROLE_HR);

        $this->actingAs($this->admin)->patch("/admin/users/{$user->id}/toggle-active")->assertRedirect();
        $this->assertFalse($user->fresh()->is_active);

        auth()->logout();
        $this->post('/login', ['email' => $user->email, 'password' => 'pass-12345'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_cannot_deactivate_or_demote_themselves(): void
    {
        $this->actingAs($this->admin)->patch("/admin/users/{$this->admin->id}/toggle-active")->assertSessionHasErrors('is_active');
        $this->assertTrue($this->admin->fresh()->is_active);

        $this->actingAs($this->admin)->put("/admin/users/{$this->admin->id}", [
            'name' => $this->admin->name, 'email' => $this->admin->email, 'roles' => [Access::ROLE_HR], 'is_active' => '1',
        ])->assertSessionHasErrors('roles');
        $this->assertTrue($this->admin->fresh()->hasRole(Access::ROLE_ADMIN));
    }

    public function test_last_active_admin_cannot_be_removed(): void
    {
        // Through the screens an admin can only remove themselves (blocked above),
        // so check the service guard directly: it must keep one active admin.
        $someoneElse = User::factory()->create();

        $this->expectException(ValidationException::class);
        app(UserService::class)->setActive($this->admin, false, $someoneElse);
    }

    public function test_non_admins_cannot_manage_users(): void
    {
        $hr = User::factory()->create()->assignRole(Access::ROLE_HR);
        $target = User::factory()->create();

        $this->actingAs($hr)->get('/admin/users')->assertForbidden();
        $this->actingAs($hr)->post('/admin/users', ['name' => 'x'])->assertForbidden();
        $this->actingAs($hr)->patch("/admin/users/{$target->id}/toggle-active")->assertForbidden();
    }
}
