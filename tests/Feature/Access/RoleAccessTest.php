<?php

namespace Tests\Feature\Access;

use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    /** Menu label => URL, for every placeholder screen. */
    private const SCREENS = [
        'Clearance Requests' => '/requests',
        'New Request' => '/requests/create',
        'Manager Approvals' => '/manager/approvals',
        'My Department Tasks' => '/tasks',
        'Issue Review' => '/issues',
        'Users' => '/admin/users',
        'Departments' => '/admin/departments',
        'Workflow Configuration' => '/admin/workflow',
        'Audit Log' => '/admin/audit',
    ];

    /**
     * @return array<string, array{0: string, 1: array<int, string>}>
     */
    public static function roleMenus(): array
    {
        return [
            'admin' => [Access::ROLE_ADMIN, ['Clearance Requests', 'New Request', 'Issue Review', 'Users', 'Departments', 'Workflow Configuration', 'Audit Log']],
            'hr' => [Access::ROLE_HR, ['Clearance Requests', 'New Request', 'Issue Review']],
            'manager' => [Access::ROLE_MANAGER, ['Manager Approvals']],
            'department' => [Access::ROLE_DEPARTMENT, ['My Department Tasks']],
        ];
    }

    #[DataProvider('roleMenus')]
    public function test_each_role_sees_only_its_own_menu_and_screens(string $role, array $allowed): void
    {
        $user = $this->userWithRoles($role);

        $page = $this->actingAs($user)->get('/dashboard')->assertOk();

        foreach (self::SCREENS as $label => $url) {
            if (in_array($label, $allowed, true)) {
                $page->assertSee($label);
                $this->get($url)->assertOk();
            } else {
                $page->assertDontSee('>'.$label.'<', false);
                $this->get($url)->assertForbidden();
            }
        }
    }

    public function test_user_with_two_roles_gets_both_menus(): void
    {
        $user = $this->userWithRoles(Access::ROLE_HR, Access::ROLE_DEPARTMENT);

        $this->actingAs($user)->get('/dashboard')
            ->assertSee('New Request')
            ->assertSee('Issue Review')
            ->assertSee('My Department Tasks')
            ->assertDontSee('Workflow Configuration');
    }

    public function test_every_role_in_the_seeder_has_the_dashboard(): void
    {
        foreach (Access::roles() as $role) {
            $this->assertContains('dashboard.view', Access::rolePermissions()[$role]);
        }
    }

    public function test_guests_cannot_reach_protected_screens(): void
    {
        $this->get('/admin/users')->assertRedirect('/login');
    }
}
