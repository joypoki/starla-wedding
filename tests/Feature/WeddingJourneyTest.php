<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ChecklistItem;
use App\Models\ChecklistTemplate;
use App\Models\Event;
use App\Models\EventActivityLog;
use App\Models\EventStaff;
use App\Models\EventVendor;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Rundown;
use App\Models\User;
use App\Models\Vendor;
use App\Services\BookingManagementService;
use App\Services\EventManagementService;
use App\Services\PaymentManagementService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class WeddingJourneyTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function createUser(string $roleSlug, array $overrides = []): User
    {
        return User::factory()->withRole($roleSlug)->create($overrides);
    }

    private function createConfirmedBookingAndEvent(?User $customerUser = null): array
    {
        $customerUser ??= $this->createUser(Role::CUSTOMER);
        $adminUser      = $this->createUser(Role::ADMIN);

        $package = Package::create([
            'name'   => 'Royal Wedding',
            'slug'   => 'royal-wedding-' . uniqid(),
            'price'  => 90000000,
            'status' => Package::STATUS_ACTIVE,
        ]);

        $bookingService = app(BookingManagementService::class);
        $booking = $bookingService->createBooking($customerUser, $package->id, [
            'phone'          => '081234567890',
            'partner_name'   => 'Andi & Maya',
            'event_date'     => now()->addMonths(3)->format('Y-m-d'),
            'event_location' => 'Grand Ballroom Kempinski',
            'guest_count'    => 300,
        ]);

        $booking = $bookingService->transitionStatus($booking, $adminUser, Booking::STATUS_CONFIRMED);
        $event   = $booking->event()->firstOrFail();

        return [$customerUser, $adminUser, $booking, $event];
    }

    // ════════════════════════════════════════════
    //  1. Event Creation, Idempotency & Cancellation Sync
    // ════════════════════════════════════════════

    public function test_confirmed_booking_creates_event_idempotently_and_pending_rejected_cannot(): void
    {
        [$customerUser, $adminUser, $booking, $event] = $this->createConfirmedBookingAndEvent();

        $this->assertEquals($booking->id, $event->booking_id);
        $this->assertEquals(Event::STATUS_PLANNING, $event->status);
        $this->assertEquals(0, $event->progress);

        // Idempotent: second call returns same event
        $again = app(EventManagementService::class)->createForConfirmedBooking($booking, $adminUser);
        $this->assertEquals($event->id, $again->id);
        $this->assertDatabaseCount('events', 1);

        // Pending & Rejected booking cannot create an event
        $pkg = Package::create(['name' => 'Gold', 'slug' => 'gold-' . uniqid(), 'price' => 40000000, 'status' => Package::STATUS_ACTIVE]);
        $pending = app(BookingManagementService::class)->createBooking($customerUser, $pkg->id, [
            'phone'          => '081234567890',
            'event_date'     => now()->addMonths(5)->format('Y-m-d'),
            'event_location' => 'Jakarta',
            'guest_count'    => 100,
        ]);

        $this->actingAs($adminUser)->post(route('events.store'), ['booking_id' => $pending->id])
            ->assertSessionHasErrors('booking_id');

        $rejected = app(BookingManagementService::class)->transitionStatus($pending, $adminUser, Booking::STATUS_REJECTED, 'Penuh');
        $this->actingAs($adminUser)->post(route('events.store'), ['booking_id' => $rejected->id])
            ->assertSessionHasErrors('booking_id');
    }

    public function test_cancelling_booking_cancels_event_without_deleting_checklists_rundowns_or_financial_records(): void
    {
        [$customerUser, $adminUser, $booking, $event] = $this->createConfirmedBookingAndEvent();

        ChecklistItem::create([
            'event_id' => $event->id,
            'title'    => 'Konfirmasi Venue',
            'status'   => ChecklistItem::STATUS_PENDING,
        ]);
        Rundown::create([
            'event_id' => $event->id,
            'title'    => 'Rundown Utama',
            'status'   => Rundown::STATUS_APPROVED,
        ]);

        app(BookingManagementService::class)->transitionStatus($booking, $adminUser, Booking::STATUS_CANCELLED, 'Jadwal diubah');

        $this->assertEquals(Event::STATUS_CANCELLED, $event->fresh()->status);
        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseCount('checklist_items', 1);
        $this->assertDatabaseCount('rundowns', 1);
        $this->assertDatabaseHas('invoices', ['booking_id' => $booking->id, 'status' => Invoice::STATUS_CANCELLED]);
    }

    public function test_failed_event_creation_transaction_leaves_no_partial_data(): void
    {
        $customerUser = $this->createUser(Role::CUSTOMER);
        $adminUser    = $this->createUser(Role::ADMIN);
        $pkg = Package::create(['name' => 'Tx Pkg', 'slug' => 'tx-pkg', 'price' => 30000000, 'status' => Package::STATUS_ACTIVE]);

        // Directly insert a confirmed booking without auto-event to test EventManagementService rollback
        $booking = Booking::create([
            'booking_code'           => Booking::generateBookingCode(),
            'customer_id'            => \App\Models\Customer::create(['user_id' => $customerUser->id])->id,
            'package_id'             => $pkg->id,
            'event_date'             => now()->addMonths(4),
            'package_name_snapshot'  => $pkg->name,
            'package_price_snapshot' => $pkg->price,
            'total_amount'           => $pkg->price,
            'status'                 => Booking::STATUS_CONFIRMED,
        ]);

        EventActivityLog::creating(function () {
            throw new RuntimeException('Simulated activity log failure.');
        });

        try {
            app(EventManagementService::class)->createForConfirmedBooking($booking, $adminUser);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertDatabaseCount('events', 0);
        } finally {
            EventActivityLog::flushEventListeners();
        }
    }

    public function test_completed_event_cannot_revert_back_to_preparation(): void
    {
        [, $adminUser, , $event] = $this->createConfirmedBookingAndEvent();
        $eventService = app(EventManagementService::class);

        $eventService->transitionStatus($event, $adminUser, Event::STATUS_PREPARATION);
        $eventService->transitionStatus($event, $adminUser, Event::STATUS_ONGOING);
        $eventService->transitionStatus($event, $adminUser, Event::STATUS_COMPLETED);

        $this->actingAs($adminUser)->patch(route('events.update-status', $event), [
            'status' => Event::STATUS_PREPARATION,
        ])->assertForbidden();

        $this->assertEquals(Event::STATUS_COMPLETED, $event->fresh()->status);
    }

    // ════════════════════════════════════════════
    //  2. Staff & Wedding Planner Assignment
    // ════════════════════════════════════════════

    public function test_admin_can_assign_planner_cannot_assign_customer_or_duplicate_and_removal_keeps_history(): void
    {
        [$customerUser, $adminUser, , $event] = $this->createConfirmedBookingAndEvent();
        $plannerA = $this->createUser(Role::WEDDING_PLANNER, ['name' => 'Planner A']);
        $plannerB = $this->createUser(Role::WEDDING_PLANNER, ['name' => 'Planner B']);

        // Cannot assign Customer as staff/planner
        $this->actingAs($adminUser)->post(route('events.staff.assign', $event), [
            'staff_id'   => $customerUser->id,
            'assignment' => 'Wedding Planner',
        ])->assertSessionHasErrors('staff_id');

        // Assign Planner A
        $this->actingAs($adminUser)->post(route('events.staff.assign', $event), [
            'staff_id'   => $plannerA->id,
            'assignment' => 'Lead Wedding Planner',
        ])->assertRedirect(route('events.show', ['event' => $event, 'tab' => 'team']));

        $assignment = EventStaff::where('event_id', $event->id)->where('staff_id', $plannerA->id)->firstOrFail();

        // Duplicate assignment rejected
        $this->actingAs($adminUser)->post(route('events.staff.assign', $event), [
            'staff_id'   => $plannerA->id,
            'assignment' => 'Second Role',
        ])->assertSessionHas('error');
        $this->assertDatabaseCount('event_staff', 1);

        // Planner A can view assigned event & dashboard, Planner B is forbidden
        $this->actingAs($plannerA)->get(route('wedding-planner.dashboard'))->assertOk()->assertSee($event->event_name);
        $this->actingAs($plannerA)->get(route('events.show', $event))->assertOk();
        $this->actingAs($plannerB)->get(route('events.index'))->assertOk()->assertDontSee($event->event_name);
        $this->actingAs($plannerB)->get(route('events.show', $event))->assertForbidden();

        // Removing Planner A preserves event & activity history
        $this->actingAs($adminUser)->delete(route('events.staff.remove', [$event, $assignment]))
            ->assertRedirect(route('events.show', ['event' => $event, 'tab' => 'team']));

        $this->assertDatabaseCount('event_staff', 0);
        $this->assertDatabaseHas('event_activity_logs', ['event_id' => $event->id, 'action' => 'staff_assigned']);
        $this->assertDatabaseHas('event_activity_logs', ['event_id' => $event->id, 'action' => 'staff_removed']);
    }

    // ════════════════════════════════════════════
    //  3. Checklist, Template Idempotency & Progress Calculation
    // ════════════════════════════════════════════

    public function test_checklist_templates_are_idempotent_and_progress_is_calculated_from_actual_completion(): void
    {
        [$customerUser, $adminUser, , $event] = $this->createConfirmedBookingAndEvent();
        $planner = $this->createUser(Role::WEDDING_PLANNER);
        app(EventManagementService::class)->assignStaff($event, $adminUser, $planner->id, 'Lead');

        ChecklistTemplate::create(['title' => 'Konfirmasi Venue', 'days_before_event' => 90, 'sort_order' => 1, 'is_active' => true]);
        ChecklistTemplate::create(['title' => 'Technical Meeting', 'days_before_event' => 7, 'sort_order' => 2, 'is_active' => true]);

        // Apply templates twice -> still only 2 items
        $this->actingAs($planner)->post(route('events.checklists.apply-templates', $event))
            ->assertRedirect(route('events.show', ['event' => $event, 'tab' => 'checklist']));
        $this->actingAs($planner)->post(route('events.checklists.apply-templates', $event))
            ->assertRedirect(route('events.show', ['event' => $event, 'tab' => 'checklist']));

        $this->assertCount(2, $event->fresh()->checklistItems);
        $this->assertEquals(0, $event->fresh()->progress);

        // Complete 1 of 2 items -> progress 50%
        $firstItem = $event->checklistItems()->first();
        $this->actingAs($planner)->patch(route('events.checklists.update', [$event, $firstItem]), [
            'title'               => $firstItem->title,
            'priority'            => 'high',
            'status'              => ChecklistItem::STATUS_COMPLETED,
            'is_customer_visible' => true,
        ])->assertRedirect(route('events.show', ['event' => $event, 'tab' => 'checklist']));

        $this->assertEquals(50, $event->fresh()->progress);

        // Trying to spoof progress directly in event update does not change calculated progress
        $this->actingAs($adminUser)->put(route('events.update', $event), [
            'event_name' => $event->event_name,
            'start_date' => $event->start_date->format('Y-m-d'),
            'progress'   => 100, // spoof attempt
        ]);
        $this->assertEquals(50, $event->fresh()->progress);

        // Customer cannot mutate checklist and sees only customer-visible items
        $this->actingAs($customerUser)->post(route('events.checklists.store', $event), [
            'title'    => 'Hack Checklist',
            'priority' => 'high',
            'status'   => 'completed',
        ])->assertForbidden();

        $journeyResp = $this->actingAs($customerUser)->get(route('customer.journey.show', $event));
        $journeyResp->assertOk()
            ->assertSee('Konfirmasi Venue')
            ->assertDontSee('Technical Meeting'); // second template item has default is_customer_visible = false
    }

    // ════════════════════════════════════════════
    //  4. Timeline, Rundown & Vendor Integration
    // ════════════════════════════════════════════

    public function test_timeline_chronology_validation_and_rundown_publication_visibility(): void
    {
        [$customerUser, $adminUser, , $event] = $this->createConfirmedBookingAndEvent();
        $planner      = $this->createUser(Role::WEDDING_PLANNER);
        $otherPlanner = $this->createUser(Role::WEDDING_PLANNER);
        app(EventManagementService::class)->assignStaff($event, $adminUser, $planner->id, 'Coordinator');

        // Invalid timeline (end_at < start_at) rejected
        $this->actingAs($planner)->post(route('events.timelines.store', $event), [
            'title'    => 'Bad Timeline',
            'start_at' => '2027-02-10 10:00',
            'end_at'   => '2027-02-09 09:00',
            'status'   => 'scheduled',
        ])->assertSessionHasErrors('end_at');

        // Other planner cannot manage timeline
        $this->actingAs($otherPlanner)->post(route('events.timelines.store', $event), [
            'title'    => 'Hijack',
            'start_at' => '2027-02-10 10:00',
            'status'   => 'scheduled',
        ])->assertForbidden();

        // Create two timelines out of chronological order; model orders chronologically
        $this->actingAs($planner)->post(route('events.timelines.store', $event), [
            'title'               => 'H-7 Final Rundown',
            'start_at'            => '2027-02-10 10:00',
            'status'              => 'scheduled',
            'is_customer_visible' => true,
        ])->assertRedirect();

        $this->actingAs($planner)->post(route('events.timelines.store', $event), [
            'title'               => 'H-30 Konfirmasi Vendor',
            'start_at'            => '2027-01-15 10:00',
            'status'              => 'scheduled',
            'is_customer_visible' => true,
        ])->assertRedirect();

        $ordered = $event->fresh()->timelines->pluck('title')->all();
        $this->assertEquals(['H-30 Konfirmasi Vendor', 'H-7 Final Rundown'], $ordered);

        // Rundown draft vs published visibility for Customer
        $draftRundown = Rundown::create(['event_id' => $event->id, 'title' => 'Rundown Internal Draft', 'status' => Rundown::STATUS_DRAFT]);
        $pubRundown   = Rundown::create(['event_id' => $event->id, 'title' => 'Rundown Resmi Hari H', 'status' => Rundown::STATUS_APPROVED]);

        // Invalid rundown item (end_time <= start_time) rejected
        $this->actingAs($planner)->post(route('events.rundowns.items.store', [$event, $pubRundown]), [
            'activity'   => 'Acara Pagi',
            'start_time' => '10:00',
            'end_time'   => '09:00',
        ])->assertSessionHasErrors('end_time');

        $this->actingAs($planner)->post(route('events.rundowns.items.store', [$event, $pubRundown]), [
            'activity'   => 'Akad Nikah',
            'start_time' => '08:00',
            'end_time'   => '09:30',
            'sort_order' => 1,
        ])->assertRedirect();

        // Customer sees published rundown and can print it, but CANNOT see/print draft rundown
        $this->actingAs($customerUser)->get(route('customer.journey.show', $event))
            ->assertOk()
            ->assertSee('Rundown Resmi Hari H')
            ->assertSee('Akad Nikah')
            ->assertDontSee('Rundown Internal Draft');

        $this->actingAs($customerUser)->get(route('customer.journey.rundowns.print', [$event, $pubRundown]))->assertOk();
        $this->actingAs($customerUser)->get(route('customer.journey.rundowns.print', [$event, $draftRundown]))->assertForbidden();
    }

    public function test_vendor_assignment_prevents_duplicates_and_removal_preserves_master_vendor(): void
    {
        [, $adminUser, , $event] = $this->createConfirmedBookingAndEvent();
        $vendor = Vendor::create(['name' => 'Orchid Decor', 'category' => 'Dekorasi', 'status' => Vendor::STATUS_ACTIVE]);

        $this->actingAs($adminUser)->post(route('events.vendors.assign', $event), [
            'vendor_id'           => $vendor->id,
            'service_description' => 'Dekorasi bunga pelaminan',
            'status'              => 'assigned',
        ])->assertRedirect(route('events.show', ['event' => $event, 'tab' => 'vendors']));

        // Duplicate assignment fails cleanly
        $this->actingAs($adminUser)->post(route('events.vendors.assign', $event), [
            'vendor_id' => $vendor->id,
            'status'    => 'assigned',
        ])->assertSessionHas('error');
        $this->assertDatabaseCount('event_vendors', 1);

        $ev = EventVendor::firstOrFail();
        $this->actingAs($adminUser)->delete(route('events.vendors.remove', [$event, $ev]))->assertRedirect();

        $this->assertDatabaseCount('event_vendors', 0);
        $this->assertDatabaseHas('vendors', ['id' => $vendor->id, 'deleted_at' => null]);
    }

    // ════════════════════════════════════════════
    //  5. Customer Isolation & Financial Security
    // ════════════════════════════════════════════

    public function test_customer_isolation_and_financial_security_against_wedding_planner(): void
    {
        Storage::fake('local');
        [$customerA, $adminUser, $bookingA, $eventA] = $this->createConfirmedBookingAndEvent();
        $customerB = $this->createUser(Role::CUSTOMER);
        $planner   = $this->createUser(Role::WEDDING_PLANNER);

        app(EventManagementService::class)->assignStaff($eventA, $adminUser, $planner->id, 'Lead Planner');

        $invoiceA = $bookingA->invoice()->firstOrFail();
        $originalTotal = $invoiceA->total_amount;

        $paymentA = app(PaymentManagementService::class)->submitPayment(
            $invoiceA,
            $customerA,
            ['amount' => '10000000', 'payment_method' => Payment::METHOD_BANK_TRANSFER, 'payment_date' => now()->format('Y-m-d H:i:s')],
            UploadedFile::fake()->image('bukti.jpg')
        );

        // Customer B cannot access Customer A's wedding journey
        $this->actingAs($customerB)->get(route('customer.journey.show', $eventA))->assertForbidden();

        // Wedding Planner can access assigned event, but CANNOT access invoice or payment proof
        $this->actingAs($planner)->get(route('events.show', $eventA))->assertOk();
        $this->actingAs($planner)->get(route('invoices.index'))->assertForbidden();
        $this->actingAs($planner)->get(route('invoices.show', $invoiceA))->assertForbidden();
        $this->actingAs($planner)->get(route('payments.proof', $paymentA))->assertForbidden();

        // Assigning vendor with agreed_price never modifies customer invoice total
        $vendor = Vendor::create(['name' => 'Catering Elite', 'status' => Vendor::STATUS_ACTIVE]);
        app(EventManagementService::class)->assignVendor($eventA, $adminUser, [
            'vendor_id'    => $vendor->id,
            'agreed_price' => 55000000,
            'status'       => 'confirmed',
        ]);
        $this->assertEquals($originalTotal, $invoiceA->fresh()->total_amount);

        // Guest redirected to login
        auth()->logout();
        $this->get(route('customer.journey.index'))->assertRedirect('/login');
        $this->get(route('events.index'))->assertRedirect('/login');
    }
}
