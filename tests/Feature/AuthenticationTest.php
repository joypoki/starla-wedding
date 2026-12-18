<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    // ════════════════════════════════════════════
    //  Helpers
    // ════════════════════════════════════════════
    private function createUser(string $roleSlug, array $overrides = []): User
    {
        return User::factory()->withRole($roleSlug)->create($overrides);
    }

    // ════════════════════════════════════════════
    //  1. Login Page
    // ════════════════════════════════════════════
    public function test_login_page_is_displayed(): void
    {
        $response = $this->get(route('login'));
        $response->assertStatus(200);
        $response->assertSee('Selamat Datang');
        $response->assertSee('STARLA');
    }

    public function test_authenticated_user_is_redirected_from_login_page(): void
    {
        $user = $this->createUser(Role::SUPER_ADMIN);

        $response = $this->actingAs($user)->get(route('login'));
        $response->assertRedirect('/super-admin/dashboard');
    }

    // ════════════════════════════════════════════
    //  2. Login – Valid Credentials
    // ════════════════════════════════════════════
    public function test_super_admin_can_login_and_redirect(): void
    {
        $user = $this->createUser(Role::SUPER_ADMIN, [
            'email'    => 'sa@test.com',
            'password' => 'password123',
        ]);

        $response = $this->post(route('login.attempt'), [
            'email'    => 'sa@test.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('super-admin.dashboard'));
    }

    public function test_admin_can_login_and_redirect(): void
    {
        $user = $this->createUser(Role::ADMIN, [
            'email'    => 'admin@test.com',
            'password' => 'password123',
        ]);

        $response = $this->post(route('login.attempt'), [
            'email'    => 'admin@test.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_wedding_planner_can_login_and_redirect(): void
    {
        $user = $this->createUser(Role::WEDDING_PLANNER, [
            'email'    => 'planner@test.com',
            'password' => 'password123',
        ]);

        $response = $this->post(route('login.attempt'), [
            'email'    => 'planner@test.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('wedding-planner.dashboard'));
    }

    public function test_customer_can_login_and_redirect(): void
    {
        $user = $this->createUser(Role::CUSTOMER, [
            'email'    => 'customer@test.com',
            'password' => 'password123',
        ]);

        $response = $this->post(route('login.attempt'), [
            'email'    => 'customer@test.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('customer.dashboard'));
    }

    // ════════════════════════════════════════════
    //  3. Login – Invalid Credentials
    // ════════════════════════════════════════════
    public function test_login_fails_with_wrong_password(): void
    {
        $this->createUser(Role::ADMIN, [
            'email'    => 'admin@test.com',
            'password' => 'correctpassword',
        ]);

        $response = $this->post(route('login.attempt'), [
            'email'    => 'admin@test.com',
            'password' => 'wrongpassword',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['email']);
    }

    public function test_login_fails_with_nonexistent_email(): void
    {
        $response = $this->post(route('login.attempt'), [
            'email'    => 'nobody@test.com',
            'password' => 'whatever',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['email']);
    }

    public function test_login_fails_with_inactive_account(): void
    {
        $this->createUser(Role::ADMIN, [
            'email'     => 'inactive@test.com',
            'password'  => 'password123',
            'is_active' => false,
        ]);

        $response = $this->post(route('login.attempt'), [
            'email'    => 'inactive@test.com',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['email']);
    }

    // ════════════════════════════════════════════
    //  4. Validation
    // ════════════════════════════════════════════
    public function test_login_requires_email(): void
    {
        $response = $this->post(route('login.attempt'), [
            'email'    => '',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors(['email']);
    }

    public function test_login_requires_password(): void
    {
        $response = $this->post(route('login.attempt'), [
            'email'    => 'test@test.com',
            'password' => '',
        ]);

        $response->assertSessionHasErrors(['password']);
    }

    // ════════════════════════════════════════════
    //  5. Logout
    // ════════════════════════════════════════════
    public function test_user_can_logout(): void
    {
        $user = $this->createUser(Role::ADMIN);

        $response = $this->actingAs($user)->post(route('logout'));

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }

    public function test_logout_shows_success_message(): void
    {
        $user = $this->createUser(Role::ADMIN);

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertSessionHas('status', 'Anda telah berhasil keluar.');
    }

    // ════════════════════════════════════════════
    //  6. Guest Protection
    // ════════════════════════════════════════════
    public function test_guest_cannot_access_super_admin_dashboard(): void
    {
        $response = $this->get(route('super-admin.dashboard'));
        $response->assertRedirect('/login');
    }

    public function test_guest_cannot_access_admin_dashboard(): void
    {
        $response = $this->get(route('admin.dashboard'));
        $response->assertRedirect('/login');
    }

    public function test_guest_cannot_access_wedding_planner_dashboard(): void
    {
        $response = $this->get(route('wedding-planner.dashboard'));
        $response->assertRedirect('/login');
    }

    public function test_guest_cannot_access_customer_dashboard(): void
    {
        $response = $this->get(route('customer.dashboard'));
        $response->assertRedirect('/login');
    }

    // ════════════════════════════════════════════
    //  7. Role-Based Access
    // ════════════════════════════════════════════
    public function test_super_admin_can_access_all_dashboards(): void
    {
        $user = $this->createUser(Role::SUPER_ADMIN);

        $this->actingAs($user)->get(route('super-admin.dashboard'))->assertStatus(200);
        $this->actingAs($user)->get(route('admin.dashboard'))->assertStatus(200);
        $this->actingAs($user)->get(route('wedding-planner.dashboard'))->assertStatus(200);
        $this->actingAs($user)->get(route('customer.dashboard'))->assertStatus(200);
    }

    public function test_admin_cannot_access_super_admin_dashboard(): void
    {
        $user = $this->createUser(Role::ADMIN);

        $response = $this->actingAs($user)->get(route('super-admin.dashboard'));
        $response->assertStatus(403);
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        $user = $this->createUser(Role::ADMIN);

        $response = $this->actingAs($user)->get(route('admin.dashboard'));
        $response->assertStatus(200);
    }

    public function test_wedding_planner_cannot_access_super_admin_dashboard(): void
    {
        $user = $this->createUser(Role::WEDDING_PLANNER);

        $response = $this->actingAs($user)->get(route('super-admin.dashboard'));
        $response->assertStatus(403);
    }

    public function test_wedding_planner_cannot_access_admin_dashboard(): void
    {
        $user = $this->createUser(Role::WEDDING_PLANNER);

        $response = $this->actingAs($user)->get(route('admin.dashboard'));
        $response->assertStatus(403);
    }

    public function test_wedding_planner_can_access_own_dashboard(): void
    {
        $user = $this->createUser(Role::WEDDING_PLANNER);

        $response = $this->actingAs($user)->get(route('wedding-planner.dashboard'));
        $response->assertStatus(200);
    }

    public function test_customer_cannot_access_staff_dashboards(): void
    {
        $user = $this->createUser(Role::CUSTOMER);

        $this->actingAs($user)->get(route('super-admin.dashboard'))->assertStatus(403);
        $this->actingAs($user)->get(route('admin.dashboard'))->assertStatus(403);
        $this->actingAs($user)->get(route('wedding-planner.dashboard'))->assertStatus(403);
    }

    public function test_customer_can_access_own_dashboard(): void
    {
        $user = $this->createUser(Role::CUSTOMER);

        $response = $this->actingAs($user)->get(route('customer.dashboard'));
        $response->assertStatus(200);
    }

    // ════════════════════════════════════════════
    //  8. Seeder Super Admin
    // ════════════════════════════════════════════
    public function test_seeder_super_admin_can_login(): void
    {
        $password = env('SUPER_ADMIN_PASSWORD');

        if (empty($password)) {
            $this->markTestSkipped('SUPER_ADMIN_PASSWORD not set in .env');
        }

        $response = $this->post(route('login.attempt'), [
            'email'    => env('SUPER_ADMIN_EMAIL', 'superadmin@starla.id'),
            'password' => $password,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('super-admin.dashboard'));
    }

    // ════════════════════════════════════════════
    //  9. Home Landing Page & Role Redirect
    // ════════════════════════════════════════════
    public function test_home_displays_public_landing_page_for_guest(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200)
            ->assertSee('STARLA Wedding Organizer')
            ->assertSee(route('portfolios.gallery'))
            ->assertSee(route('vendors.catalog'))
            ->assertSee(route('login'));
    }

    public function test_home_redirects_authenticated_user_to_dashboard(): void
    {
        $user = $this->createUser(Role::CUSTOMER);

        $response = $this->actingAs($user)->get('/');
        $response->assertRedirect(route('customer.dashboard'));
    }

    // ════════════════════════════════════════════
    //  10. CSRF Protection
    // ════════════════════════════════════════════
    public function test_login_requires_csrf_token(): void
    {
        $response = $this->get(route('login'));
        $response->assertSee('csrf-token');
    }
}
