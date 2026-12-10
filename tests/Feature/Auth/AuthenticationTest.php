<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_dashboard(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_screen_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in');
    }

    public function test_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_user_can_log_in_and_see_the_dashboard(): void
    {
        $user = $this->userWithRoles(Access::ROLE_HR);
        $user->update(['password' => 'secret-pass-123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass-123'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee($user->name);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass-123']);

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_can_log_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_password_reset_request_screen_renders(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('Reset your password');
    }

    public function test_user_can_change_password(): void
    {
        $user = User::factory()->create(['password' => 'old-pass-12345']);

        $this->actingAs($user)->get('/profile/password')->assertOk();

        $this->actingAs($user)
            ->put('/user/password', [
                'current_password' => 'old-pass-12345',
                'password' => 'new-pass-12345',
                'password_confirmation' => 'new-pass-12345',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(password_verify('new-pass-12345', $user->fresh()->password));
    }

    public function test_user_without_a_role_cannot_open_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertForbidden();
    }

    public function test_deactivated_user_cannot_log_in(): void
    {
        $user = $this->userWithRoles(Access::ROLE_HR);
        $user->update(['password' => 'secret-pass-123', 'is_active' => false]);

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'secret-pass-123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_deactivated_mid_session_is_signed_out(): void
    {
        $user = $this->userWithRoles(Access::ROLE_HR);
        $this->actingAs($user)->get('/dashboard')->assertOk();

        $user->update(['is_active' => false]);

        $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }
}
