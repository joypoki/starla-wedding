<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\ChecklistItem;
use App\Models\ChecklistTemplate;
use App\Models\Customer;
use App\Models\Event;
use App\Models\EventStaff;
use App\Models\EventVendor;
use App\Models\Invoice;
use App\Models\Message;
use App\Models\Package;
use App\Models\PackageService;
use App\Models\Payment;
use App\Models\Portfolio;
use App\Models\Role;
use App\Models\Rundown;
use App\Models\RundownItem;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\Testimonial;
use App\Models\Timeline;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    // ════════════════════════════════════════════
    //  1. Migration Test – All tables exist
    // ════════════════════════════════════════════
    public function test_all_tables_exist(): void
    {
        $tables = [
            'roles', 'users', 'customers', 'staff_profiles',
            'packages', 'services', 'package_services',
            'vendors', 'portfolios',
            'bookings', 'booking_items',
            'invoices', 'payments',
            'events', 'event_staff', 'event_vendors',
            'checklist_templates', 'checklist_items',
            'timelines', 'rundowns', 'rundown_items',
            'messages', 'testimonials', 'notifications', 'audit_logs',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(
                Schema::hasTable($table),
                "Table '{$table}' does not exist."
            );
        }
    }

    // ════════════════════════════════════════════
    //  2. Seeder Test – Roles and Super Admin
    // ════════════════════════════════════════════
    public function test_roles_are_seeded(): void
    {
        $this->assertDatabaseCount('roles', 4);
        $this->assertDatabaseHas('roles', ['slug' => 'super-admin']);
        $this->assertDatabaseHas('roles', ['slug' => 'admin']);
        $this->assertDatabaseHas('roles', ['slug' => 'wedding-planner']);
        $this->assertDatabaseHas('roles', ['slug' => 'customer']);
    }

    public function test_super_admin_is_seeded(): void
    {
        $admin = User::where('email', 'superadmin@starla.id')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->isSuperAdmin());
        $this->assertTrue($admin->is_active);
        $this->assertNotNull($admin->email_verified_at);
    }

    // ════════════════════════════════════════════
    //  3. Unique Constraint Tests
    // ════════════════════════════════════════════
    public function test_user_email_must_be_unique(): void
    {
        $this->expectException(\Illuminate\Database\QueryException::class);

        $role = Role::first();
        User::create([
            'role_id'  => $role->id,
            'name'     => 'User A',
            'email'    => 'duplicate@test.com',
            'password' => Hash::make('password'),
        ]);
        User::create([
            'role_id'  => $role->id,
            'name'     => 'User B',
            'email'    => 'duplicate@test.com',
            'password' => Hash::make('password'),
        ]);
    }

    public function test_booking_code_must_be_unique(): void
    {
        $customer = $this->createCustomer();

        Booking::create([
            'booking_code' => 'STR-TEST-0001',
            'customer_id'  => $customer->id,
            'event_date'   => now()->addMonths(3),
            'total_amount' => 50000000,
            'status'       => Booking::STATUS_PENDING,
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        Booking::create([
            'booking_code' => 'STR-TEST-0001',
            'customer_id'  => $customer->id,
            'event_date'   => now()->addMonths(4),
            'total_amount' => 30000000,
            'status'       => Booking::STATUS_PENDING,
        ]);
    }

    public function test_one_booking_one_event_constraint(): void
    {
        $customer = $this->createCustomer();
        $booking  = Booking::create([
            'booking_code' => 'STR-TEST-EV01',
            'customer_id'  => $customer->id,
            'event_date'   => now()->addMonths(3),
            'total_amount' => 50000000,
            'status'       => Booking::STATUS_CONFIRMED,
        ]);

        Event::create([
            'booking_id' => $booking->id,
            'event_name' => 'Wedding A',
            'start_date' => now()->addMonths(3),
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        Event::create([
            'booking_id' => $booking->id,
            'event_name' => 'Wedding B',
            'start_date' => now()->addMonths(3),
        ]);
    }

    // ════════════════════════════════════════════
    //  4. Foreign Key Tests
    // ════════════════════════════════════════════
    public function test_user_requires_valid_role(): void
    {
        $this->expectException(\Illuminate\Database\QueryException::class);

        User::create([
            'role_id'  => 999,
            'name'     => 'Invalid',
            'email'    => 'invalid@test.com',
            'password' => Hash::make('password'),
        ]);
    }

    public function test_customer_cascades_on_user_delete(): void
    {
        $customer = $this->createCustomer();
        $userId   = $customer->user_id;

        // Force delete (not soft) to trigger cascade
        User::withTrashed()->find($userId)->forceDelete();

        $this->assertDatabaseMissing('customers', ['user_id' => $userId]);
    }

    // ════════════════════════════════════════════
    //  5. Relationship Tests
    // ════════════════════════════════════════════
    public function test_user_belongs_to_role(): void
    {
        $user = User::first();
        $this->assertInstanceOf(Role::class, $user->role);
    }

    public function test_user_has_one_customer(): void
    {
        $customer = $this->createCustomer();
        $user     = $customer->user;

        $this->assertInstanceOf(Customer::class, $user->customer);
        $this->assertEquals($customer->id, $user->customer->id);
    }

    public function test_user_has_one_staff_profile(): void
    {
        $admin = User::where('email', 'superadmin@starla.id')->first();
        StaffProfile::create([
            'user_id'  => $admin->id,
            'position' => 'CEO',
        ]);

        $admin->refresh();
        $this->assertInstanceOf(StaffProfile::class, $admin->staffProfile);
    }

    public function test_package_has_many_services(): void
    {
        $package  = Package::create([
            'name'  => 'Gold Package',
            'slug'  => 'gold-package',
            'price' => 75000000,
            'status' => Package::STATUS_ACTIVE,
        ]);
        $service1 = Service::create(['name' => 'Decoration', 'price' => 10000000]);
        $service2 = Service::create(['name' => 'Catering', 'price' => 20000000]);

        $package->services()->attach($service1->id, ['quantity' => 1]);
        $package->services()->attach($service2->id, ['quantity' => 2]);

        $package->refresh();
        $this->assertCount(2, $package->services);
        $this->assertEquals(2, $package->services()->where('service_id', $service2->id)->first()->pivot->quantity);
    }

    public function test_booking_has_many_items_and_one_event(): void
    {
        $customer = $this->createCustomer();
        $booking  = Booking::create([
            'booking_code' => 'STR-REL-0001',
            'customer_id'  => $customer->id,
            'event_date'   => now()->addMonths(2),
            'total_amount' => 50000000,
            'status'       => Booking::STATUS_CONFIRMED,
        ]);

        BookingItem::create([
            'booking_id' => $booking->id,
            'item_name'  => 'Decoration Standard',
            'quantity'   => 1,
            'unit_price' => 15000000,
            'subtotal'   => 15000000,
        ]);

        $event = Event::create([
            'booking_id' => $booking->id,
            'event_name' => 'Wedding Test',
            'start_date' => now()->addMonths(2),
        ]);

        $booking->refresh();
        $this->assertCount(1, $booking->bookingItems);
        $this->assertInstanceOf(Event::class, $booking->event);
        $this->assertEquals($event->id, $booking->event->id);
    }

    public function test_invoice_has_many_payments(): void
    {
        $customer = $this->createCustomer();
        $booking  = Booking::create([
            'booking_code' => 'STR-INV-0001',
            'customer_id'  => $customer->id,
            'event_date'   => now()->addMonths(2),
            'total_amount' => 50000000,
            'status'       => Booking::STATUS_CONFIRMED,
        ]);

        $invoice = Invoice::create([
            'booking_id'     => $booking->id,
            'invoice_number' => 'INV-TEST-0001',
            'total_amount'   => 50000000,
            'due_date'       => now()->addMonth(),
        ]);

        Payment::create([
            'invoice_id'     => $invoice->id,
            'payment_code'   => 'PAY-TEST-0001',
            'amount'         => 25000000,
            'payment_date'   => now(),
        ]);
        Payment::create([
            'invoice_id'     => $invoice->id,
            'payment_code'   => 'PAY-TEST-0002',
            'amount'         => 25000000,
            'payment_date'   => now(),
        ]);

        $invoice->refresh();
        $this->assertCount(2, $invoice->payments);
    }

    public function test_event_has_staff_and_vendors(): void
    {
        $customer = $this->createCustomer();
        $booking  = Booking::create([
            'booking_code' => 'STR-EVT-0001',
            'customer_id'  => $customer->id,
            'event_date'   => now()->addMonths(3),
            'total_amount' => 80000000,
            'status'       => Booking::STATUS_CONFIRMED,
        ]);

        $event = Event::create([
            'booking_id' => $booking->id,
            'event_name' => 'Grand Wedding',
            'start_date' => now()->addMonths(3),
        ]);

        $planner = User::factory()->withRole(Role::WEDDING_PLANNER)->create();
        $vendor  = Vendor::create(['name' => 'Flower Studio']);

        $event->staff()->attach($planner->id, [
            'assignment'  => 'Lead Coordinator',
            'assigned_at' => now(),
        ]);

        $event->vendors()->attach($vendor->id, [
            'service_description' => 'Floral decoration',
            'agreed_price'        => 15000000,
        ]);

        $event->refresh();
        $this->assertCount(1, $event->staff);
        $this->assertCount(1, $event->vendors);
    }

    // ════════════════════════════════════════════
    //  6. Transaction Data Validation
    // ════════════════════════════════════════════
    public function test_booking_snapshot_preserves_price(): void
    {
        $package  = Package::create([
            'name'   => 'Premium',
            'slug'   => 'premium',
            'price'  => 100000000,
            'status' => Package::STATUS_ACTIVE,
        ]);
        $customer = $this->createCustomer();

        $booking = Booking::create([
            'booking_code'           => 'STR-SNAP-0001',
            'customer_id'            => $customer->id,
            'package_id'             => $package->id,
            'event_date'             => now()->addMonths(6),
            'package_name_snapshot'  => $package->name,
            'package_price_snapshot' => $package->price,
            'total_amount'           => $package->price,
            'status'                 => Booking::STATUS_CONFIRMED,
        ]);

        // Change package price
        $package->update(['price' => 120000000]);

        $booking->refresh();
        $this->assertEquals('100000000.00', $booking->package_price_snapshot);
        $this->assertEquals('Premium', $booking->package_name_snapshot);
    }

    public function test_booking_code_generation(): void
    {
        $code = Booking::generateBookingCode();
        $this->assertStringStartsWith('STR-', $code);
        $this->assertMatchesRegularExpression('/^STR-\d{8}-\d{4}$/', $code);
    }

    // ════════════════════════════════════════════
    //  7. Role Helper Tests
    // ════════════════════════════════════════════
    public function test_user_role_helpers(): void
    {
        $admin = User::where('email', 'superadmin@starla.id')->first();
        $this->assertTrue($admin->isSuperAdmin());
        $this->assertFalse($admin->isCustomer());
        $this->assertTrue($admin->isStaff());

        $customerUser = User::factory()->withRole(Role::CUSTOMER)->create();
        $this->assertTrue($customerUser->isCustomer());
        $this->assertFalse($customerUser->isStaff());
    }

    // ════════════════════════════════════════════
    //  Helpers
    // ════════════════════════════════════════════
    private function createCustomer(): Customer
    {
        $user = User::factory()->withRole(Role::CUSTOMER)->create();

        return Customer::create([
            'user_id' => $user->id,
            'gender'  => 'female',
            'address' => 'Jl. Merdeka No. 1, Jakarta',
        ]);
    }
}
