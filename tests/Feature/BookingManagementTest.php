<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Customer;
use App\Models\Event;
use App\Models\Package;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class BookingManagementTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function createUser(string $roleSlug, array $overrides = []): User
    {
        return User::factory()->withRole($roleSlug)->create($overrides);
    }

    private function createActivePackageWithServices(): array
    {
        $srv1 = Service::create(['name' => 'Dekorasi Pelaminan', 'price' => 15000000, 'is_active' => true]);
        $srv2 = Service::create(['name' => 'Catering 300 Pax', 'price' => 30000000, 'is_active' => true]);
        $srvInactive = Service::create(['name' => 'Layanan Nonaktif', 'price' => 5000000, 'is_active' => false]);

        $package = Package::create([
            'name'           => 'Grand Royale Package',
            'slug'           => 'grand-royale-package',
            'description'    => 'Paket lengkap pernikahan.',
            'price'          => 85000000,
            'guest_capacity' => 300,
            'status'         => Package::STATUS_ACTIVE,
        ]);

        $package->services()->attach([
            $srv1->id        => ['quantity' => 1, 'notes' => 'Bunga segar'],
            $srv2->id        => ['quantity' => 2, 'notes' => 'VIP menu'],
            $srvInactive->id => ['quantity' => 1, 'notes' => 'Hidden'],
        ]);

        return [$package, $srv1, $srv2, $srvInactive];
    }

    // ════════════════════════════════════════════
    //  1. Customer Booking Flow
    // ════════════════════════════════════════════

    public function test_customer_can_submit_booking_with_active_package_and_receive_code(): void
    {
        [$package] = $this->createActivePackageWithServices();
        $customerUser = $this->createUser(Role::CUSTOMER, ['phone' => '081234567890']);
        $adminUser    = $this->createUser(Role::ADMIN);

        // Catalog CTA & booking form accessible
        $this->actingAs($customerUser)
            ->get(route('packages.catalog.show', $package))
            ->assertOk()
            ->assertSee('Pesan Sekarang');

        $this->actingAs($customerUser)
            ->get(route('customer.bookings.create', $package))
            ->assertOk()
            ->assertSee($package->name);

        $payload = [
            'package_id'     => $package->id,
            'phone'          => '081234567890',
            'partner_name'   => 'Rama & Shinta',
            'event_date'     => now()->addMonths(4)->format('Y-m-d'),
            'event_time'     => '10:00',
            'event_location' => 'Grand Ballroom Hotel Mulia, Jakarta',
            'guest_count'    => 250,
            'notes'          => 'Tema ivory dan gold.',
        ];

        // Confirmation page renders official DB price
        $this->actingAs($customerUser)
            ->post(route('customer.bookings.confirm'), $payload)
            ->assertOk()
            ->assertSee('85.000.000');

        // Submit booking
        $response = $this->actingAs($customerUser)->post(route('customer.bookings.store'), $payload);

        $booking = Booking::firstOrFail();
        $response->assertRedirect(route('customer.bookings.success', $booking));

        $this->assertMatchesRegularExpression('/^STR-\d{8}-\d{4}$/', $booking->booking_code);
        $this->assertEquals(Booking::STATUS_PENDING, $booking->status);
        $this->assertEquals($customerUser->id, $booking->customer->user_id);

        // Success & history pages show booking
        $this->actingAs($customerUser)
            ->get(route('customer.bookings.success', $booking))
            ->assertOk()
            ->assertSee($booking->booking_code);

        $this->actingAs($customerUser)
            ->get(route('customer.bookings.index'))
            ->assertOk()
            ->assertSee($booking->booking_code);

        // Database notifications created for customer & admin, audit log recorded
        $this->assertCount(1, $customerUser->fresh()->notifications);
        $this->assertGreaterThanOrEqual(1, $adminUser->fresh()->notifications->count());
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $customerUser->id,
            'action'  => 'create_booking',
            'module'  => 'bookings',
        ]);
    }

    public function test_customer_cannot_book_draft_or_inactive_packages(): void
    {
        $customerUser = $this->createUser(Role::CUSTOMER);
        $draftPkg     = Package::create(['name' => 'Draft Pkg', 'slug' => 'draft-pkg', 'price' => 30000000, 'status' => Package::STATUS_DRAFT]);
        $inactivePkg  = Package::create(['name' => 'Inactive Pkg', 'slug' => 'inactive-pkg', 'price' => 30000000, 'status' => Package::STATUS_INACTIVE]);

        $this->actingAs($customerUser)->get(route('customer.bookings.create', $draftPkg))->assertForbidden();
        $this->actingAs($customerUser)->get(route('customer.bookings.create', $inactivePkg))->assertForbidden();

        $basePayload = [
            'phone'          => '081234567890',
            'event_date'     => now()->addMonths(3)->format('Y-m-d'),
            'event_location' => 'Balai Kartini Jakarta',
            'guest_count'    => 100,
        ];

        $this->actingAs($customerUser)
            ->post(route('customer.bookings.store'), $basePayload + ['package_id' => $draftPkg->id])
            ->assertSessionHasErrors('package_id');

        $this->actingAs($customerUser)
            ->post(route('customer.bookings.store'), $basePayload + ['package_id' => $inactivePkg->id])
            ->assertSessionHasErrors('package_id');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_customer_cannot_spoof_price_status_code_or_other_customer_on_booking(): void
    {
        [$package] = $this->createActivePackageWithServices();
        $customerA = $this->createUser(Role::CUSTOMER);
        $customerB = $this->createUser(Role::CUSTOMER);
        $custBProfile = Customer::create(['user_id' => $customerB->id]);

        $response = $this->actingAs($customerA)->post(route('customer.bookings.store'), [
            'package_id'             => $package->id,
            'customer_id'            => $custBProfile->id, // spoof attempt
            'user_id'                => $customerB->id,    // spoof attempt
            'package_price_snapshot' => 1000,              // spoof attempt
            'total_amount'           => 1000,              // spoof attempt
            'status'                 => Booking::STATUS_CONFIRMED, // spoof attempt
            'booking_code'           => 'HACK-0001',       // spoof attempt
            'phone'                  => '081234567890',
            'event_date'             => now()->addMonths(3)->format('Y-m-d'),
            'event_location'         => 'Hotel Kempinski Jakarta',
            'guest_count'            => 100,
        ]);

        $booking = Booking::firstOrFail();
        $response->assertRedirect(route('customer.bookings.success', $booking));

        $this->assertEquals($customerA->id, $booking->customer->user_id);
        $this->assertNotEquals($custBProfile->id, $booking->customer_id);
        $this->assertEquals('85000000.00', $booking->package_price_snapshot);
        $this->assertEquals('85000000.00', $booking->total_amount);
        $this->assertEquals(Booking::STATUS_PENDING, $booking->status);
        $this->assertNotEquals('HACK-0001', $booking->booking_code);
    }

    public function test_booking_rejects_past_dates_and_excessive_guest_count(): void
    {
        [$package] = $this->createActivePackageWithServices(); // guest_capacity = 300
        $customerUser = $this->createUser(Role::CUSTOMER);

        // Past date rejected
        $this->actingAs($customerUser)->post(route('customer.bookings.store'), [
            'package_id'     => $package->id,
            'phone'          => '081234567890',
            'event_date'     => now()->subDay()->format('Y-m-d'),
            'event_location' => 'Gedung Pernikahan',
            'guest_count'    => 100,
        ])->assertSessionHasErrors('event_date');

        // Today rejected
        $this->actingAs($customerUser)->post(route('customer.bookings.store'), [
            'package_id'     => $package->id,
            'phone'          => '081234567890',
            'event_date'     => now()->format('Y-m-d'),
            'event_location' => 'Gedung Pernikahan',
            'guest_count'    => 100,
        ])->assertSessionHasErrors('event_date');

        // Guest count > package capacity (300) rejected
        $this->actingAs($customerUser)->post(route('customer.bookings.store'), [
            'package_id'     => $package->id,
            'phone'          => '081234567890',
            'event_date'     => now()->addMonths(2)->format('Y-m-d'),
            'event_location' => 'Gedung Pernikahan',
            'guest_count'    => 350,
        ])->assertSessionHasErrors('guest_count');

        // Guest count 0 rejected
        $this->actingAs($customerUser)->post(route('customer.bookings.store'), [
            'package_id'     => $package->id,
            'phone'          => '081234567890',
            'event_date'     => now()->addMonths(2)->format('Y-m-d'),
            'event_location' => 'Gedung Pernikahan',
            'guest_count'    => 0,
        ])->assertSessionHasErrors('guest_count');
    }

    public function test_customer_cannot_view_or_cancel_other_customers_booking(): void
    {
        [$package] = $this->createActivePackageWithServices();
        $customerA = $this->createUser(Role::CUSTOMER);
        $customerB = $this->createUser(Role::CUSTOMER);

        $booking = app(BookingManagementService::class)->createBooking($customerA, $package->id, [
            'phone'          => '081234567890',
            'event_date'     => now()->addMonths(3)->format('Y-m-d'),
            'event_location' => 'Hotel Dharmawangsa',
            'guest_count'    => 120,
        ]);

        $this->actingAs($customerB)->get(route('customer.bookings.show', $booking))->assertForbidden();
        $this->actingAs($customerB)->get(route('customer.bookings.success', $booking))->assertForbidden();
        $this->actingAs($customerB)->patch(route('customer.bookings.cancel', $booking), [
            'cancellation_reason' => 'Coba batalkan milik orang lain',
        ])->assertForbidden();

        $this->assertEquals(Booking::STATUS_PENDING, $booking->fresh()->status);
    }

    public function test_customer_can_cancel_pending_booking_but_not_confirmed_booking(): void
    {
        [$package] = $this->createActivePackageWithServices();
        $customerUser = $this->createUser(Role::CUSTOMER);
        $adminUser    = $this->createUser(Role::ADMIN);
        $service      = app(BookingManagementService::class);

        $pendingBooking = $service->createBooking($customerUser, $package->id, [
            'phone'          => '081234567890',
            'event_date'     => now()->addMonths(3)->format('Y-m-d'),
            'event_location' => 'Villa Lembang',
            'guest_count'    => 100,
        ]);

        $this->actingAs($customerUser)
            ->patch(route('customer.bookings.cancel', $pendingBooking), ['cancellation_reason' => 'Ganti tanggal'])
            ->assertRedirect(route('customer.bookings.show', $pendingBooking));
        $this->assertEquals(Booking::STATUS_CANCELLED, $pendingBooking->fresh()->status);

        // Second booking approved by admin cannot be cancelled by customer
        $confirmedBooking = $service->createBooking($customerUser, $package->id, [
            'phone'          => '081234567890',
            'event_date'     => now()->addMonths(5)->format('Y-m-d'),
            'event_location' => 'Hotel Ritz Carlton',
            'guest_count'    => 200,
        ]);
        $service->transitionStatus($confirmedBooking, $adminUser, Booking::STATUS_CONFIRMED);

        $this->actingAs($customerUser)
            ->patch(route('customer.bookings.cancel', $confirmedBooking), ['cancellation_reason' => 'Ingin batal'])
            ->assertForbidden();
        $this->assertEquals(Booking::STATUS_CONFIRMED, $confirmedBooking->fresh()->status);
    }

    // ════════════════════════════════════════════
    //  2. Snapshot Integrity & Soft-Delete Safety
    // ════════════════════════════════════════════

    public function test_snapshot_preserves_package_name_price_and_items_after_package_changes_or_soft_delete(): void
    {
        [$package, $srv1, $srv2, $srvInactive] = $this->createActivePackageWithServices();
        $customerUser = $this->createUser(Role::CUSTOMER);

        $booking = app(BookingManagementService::class)->createBooking($customerUser, $package->id, [
            'phone'          => '081234567890',
            'event_date'     => now()->addMonths(4)->format('Y-m-d'),
            'event_location' => 'The Ritz-Carlton Jakarta',
            'guest_count'    => 200,
        ]);

        // Only 2 active services captured in booking_items
        $this->assertCount(2, $booking->bookingItems);
        $this->assertDatabaseHas('booking_items', [
            'booking_id' => $booking->id,
            'item_name'  => 'Catering 300 Pax',
            'quantity'   => 2,
            'unit_price' => '30000000.00',
            'subtotal'   => '60000000.00',
        ]);
        $this->assertDatabaseMissing('booking_items', [
            'booking_id' => $booking->id,
            'item_name'  => 'Layanan Nonaktif',
        ]);

        // Change package name & price and service price, then soft-delete package
        $package->update([
            'name'  => 'Platinum Super New',
            'price' => 150000000,
        ]);
        $srv1->update(['name' => 'Dekorasi Baru', 'price' => 50000000]);
        $package->delete();

        $booking->refresh();
        $this->assertEquals('Grand Royale Package', $booking->package_name_snapshot);
        $this->assertEquals('85000000.00', $booking->package_price_snapshot);
        $this->assertEquals('85000000.00', $booking->total_amount);

        // Detail page still loads cleanly even after package soft delete
        $this->actingAs($customerUser)
            ->get(route('customer.bookings.show', $booking))
            ->assertOk()
            ->assertSee('Grand Royale Package')
            ->assertSee('85.000.000')
            ->assertSee('Dekorasi Pelaminan');
    }

    // ════════════════════════════════════════════
    //  3. Admin Workflow, Status Machine & History
    // ════════════════════════════════════════════

    public function test_admin_can_view_approve_reject_and_see_status_histories_but_cannot_mutate_final_status(): void
    {
        [$package] = $this->createActivePackageWithServices();
        $customerUser = $this->createUser(Role::CUSTOMER);
        $adminUser    = $this->createUser(Role::ADMIN);
        $service      = app(BookingManagementService::class);

        $booking1 = $service->createBooking($customerUser, $package->id, [
            'phone'          => '081234567890',
            'event_date'     => now()->addMonths(4)->format('Y-m-d'),
            'event_location' => 'Balai Samudera',
            'guest_count'    => 200,
        ]);

        $booking2 = $service->createBooking($customerUser, $package->id, [
            'phone'          => '081234567890',
            'event_date'     => now()->addMonths(6)->format('Y-m-d'),
            'event_location' => 'Hotel Shangri-La',
            'guest_count'    => 250,
        ]);

        $this->actingAs($adminUser)->get(route('bookings.index'))->assertOk()->assertSee($booking1->booking_code);
        $this->actingAs($adminUser)->get(route('bookings.show', $booking1))->assertOk();

        // Approve booking 1
        $this->actingAs($adminUser)->patch(route('bookings.update-status', $booking1), [
            'status' => Booking::STATUS_CONFIRMED,
            'reason' => 'Jadwal tersedia dan data lengkap.',
        ])->assertRedirect(route('bookings.show', $booking1));

        $booking1->refresh();
        $this->assertEquals(Booking::STATUS_CONFIRMED, $booking1->status);
        $this->assertEquals($adminUser->id, $booking1->reviewed_by);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id'  => $booking1->id,
            'from_status' => Booking::STATUS_PENDING,
            'to_status'   => Booking::STATUS_CONFIRMED,
            'changed_by'  => $adminUser->id,
        ]);

        // Reject booking 2 without reason fails validation
        $this->actingAs($adminUser)->patch(route('bookings.update-status', $booking2), [
            'status' => Booking::STATUS_REJECTED,
            'reason' => '',
        ])->assertSessionHasErrors('reason');

        // Reject booking 2 with reason succeeds
        $this->actingAs($adminUser)->patch(route('bookings.update-status', $booking2), [
            'status' => Booking::STATUS_REJECTED,
            'reason' => 'Lokasi di luar area operasional saat tanggal tersebut.',
        ])->assertRedirect(route('bookings.show', $booking2));

        $booking2->refresh();
        $this->assertEquals(Booking::STATUS_REJECTED, $booking2->status);
        $this->assertEquals('Lokasi di luar area operasional saat tanggal tersebut.', $booking2->rejection_reason);

        // Final status (rejected) cannot be changed back to confirmed
        $this->actingAs($adminUser)->patch(route('bookings.update-status', $booking2), [
            'status' => Booking::STATUS_CONFIRMED,
        ])->assertForbidden();
    }

    // ════════════════════════════════════════════
    //  4. Authorization & Wedding Planner Scope
    // ════════════════════════════════════════════

    public function test_role_authorization_boundaries_for_guest_customer_and_wedding_planner(): void
    {
        [$package] = $this->createActivePackageWithServices();
        $customerUser  = $this->createUser(Role::CUSTOMER);
        $plannerUser   = $this->createUser(Role::WEDDING_PLANNER);
        $otherPlanner  = $this->createUser(Role::WEDDING_PLANNER);

        $booking = app(BookingManagementService::class)->createBooking($customerUser, $package->id, [
            'phone'          => '081234567890',
            'event_date'     => now()->addMonths(4)->format('Y-m-d'),
            'event_location' => 'Hotel Indonesia Kempinski',
            'guest_count'    => 180,
        ]);

        // Guest redirected to login
        $this->get(route('customer.bookings.index'))->assertRedirect('/login');
        $this->post(route('customer.bookings.store'), [])->assertRedirect('/login');
        $this->get(route('bookings.index'))->assertRedirect('/login');

        // Customer blocked from admin booking routes
        $this->actingAs($customerUser)->get(route('bookings.index'))->assertForbidden();
        $this->actingAs($customerUser)->get(route('bookings.show', $booking))->assertForbidden();
        $this->actingAs($customerUser)->patch(route('bookings.update-status', $booking), [
            'status' => Booking::STATUS_CONFIRMED,
        ])->assertForbidden();

        // Wedding planner without event assignment cannot view detail or process booking
        $this->actingAs($plannerUser)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertDontSee($booking->booking_code);
        $this->actingAs($plannerUser)->get(route('bookings.show', $booking))->assertForbidden();
        $this->actingAs($plannerUser)->patch(route('bookings.update-status', $booking), [
            'status' => Booking::STATUS_CONFIRMED,
        ])->assertForbidden();

        // Assign event to $plannerUser: now read-only allowed for $plannerUser, still forbidden for $otherPlanner
        $event = Event::create([
            'booking_id' => $booking->id,
            'event_name' => 'Wedding Event Assigned',
            'start_date' => $booking->event_date,
        ]);
        $event->staff()->attach($plannerUser->id, ['assignment' => 'Lead Planner', 'assigned_at' => now()]);

        $this->actingAs($plannerUser)->get(route('bookings.index'))->assertOk()->assertSee($booking->booking_code);
        $this->actingAs($plannerUser)->get(route('bookings.show', $booking))->assertOk();
        $this->actingAs($plannerUser)->patch(route('bookings.update-status', $booking), [
            'status' => Booking::STATUS_CONFIRMED,
        ])->assertForbidden();

        $this->actingAs($otherPlanner)->get(route('bookings.show', $booking))->assertForbidden();
    }

    // ════════════════════════════════════════════
    //  5. Transaction Atomicity & Unique Booking Code
    // ════════════════════════════════════════════

    public function test_failed_booking_transaction_does_not_leave_partial_records(): void
    {
        [$package] = $this->createActivePackageWithServices();
        $customerUser = $this->createUser(Role::CUSTOMER);

        // Force failure inside BookingItem::creating listener
        BookingItem::creating(function () {
            throw new RuntimeException('Simulated database error while creating booking item.');
        });

        try {
            app(BookingManagementService::class)->createBooking($customerUser, $package->id, [
                'phone'          => '081234567890',
                'event_date'     => now()->addMonths(3)->format('Y-m-d'),
                'event_location' => 'Hotel Fairmont',
                'guest_count'    => 150,
            ]);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertDatabaseCount('bookings', 0);
            $this->assertDatabaseCount('booking_items', 0);
            $this->assertDatabaseCount('booking_status_histories', 0);
        } finally {
            BookingItem::flushEventListeners();
        }
    }

    public function test_generated_booking_codes_are_unique_across_multiple_bookings(): void
    {
        [$package] = $this->createActivePackageWithServices();
        $customerUser = $this->createUser(Role::CUSTOMER);
        $service      = app(BookingManagementService::class);

        $codes = [];
        for ($i = 1; $i <= 5; $i++) {
            $booking = $service->createBooking($customerUser, $package->id, [
                'phone'          => '081234567890',
                'event_date'     => now()->addMonths(2)->addDays($i)->format('Y-m-d'),
                'event_location' => "Venue {$i}",
                'guest_count'    => 100,
            ]);
            $codes[] = $booking->booking_code;
        }

        $this->assertCount(5, array_unique($codes));
    }
}
