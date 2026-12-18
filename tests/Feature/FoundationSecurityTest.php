<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class FoundationSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function createUser(string $roleSlug, array $overrides = []): User
    {
        return User::factory()->withRole($roleSlug)->create($overrides);
    }

    // ════════════════════════════════════════════
    //  1. Authentication & Session Security
    // ════════════════════════════════════════════

    public function test_session_is_regenerated_on_login_and_invalidated_on_logout(): void
    {
        $user = $this->createUser(Role::CUSTOMER, [
            'email'    => 'session@test.com',
            'password' => 'secret123',
        ]);

        $this->get(route('login'))->assertOk();
        $initialSessionId = session()->getId();

        $this->post(route('login.attempt'), [
            'email'    => 'session@test.com',
            'password' => 'secret123',
        ])->assertRedirect(route('customer.dashboard'));

        $this->assertAuthenticatedAs($user);
        $authenticatedSessionId = session()->getId();
        $this->assertNotEquals($initialSessionId, $authenticatedSessionId);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotEquals($authenticatedSessionId, session()->getId());
    }

    public function test_wrong_password_and_unknown_email_return_generic_error(): void
    {
        $this->createUser(Role::ADMIN, [
            'email'    => 'known@test.com',
            'password' => 'valid-password',
        ]);

        $respWrongPass = $this->post(route('login.attempt'), [
            'email'    => 'known@test.com',
            'password' => 'invalid-password',
        ]);
        $respWrongPass->assertSessionHasErrors('email');
        $wrongPassMsg = session('errors')->first('email');

        $respUnknownEmail = $this->post(route('login.attempt'), [
            'email'    => 'unknown@test.com',
            'password' => 'invalid-password',
        ]);
        $respUnknownEmail->assertSessionHasErrors('email');
        $unknownEmailMsg = session('errors')->first('email');

        $this->assertSame($wrongPassMsg, $unknownEmailMsg);
    }

    public function test_login_rate_limiting_blocks_after_five_failed_attempts(): void
    {
        $user = $this->createUser(Role::CUSTOMER, [
            'email'    => 'throttle@test.com',
            'password' => 'correct-pass',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.attempt'), [
                'email'    => 'throttle@test.com',
                'password' => 'wrong-pass',
            ])->assertSessionHasErrors('email');
        }

        // 6th attempt even with valid password must be rate-limited
        $response = $this->post(route('login.attempt'), [
            'email'    => 'throttle@test.com',
            'password' => 'correct-pass',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan login',
            session('errors')->first('email')
        );
    }

    public function test_successful_login_clears_rate_limiter_counter(): void
    {
        $user = $this->createUser(Role::CUSTOMER, [
            'email'    => 'clearlimit@test.com',
            'password' => 'correct-pass',
        ]);

        // 3 failed attempts
        for ($i = 0; $i < 3; $i++) {
            $this->post(route('login.attempt'), [
                'email'    => 'clearlimit@test.com',
                'password' => 'wrong-pass',
            ]);
        }

        // Successful login clears counter
        $this->post(route('login.attempt'), [
            'email'    => 'clearlimit@test.com',
            'password' => 'correct-pass',
        ])->assertRedirect(route('customer.dashboard'));

        $this->post(route('logout'));

        // Can fail 3 more times without triggering lockout (total 6 if not cleared)
        for ($i = 0; $i < 3; $i++) {
            $this->post(route('login.attempt'), [
                'email'    => 'clearlimit@test.com',
                'password' => 'wrong-pass',
            ]);
            $this->assertStringNotContainsString(
                'Terlalu banyak percobaan login',
                session('errors')->first('email')
            );
        }
    }

    // ════════════════════════════════════════════
    //  2. Authorization & Privilege Escalation
    // ════════════════════════════════════════════

    public function test_guest_cannot_access_user_management_routes(): void
    {
        $target = $this->createUser(Role::CUSTOMER);

        $this->get(route('users.index'))->assertRedirect('/login');
        $this->get(route('users.create'))->assertRedirect('/login');
        $this->post(route('users.store'), [])->assertRedirect('/login');
        $this->get(route('users.show', $target))->assertRedirect('/login');
        $this->get(route('users.edit', $target))->assertRedirect('/login');
        $this->put(route('users.update', $target), [])->assertRedirect('/login');
        $this->delete(route('users.destroy', $target))->assertRedirect('/login');
    }

    public function test_customer_cannot_access_user_management_or_escalate_own_role(): void
    {
        $customer       = $this->createUser(Role::CUSTOMER);
        $superAdminRole = Role::where('slug', Role::SUPER_ADMIN)->firstOrFail();
        $adminRole      = Role::where('slug', Role::ADMIN)->firstOrFail();

        $this->actingAs($customer)->get(route('users.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('users.create'))->assertForbidden();
        $this->actingAs($customer)->post(route('users.store'), [
            'name'                  => 'Evil User',
            'email'                 => 'evil@test.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'role_id'               => $superAdminRole->id,
        ])->assertForbidden();

        // Attempt to escalate own role via PUT /users/{id}
        $this->actingAs($customer)->put(route('users.update', $customer), [
            'name'    => $customer->name,
            'email'   => $customer->email,
            'role_id' => $adminRole->id,
        ])->assertForbidden();

        $customer->refresh();
        $this->assertTrue($customer->isCustomer());
        $this->assertFalse($customer->can('assignRole', [$customer, $superAdminRole]));
        $this->assertFalse($customer->can('assignRole', [$customer, $adminRole]));
    }

    public function test_wedding_planner_cannot_access_user_management_or_escalate_own_role(): void
    {
        $planner   = $this->createUser(Role::WEDDING_PLANNER);
        $adminRole = Role::where('slug', Role::ADMIN)->firstOrFail();

        $this->actingAs($planner)->get(route('users.index'))->assertForbidden();
        $this->actingAs($planner)->get(route('users.edit', $planner))->assertForbidden();
        $this->actingAs($planner)->put(route('users.update', $planner), [
            'name'    => $planner->name,
            'email'   => $planner->email,
            'role_id' => $adminRole->id,
        ])->assertForbidden();

        $planner->refresh();
        $this->assertTrue($planner->isWeddingPlanner());
        $this->assertFalse($planner->can('assignRole', [$planner, $adminRole]));
    }

    public function test_admin_cannot_create_super_admin_or_escalate_self_or_manage_super_admin(): void
    {
        $admin          = $this->createUser(Role::ADMIN);
        $superAdmin     = $this->createUser(Role::SUPER_ADMIN);
        $superAdminRole = Role::where('slug', Role::SUPER_ADMIN)->firstOrFail();
        $plannerRole    = Role::where('slug', Role::WEDDING_PLANNER)->firstOrFail();

        // Admin cannot create Super Admin
        $this->actingAs($admin)->post(route('users.store'), [
            'name'                  => 'Fake SA',
            'email'                 => 'fakesa@test.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'role_id'               => $superAdminRole->id,
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'fakesa@test.com']);

        // Admin cannot escalate self to Super Admin
        $this->actingAs($admin)->put(route('users.update', $admin), [
            'name'    => $admin->name,
            'email'   => $admin->email,
            'role_id' => $superAdminRole->id,
        ])->assertForbidden();
        $admin->refresh();
        $this->assertTrue($admin->isAdmin());

        // Admin cannot escalate another user to Super Admin
        $customer = $this->createUser(Role::CUSTOMER);
        $this->actingAs($admin)->put(route('users.update', $customer), [
            'name'    => $customer->name,
            'email'   => $customer->email,
            'role_id' => $superAdminRole->id,
        ])->assertForbidden();
        $customer->refresh();
        $this->assertTrue($customer->isCustomer());

        // Admin cannot view, edit, update, or delete Super Admin
        $this->actingAs($admin)->get(route('users.show', $superAdmin))->assertForbidden();
        $this->actingAs($admin)->get(route('users.edit', $superAdmin))->assertForbidden();
        $this->actingAs($admin)->put(route('users.update', $superAdmin), [
            'name'    => 'Hacked SA',
            'email'   => $superAdmin->email,
            'role_id' => $plannerRole->id,
        ])->assertForbidden();
        $this->actingAs($admin)->delete(route('users.destroy', $superAdmin))->assertForbidden();

        // Admin CAN create a Wedding Planner
        $this->actingAs($admin)->post(route('users.store'), [
            'name'                  => 'Planner Baru',
            'email'                 => 'newplanner@test.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'role_id'               => $plannerRole->id,
            'is_active'             => true,
        ])->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', ['email' => 'newplanner@test.com']);
    }

    public function test_super_admin_can_manage_roles_and_changes_are_audit_logged(): void
    {
        $superAdmin  = $this->createUser(Role::SUPER_ADMIN);
        $customer    = $this->createUser(Role::CUSTOMER);
        $plannerRole = Role::where('slug', Role::WEDDING_PLANNER)->firstOrFail();

        $this->actingAs($superAdmin)->get(route('users.index'))->assertOk();

        $this->actingAs($superAdmin)->put(route('users.update', $customer), [
            'name'      => $customer->name,
            'email'     => $customer->email,
            'role_id'   => $plannerRole->id,
            'is_active' => true,
        ])->assertRedirect(route('users.index'));

        $customer->refresh();
        $this->assertTrue($customer->isWeddingPlanner());

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $superAdmin->id,
            'action'  => 'change_role',
            'module'  => 'users',
        ]);
    }

    public function test_user_cannot_delete_self(): void
    {
        $superAdmin = $this->createUser(Role::SUPER_ADMIN);

        $this->actingAs($superAdmin)
            ->delete(route('users.destroy', $superAdmin))
            ->assertForbidden();

        $this->assertNotSoftDeleted('users', ['id' => $superAdmin->id]);
    }

    public function test_password_mutator_does_not_double_hash_existing_bcrypt_hash(): void
    {
        $role       = Role::where('slug', Role::CUSTOMER)->firstOrFail();
        $manualHash = password_hash('my-secret-pass', PASSWORD_BCRYPT, ['cost' => 12]);

        $user = User::create([
            'role_id'  => $role->id,
            'name'     => 'No Double Hash',
            'email'    => 'nodoublehash@test.com',
            'password' => $manualHash,
        ]);

        $this->assertTrue(Hash::check('my-secret-pass', $user->password));
        $this->assertSame($manualHash, $user->password);
    }

    // ════════════════════════════════════════════
    //  3. Super Admin Seeder Security
    // ════════════════════════════════════════════

    public function test_super_admin_seeder_is_idempotent_and_stores_hashed_password(): void
    {
        $email = config('auth.super_admin.email') ?: 'superadmin@starla.id';
        $countBefore = User::where('email', $email)->count();

        $this->seed(RoleSeeder::class);
        $this->seed(SuperAdminSeeder::class);

        $countAfter = User::where('email', $email)->count();
        $this->assertSame($countBefore, $countAfter);

        $admin = User::where('email', $email)->firstOrFail();
        $password = config('auth.super_admin.password') ?: env('SUPER_ADMIN_PASSWORD');
        if (! empty($password)) {
            $this->assertNotSame($password, $admin->password);
            $this->assertTrue(Hash::check($password, $admin->password));
        }
    }

    public function test_super_admin_seeder_fails_safely_when_password_is_missing(): void
    {
        $originalConfigPass  = config('auth.super_admin.password');
        $originalConfigEmail = config('auth.super_admin.email');
        $originalEnvPass     = getenv('SUPER_ADMIN_PASSWORD');
        $hadEnv              = array_key_exists('SUPER_ADMIN_PASSWORD', $_ENV);
        $hadServer           = array_key_exists('SUPER_ADMIN_PASSWORD', $_SERVER);
        $originalEnvArr      = $_ENV['SUPER_ADMIN_PASSWORD'] ?? null;
        $originalServerArr   = $_SERVER['SUPER_ADMIN_PASSWORD'] ?? null;

        try {
            config([
                'auth.super_admin.password' => null,
                'auth.super_admin.email'    => 'missing-pass@starla.id',
            ]);
            putenv('SUPER_ADMIN_PASSWORD=');
            unset($_ENV['SUPER_ADMIN_PASSWORD'], $_SERVER['SUPER_ADMIN_PASSWORD']);

            $this->expectException(RuntimeException::class);
            $this->seed(SuperAdminSeeder::class);
        } finally {
            config([
                'auth.super_admin.password' => $originalConfigPass,
                'auth.super_admin.email'    => $originalConfigEmail,
            ]);
            if ($originalEnvPass !== false) {
                putenv("SUPER_ADMIN_PASSWORD={$originalEnvPass}");
            }
            if ($hadEnv) {
                $_ENV['SUPER_ADMIN_PASSWORD'] = $originalEnvArr;
            }
            if ($hadServer) {
                $_SERVER['SUPER_ADMIN_PASSWORD'] = $originalServerArr;
            }
            $this->assertDatabaseMissing('users', ['email' => 'missing-pass@starla.id']);
        }
    }

    public function test_super_admin_seeder_does_not_overwrite_existing_non_super_admin_role(): void
    {
        $customer = $this->createUser(Role::CUSTOMER, [
            'email' => 'existing-customer@starla.id',
        ]);

        $originalConfigEmail = config('auth.super_admin.email');
        $originalConfigPass  = config('auth.super_admin.password');

        try {
            config([
                'auth.super_admin.email'    => 'existing-customer@starla.id',
                'auth.super_admin.password' => 'StrongPassword123!',
            ]);

            $this->expectException(RuntimeException::class);
            $this->seed(SuperAdminSeeder::class);
        } finally {
            config([
                'auth.super_admin.email'    => $originalConfigEmail,
                'auth.super_admin.password' => $originalConfigPass,
            ]);
            $customer->refresh();
            $this->assertTrue($customer->isCustomer());
        }
    }

    // ════════════════════════════════════════════
    //  4. Database Migration & Rollback Integrity
    // ════════════════════════════════════════════

    public function test_all_migrations_can_run_and_rollback_on_isolated_database(): void
    {
        config([
            'database.connections.sqlite_isolated' => [
                'driver'                  => 'sqlite',
                'database'                => ':memory:',
                'prefix'                  => '',
                'foreign_key_constraints' => true,
            ],
        ]);

        DB::purge('sqlite_isolated');

        $exitMigrate = Artisan::call('migrate', [
            '--database' => 'sqlite_isolated',
            '--force'    => true,
        ]);
        $this->assertSame(0, $exitMigrate);

        foreach (['roles', 'users', 'customers', 'bookings', 'invoices', 'payments', 'events', 'audit_logs'] as $table) {
            $this->assertTrue(Schema::connection('sqlite_isolated')->hasTable($table), "Missing table {$table}");
        }

        $exitRollback = Artisan::call('migrate:rollback', [
            '--database' => 'sqlite_isolated',
            '--step'     => 20,
            '--force'    => true,
        ]);
        $this->assertSame(0, $exitRollback);

        foreach (['audit_logs', 'events', 'payments', 'invoices', 'bookings', 'customers', 'users', 'roles'] as $table) {
            $this->assertFalse(Schema::connection('sqlite_isolated')->hasTable($table), "Table {$table} was not rolled back");
        }

        // Re-run migrate to verify clean repeatability
        $exitReMigrate = Artisan::call('migrate', [
            '--database' => 'sqlite_isolated',
            '--force'    => true,
        ]);
        $this->assertSame(0, $exitReMigrate);
    }
}
