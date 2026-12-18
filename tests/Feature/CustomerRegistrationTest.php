<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_guest_can_view_customer_registration_page_and_links(): void
    {
        $this->get(route('register'))
            ->assertStatus(200)
            ->assertSee('Daftar Akun Customer')
            ->assertSee(route('login'));

        $this->get(route('login'))
            ->assertStatus(200)
            ->assertSee(route('register'));

        $this->get(route('landing'))
            ->assertStatus(200)
            ->assertSee(route('register'));
    }

    public function test_authenticated_user_is_redirected_away_from_registration_page(): void
    {
        $customer = User::factory()->withRole(Role::CUSTOMER)->create();
        $this->actingAs($customer)
            ->get(route('register'))
            ->assertRedirect('/customer/dashboard');
    }

    public function test_customer_can_self_register_and_gets_profile_login_and_audit_log(): void
    {
        $oldSessionId = session()->getId();

        $response = $this->post(route('register.store'), [
            'name'                  => 'Nadya Putri',
            'email'                 => 'NADYA.PUTRI@Example.COM',
            'phone'                 => '0812-3456-7890',
            'address'               => 'Jl. Kemang Raya No. 12, Jakarta Selatan',
            'password'              => 'PasswordKuat123!',
            'password_confirmation' => 'PasswordKuat123!',
        ]);

        $response->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticated();
        $this->assertNotEquals($oldSessionId, session()->getId());

        $user = User::where('email', 'nadya.putri@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->isCustomer());
        $this->assertTrue($user->is_active);
        $this->assertSame('Nadya Putri', $user->name);
        $this->assertSame('0812-3456-7890', $user->phone);
        $this->assertTrue(Hash::check('PasswordKuat123!', $user->password));

        $customer = Customer::where('user_id', $user->id)->first();
        $this->assertNotNull($customer);
        $this->assertSame('Jl. Kemang Raya No. 12, Jakarta Selatan', $customer->address);

        $this->assertTrue(
            AuditLog::where('user_id', $user->id)
                ->where('action', 'register_customer')
                ->where('module', 'auth')
                ->exists()
        );

        $this->get(route('customer.dashboard'))->assertStatus(200);
    }

    public function test_registration_ignores_privileged_role_or_inactive_flag_injection(): void
    {
        $superAdminRole = Role::where('slug', Role::SUPER_ADMIN)->firstOrFail();

        $response = $this->post(route('register.store'), [
            'name'                  => 'Attacker User',
            'email'                 => 'attacker@example.com',
            'phone'                 => '081234567899',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role_id'               => $superAdminRole->id,
            'is_active'             => false,
        ]);

        $response->assertRedirect(route('customer.dashboard'));

        $user = User::where('email', 'attacker@example.com')->firstOrFail();
        $this->assertTrue($user->isCustomer());
        $this->assertFalse($user->isSuperAdmin());
        $this->assertTrue($user->is_active);
    }

    public function test_registration_validation_rejects_duplicate_email_weak_password_and_bad_phone(): void
    {
        User::factory()->withRole(Role::CUSTOMER)->create([
            'email' => 'existing@example.com',
        ]);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'name'                  => 'Test User',
            'email'                 => 'existing@example.com',
            'phone'                 => 'abc',
            'password'              => 'short',
            'password_confirmation' => 'mismatch',
        ]);

        $response->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email', 'phone', 'password']);

        $this->assertGuest();
    }

    public function test_registration_is_rate_limited_after_five_attempts(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('register.store'), [
                'name'                  => "User {$i}",
                'email'                 => "rate{$i}@example.com",
                'phone'                 => '081234567890',
                'password'              => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])->assertRedirect(route('customer.dashboard'));

            auth()->logout();
        }

        $this->post(route('register.store'), [
            'name'                  => 'User 6',
            'email'                 => 'rate6@example.com',
            'phone'                 => '081234567890',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertSessionHasErrors(['email']);

        $this->assertNull(User::where('email', 'rate6@example.com')->first());
    }
}
