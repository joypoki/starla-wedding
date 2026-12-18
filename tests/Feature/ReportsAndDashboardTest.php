<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\ChecklistItem;
use App\Models\Customer;
use App\Models\Event;
use App\Models\EventStaff;
use App\Models\EventVendor;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Portfolio;
use App\Models\Role;
use App\Models\User;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReportsAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function createUser(string $roleSlug, string $name = 'Test User'): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        return User::create([
            'role_id'   => $role->id,
            'name'      => $name,
            'email'     => uniqid($roleSlug . '_') . '@starla.test',
            'password'  => Hash::make('Password123!'),
            'is_active' => true,
        ]);
    }

    public function test_all_dashboards_and_reports_handle_empty_dataset_without_errors(): void
    {
        $superAdmin = $this->createUser(Role::SUPER_ADMIN, 'SA Empty');
        $admin      = $this->createUser(Role::ADMIN, 'Admin Empty');
        $planner    = $this->createUser(Role::WEDDING_PLANNER, 'Planner Empty');
        $custUser   = $this->createUser(Role::CUSTOMER, 'Customer Empty');
        Customer::create(['user_id' => $custUser->id]);

        $this->actingAs($superAdmin)->get(route('super-admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($planner)->get(route('wedding-planner.dashboard'))->assertOk();
        $this->actingAs($custUser)->get(route('customer.dashboard'))->assertOk();

        foreach ([
            'reports.index',
            'reports.bookings',
            'reports.financial',
            'reports.invoices',
            'reports.payments',
            'reports.events',
            'reports.packages',
            'reports.vendors',
            'reports.activities',
        ] as $route) {
            $this->actingAs($superAdmin)->get(route($route))->assertOk();
        }
    }

    public function test_financial_report_uses_exact_cents_separates_cancelled_invoices_and_matches_dashboard(): void
    {
        $superAdmin = $this->createUser(Role::SUPER_ADMIN, 'SA Finance');
        $custUser   = $this->createUser(Role::CUSTOMER, 'Customer Finance');
        $customer   = Customer::create(['user_id' => $custUser->id]);
        $package    = Package::create([
            'name'   => 'Gold Ballroom',
            'slug'   => 'gold-ballroom',
            'price'  => 30000000,
            'status' => Package::STATUS_ACTIVE,
        ]);

        // Booking 1 -> Active Partial Invoice with exact decimal cents payments
        $booking1 = Booking::create([
            'booking_code'           => 'STR-FIN-001',
            'customer_id'            => $customer->id,
            'package_id'             => $package->id,
            'package_name_snapshot'  => 'Gold Ballroom',
            'package_price_snapshot' => '30000000.00',
            'event_date'             => now()->addMonths(2)->toDateString(),
            'total_amount'           => '30000000.00',
            'status'                 => Booking::STATUS_CONFIRMED,
        ]);

        $inv1 = Invoice::create([
            'booking_id'     => $booking1->id,
            'invoice_number' => 'INV-FIN-001',
            'total_amount'   => '30000000.00',
            'due_date'       => now()->addDays(15)->toDateString(),
            'issued_at'      => now(),
            'status'         => Invoice::STATUS_PARTIAL,
        ]);

        // Verified payments: 10,000,000.33 + 5,000,000.67 = 15,000,001.00
        Payment::create([
            'invoice_id'     => $inv1->id,
            'submitted_by'   => $custUser->id,
            'payment_code'   => 'PAY-VER-01',
            'amount'         => '10000000.33',
            'payment_method' => 'bank_transfer',
            'payment_date'   => now()->subDays(2),
            'status'         => Payment::STATUS_VERIFIED,
            'verified_by'    => $superAdmin->id,
            'verified_at'    => now()->subDay(),
        ]);

        Payment::create([
            'invoice_id'     => $inv1->id,
            'submitted_by'   => $custUser->id,
            'payment_code'   => 'PAY-VER-02',
            'amount'         => '5000000.67',
            'payment_method' => 'bank_transfer',
            'payment_date'   => now(),
            'status'         => Payment::STATUS_VERIFIED,
            'verified_by'    => $superAdmin->id,
            'verified_at'    => now(),
        ]);

        // Pending & Rejected must NEVER count as revenue
        Payment::create([
            'invoice_id'     => $inv1->id,
            'submitted_by'   => $custUser->id,
            'payment_code'   => 'PAY-PEN-01',
            'amount'         => '7000000.00',
            'payment_method' => 'bank_transfer',
            'payment_date'   => now(),
            'status'         => Payment::STATUS_PENDING,
        ]);

        Payment::create([
            'invoice_id'     => $inv1->id,
            'submitted_by'   => $custUser->id,
            'payment_code'   => 'PAY-REJ-01',
            'amount'         => '4000000.00',
            'payment_method' => 'bank_transfer',
            'payment_date'   => now(),
            'status'         => Payment::STATUS_REJECTED,
        ]);

        // Cancelled invoice must stay excluded from active receivables
        $booking2 = Booking::create([
            'booking_code'           => 'STR-FIN-002',
            'customer_id'            => $customer->id,
            'package_id'             => $package->id,
            'package_name_snapshot'  => 'Gold Ballroom',
            'package_price_snapshot' => '25000000.00',
            'event_date'             => now()->addMonths(3)->toDateString(),
            'total_amount'           => '25000000.00',
            'status'                 => Booking::STATUS_CANCELLED,
        ]);

        Invoice::create([
            'booking_id'     => $booking2->id,
            'invoice_number' => 'INV-FIN-CANC',
            'total_amount'   => '25000000.00',
            'due_date'       => now()->addDays(20)->toDateString(),
            'issued_at'      => now(),
            'status'         => Invoice::STATUS_CANCELLED,
            'cancelled_at'   => now(),
        ]);

        $finRes = $this->actingAs($superAdmin)->get(route('reports.financial'));
        $finRes->assertOk();
        $summary = $finRes->viewData('summary');

        $this->assertSame('15000001.00', $summary['verified_revenue']);
        $this->assertSame('7000000.00', $summary['pending_payment_total']);
        $this->assertSame('4000000.00', $summary['rejected_payment_total']);
        $this->assertSame('30000000.00', $summary['total_billed']);
        $this->assertSame('14999999.00', $summary['remaining_balance']);
        $this->assertSame(1, $summary['cancelled_invoices_count']);
        $this->assertSame(1, $summary['partial_invoices_count']);

        // Super Admin dashboard matches financial report numbers identically
        $dashRes   = $this->actingAs($superAdmin)->get(route('super-admin.dashboard'));
        $dashStats = $dashRes->viewData('stats');
        $this->assertSame($summary['verified_revenue'], $dashStats['verified_revenue']);
        $this->assertSame($summary['remaining_balance'], $dashStats['remaining_balance']);
    }

    public function test_period_filters_validation_and_booking_snapshot_integrity(): void
    {
        $admin    = $this->createUser(Role::ADMIN, 'Admin Period');
        $custUser = $this->createUser(Role::CUSTOMER, 'Customer Booking');
        $customer = Customer::create(['user_id' => $custUser->id]);
        $package  = Package::create([
            'name'   => 'Paket Intimate',
            'slug'   => 'paket-intimate',
            'price'  => 20000000,
            'status' => Package::STATUS_ACTIVE,
        ]);

        // Booking inside current month
        $recentBooking = Booking::create([
            'booking_code'           => 'STR-PER-NEW',
            'customer_id'            => $customer->id,
            'package_id'             => $package->id,
            'package_name_snapshot'  => 'Paket Intimate',
            'package_price_snapshot' => '20000000.00',
            'event_date'             => now()->addMonths(2)->toDateString(),
            'total_amount'           => '20000000.00',
            'status'                 => Booking::STATUS_CONFIRMED,
        ]);

        // Booking from 2 months ago + cancelled
        $oldBooking = Booking::create([
            'booking_code'           => 'STR-PER-OLD',
            'customer_id'            => $customer->id,
            'package_id'             => $package->id,
            'package_name_snapshot'  => 'Paket Intimate',
            'package_price_snapshot' => '20000000.00',
            'event_date'             => now()->addMonths(4)->toDateString(),
            'total_amount'           => '20000000.00',
            'status'                 => Booking::STATUS_CANCELLED,
        ]);
        Booking::whereKey($oldBooking->id)->update([
            'created_at' => Carbon::now(config('app.timezone'))->subMonths(2),
        ]);

        // Update master package price -> historical snapshot in report MUST remain 20,000,000
        $package->update(['name' => 'Paket Intimate VIP', 'price' => 99000000]);

        // Invalid custom period (end_date < start_date) rejected
        $this->actingAs($admin)->get(route('reports.bookings', [
            'period'     => 'custom',
            'start_date' => now()->toDateString(),
            'end_date'   => now()->subDays(5)->toDateString(),
        ]))->assertSessionHasErrors('end_date');

        // Filter this_month excludes 2-month-old booking
        $monthRes = $this->actingAs($admin)->get(route('reports.bookings', ['period' => 'this_month']));
        $monthRes->assertOk()
            ->assertSee('STR-PER-NEW')
            ->assertDontSee('STR-PER-OLD')
            ->assertSee('Paket Intimate')
            ->assertDontSee('99.000.000');

        $stats = $monthRes->viewData('stats');
        $this->assertSame(1, $stats['total']);
        $this->assertSame(1, $stats['confirmed']);
        $this->assertSame('20000000.00', $stats['confirmed_snapshot_total']);

        // All periods includes both but counts cancelled separately
        $allRes   = $this->actingAs($admin)->get(route('reports.bookings', ['period' => 'all']));
        $allStats = $allRes->viewData('stats');
        $this->assertSame(2, $allStats['total']);
        $this->assertSame(1, $allStats['confirmed']);
        $this->assertSame(1, $allStats['cancelled']);
    }

    public function test_event_report_calculates_actual_checklists_and_isolates_planners_and_vendors(): void
    {
        $admin     = $this->createUser(Role::ADMIN, 'Admin Ops');
        $plannerA  = $this->createUser(Role::WEDDING_PLANNER, 'Planner A');
        $plannerB  = $this->createUser(Role::WEDDING_PLANNER, 'Planner B');
        $custUserA = $this->createUser(Role::CUSTOMER, 'Customer A');
        $custUserB = $this->createUser(Role::CUSTOMER, 'Customer B');
        $custA     = Customer::create(['user_id' => $custUserA->id]);
        $custB     = Customer::create(['user_id' => $custUserB->id]);

        $bA = Booking::create([
            'booking_code' => 'STR-EVR-A', 'customer_id' => $custA->id,
            'event_date'   => now()->addMonths(2)->toDateString(), 'total_amount' => 10000000, 'status' => Booking::STATUS_CONFIRMED,
        ]);
        $bB = Booking::create([
            'booking_code' => 'STR-EVR-B', 'customer_id' => $custB->id,
            'event_date'   => now()->addMonths(3)->toDateString(), 'total_amount' => 10000000, 'status' => Booking::STATUS_CONFIRMED,
        ]);

        // Even if events.progress was 99 manually, report calculates actual checklist completion (1/2 = 50% and 0 items = 0%)
        $eventA = Event::create([
            'booking_id' => $bA->id, 'event_name' => 'Wedding Event Alpha',
            'start_date' => now()->addMonths(2)->toDateString(), 'progress' => 99, 'status' => Event::STATUS_PREPARATION,
        ]);
        $eventB = Event::create([
            'booking_id' => $bB->id, 'event_name' => 'Wedding Event Beta',
            'start_date' => now()->addMonths(3)->toDateString(), 'progress' => 75, 'status' => Event::STATUS_PLANNING,
        ]);

        EventStaff::create(['event_id' => $eventA->id, 'staff_id' => $plannerA->id, 'assignment' => 'Lead', 'status' => 'active']);
        EventStaff::create(['event_id' => $eventB->id, 'staff_id' => $plannerB->id, 'assignment' => 'Lead', 'status' => 'active']);

        ChecklistItem::create(['event_id' => $eventA->id, 'title' => 'Item 1', 'status' => ChecklistItem::STATUS_COMPLETED]);
        ChecklistItem::create(['event_id' => $eventA->id, 'title' => 'Item 2', 'status' => ChecklistItem::STATUS_PENDING]);
        // Event B intentionally has 0 checklists -> must resolve to 0% without division by zero

        // Soft-deleted vendor with snapshot on Event A still tracked in Vendor Report
        $vendor = Vendor::create(['name' => 'Vendor Snapshot Test', 'category' => 'Dekorasi', 'status' => Vendor::STATUS_ACTIVE]);
        EventVendor::create([
            'event_id'                 => $eventA->id,
            'vendor_id'                => $vendor->id,
            'vendor_name_snapshot'     => 'Vendor Snapshot Test',
            'vendor_category_snapshot' => 'Dekorasi',
            'status'                   => 'confirmed',
        ]);
        $vendor->delete();

        Portfolio::create(['title' => 'Portofolio A', 'slug' => 'portofolio-a', 'status' => Portfolio::STATUS_PUBLISHED, 'is_active' => true]);

        // Planner A sees only Event A with actual calculated 50% progress
        $plannerReport = $this->actingAs($plannerA)->get(route('reports.events'));
        $plannerReport->assertOk()
            ->assertSee('Wedding Event Alpha')
            ->assertDontSee('Wedding Event Beta');

        $plannerRows = $plannerReport->viewData('rows');
        $this->assertCount(1, $plannerRows);
        $this->assertSame(50, $plannerRows->first()['actual_progress']);

        // Admin sees both Event A (50%) and Event B (0%)
        $adminReport = $this->actingAs($admin)->get(route('reports.events'));
        $adminReport->assertOk();
        $this->assertSame(25.0, $adminReport->viewData('stats')['avg_progress']);

        // Vendor report tracks soft-deleted historical vendor properly
        $vendorReport = $this->actingAs($admin)->get(route('reports.vendors'));
        $vendorReport->assertOk()
            ->assertSee('Vendor Snapshot Test');
        $this->assertSame(1, $vendorReport->viewData('stats')['soft_deleted_vendors']);
        $this->assertSame(1, $vendorReport->viewData('stats')['vendors_used_count']);
    }

    public function test_csv_export_neutralizes_formula_injection_respects_filters_and_enforces_rbac(): void
    {
        $admin    = $this->createUser(Role::ADMIN, 'Admin Export');
        $planner  = $this->createUser(Role::WEDDING_PLANNER, 'Planner Guard');
        $custUser = $this->createUser(Role::CUSTOMER, '=CMD("calc")');
        $customer = Customer::create(['user_id' => $custUser->id]);

        Booking::create([
            'booking_code'           => 'STR-CSV-001',
            'customer_id'            => $customer->id,
            'package_name_snapshot'  => '+SUM(A1:A2)',
            'package_price_snapshot' => '15000000.00',
            'event_date'             => now()->addMonths(2)->toDateString(),
            'event_location'         => '@evil_formula',
            'total_amount'           => '15000000.00',
            'status'                 => Booking::STATUS_CONFIRMED,
        ]);

        // Admin exports bookings CSV -> formula payloads neutralized with leading apostrophe + audit logged
        $exportRes = $this->actingAs($admin)->get(route('reports.export', ['type' => 'bookings', 'status' => 'confirmed']));
        $exportRes->assertOk();
        $csvContent = $exportRes->streamedContent();

        $this->assertStringContainsString("'=CMD", $csvContent);
        $this->assertStringContainsString("'+SUM(A1:A2)", $csvContent);
        $this->assertStringContainsString("'@evil_formula", $csvContent);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $admin->id, 'action' => 'export_report', 'module' => 'reports']);

        // Wedding Planner CANNOT access or export financial, invoice, payment, booking, package, or vendor reports
        foreach (['reports.index', 'reports.bookings', 'reports.financial', 'reports.invoices', 'reports.payments', 'reports.packages', 'reports.vendors'] as $companyRoute) {
            $this->actingAs($planner)->get(route($companyRoute))->assertForbidden();
        }
        $this->actingAs($planner)->get(route('reports.export', ['type' => 'financial']))->assertForbidden();
        $this->actingAs($planner)->get(route('reports.export', ['type' => 'payments']))->assertForbidden();
        $this->actingAs($planner)->get(route('reports.export', ['type' => 'invoices']))->assertForbidden();

        // Wedding Planner CAN export own events CSV
        $this->actingAs($planner)->get(route('reports.export', ['type' => 'events']))->assertOk();

        // Customer CANNOT access any company report or export
        foreach (['reports.index', 'reports.bookings', 'reports.financial', 'reports.events', 'reports.vendors', 'reports.activities'] as $route) {
            $this->actingAs($custUser)->get(route($route))->assertForbidden();
        }
        $this->actingAs($custUser)->get(route('reports.export', ['type' => 'events']))->assertForbidden();

        // Guest redirected to login
        auth()->logout();
        $this->get(route('reports.index'))->assertRedirect(route('login'));
        $this->get(route('reports.financial'))->assertRedirect(route('login'));
        $this->get(route('super-admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_customer_dashboard_strictly_isolates_customer_data_and_hides_internal_notes(): void
    {
        $custUserA = $this->createUser(Role::CUSTOMER, 'Customer A');
        $custUserB = $this->createUser(Role::CUSTOMER, 'Customer B');
        $custA     = Customer::create(['user_id' => $custUserA->id]);
        $custB     = Customer::create(['user_id' => $custUserB->id]);

        $bA = Booking::create([
            'booking_code' => 'STR-CUSA-001', 'customer_id' => $custA->id,
            'package_name_snapshot' => 'Paket Alpha',
            'event_date'   => now()->addMonths(2)->toDateString(), 'total_amount' => 10000000, 'status' => Booking::STATUS_CONFIRMED,
        ]);
        $bB = Booking::create([
            'booking_code' => 'STR-CUSB-999', 'customer_id' => $custB->id,
            'package_name_snapshot' => 'Paket Rahasia B',
            'event_date'   => now()->addMonths(2)->toDateString(), 'total_amount' => 50000000, 'status' => Booking::STATUS_CONFIRMED,
        ]);

        $evA = Event::create(['booking_id' => $bA->id, 'event_name' => 'Wedding Alpha', 'start_date' => now()->addMonths(2)->toDateString(), 'status' => Event::STATUS_PREPARATION]);
        ChecklistItem::create(['event_id' => $evA->id, 'title' => 'Checklist Rahasia Internal', 'status' => ChecklistItem::STATUS_PENDING, 'is_customer_visible' => false]);
        ChecklistItem::create(['event_id' => $evA->id, 'title' => 'Checklist Publik A', 'status' => ChecklistItem::STATUS_COMPLETED, 'is_customer_visible' => true]);

        $res = $this->actingAs($custUserA)->get(route('customer.dashboard'));
        $res->assertOk()
            ->assertSee('STR-CUSA-001')
            ->assertDontSee('STR-CUSB-999')
            ->assertDontSee('Paket Rahasia B')
            ->assertDontSee('Checklist Rahasia Internal');
    }
}
