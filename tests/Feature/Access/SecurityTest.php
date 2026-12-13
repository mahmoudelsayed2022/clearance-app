<?php

namespace Tests\Feature\Access;

use App\Models\User;
use App\Support\Access;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_responses_carry_security_headers_and_private_pages_are_not_cached(): void
    {
        $this->get('/login')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');

        $user = $this->userWithRoles(Access::ROLE_ADMIN);
        $this->assertStringContainsString('no-store', $this->actingAs($user)->get('/dashboard')->headers->get('Cache-Control'));
    }

    public function test_login_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'x@example.com']);
        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => 'x@example.com', 'password' => 'wrong']);
        }
        $this->post('/login', ['email' => 'x@example.com', 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_create_admin_command_creates_a_working_administrator(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->artisan('app:create-admin', ['--name' => 'Real Admin', '--email' => 'it@company.com', '--password' => 'S3cure-pass!'])
            ->assertSuccessful();

        $admin = User::where('email', 'it@company.com')->firstOrFail();
        $this->assertTrue($admin->hasRole(Access::ROLE_ADMIN));
        $this->assertTrue(Hash::check('S3cure-pass!', $admin->password));

        $this->artisan('app:create-admin', ['--name' => 'X', '--email' => 'bad', '--password' => 'short'])->assertFailed();
    }
}
