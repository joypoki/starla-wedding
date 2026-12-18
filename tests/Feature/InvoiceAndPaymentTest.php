<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingManagementService;
use App\Services\InvoiceManagementService;
use App\Services\PaymentManagementService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class InvoiceAndPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function createUser(string $roleSlug, array $overrides = []): User
    {
        return User::factory()->withRole($roleSlug)->create($overrides);
    }

    private function createConfirmedBookingWithInvoice(?User $customerUser = null, string $price = '15000000.00'): array
    {
        $customerUser ??= $this->createUser(Role::CUSTOMER);
        $adminUser      = $this->createUser(Role::ADMIN);

        $service = Service::create(['name' => 'Dekorasi Elegan', 'price' => 5000000, 'is_active' => true]);
        $package = Package::create([
            'name'           => 'Paket Silver STARLA',
            'slug'           => 'paket-silver-starla-' . uniqid(),
            'description'    => 'Paket wedding.',
            'price'          => $price,
            'guest_capacity' => 300,
            'status'         => Package::STATUS_ACTIVE,
        ]);
        $package->services()->attach($service->id, ['quantity' => 1]);

        $bookingService = app(BookingManagementService::class);
        $booking = $bookingService->createBooking($customerUser, $package->id, [
            'phone'          => '081234567890',
            'event_date'     => now()->addMonths(4)->format('Y-m-d'),
            'event_location' => 'Hotel Mulia Jakarta',
            'guest_count'    => 200,
        ]);

        $booking = $bookingService->transitionStatus($booking, $adminUser, Booking::STATUS_CONFIRMED);
        $invoice = $booking->invoice()->firstOrFail();

        return [$customerUser, $adminUser, $package, $booking, $invoice];
    }

    // ════════════════════════════════════════════
    //  1. Invoice Generation & Snapshot Integrity
    // ════════════════════════════════════════════

    public function test_confirmed_booking_generates_single_unique_invoice_from_snapshot(): void
    {
        [$customerUser, $adminUser, $package, $booking, $invoice] = $this->createConfirmedBookingWithInvoice();

        $this->assertMatchesRegularExpression('/^INV-\d{8}-[A-Z0-9]{4,6}$/', $invoice->invoice_number);
        $this->assertEquals('15000000.00', $invoice->total_amount);
        $this->assertEquals(Invoice::STATUS_UNPAID, $invoice->status);

        // Idempotent: calling generate again never creates a second invoice
        $secondCall = app(InvoiceManagementService::class)->issueForConfirmedBooking($booking, $adminUser);
        $this->assertEquals($invoice->id, $secondCall->id);
        $this->assertDatabaseCount('invoices', 1);

        // Changing package price later does not affect historical invoice
        $package->update(['price' => 99000000]);
        $this->assertEquals('15000000.00', $invoice->fresh()->total_amount);

        // Customer received notification and audit log recorded
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'issue_invoice',
            'module' => 'invoices',
        ]);
    }

    public function test_pending_and_rejected_bookings_cannot_generate_invoices(): void
    {
        $customerUser = $this->createUser(Role::CUSTOMER);
        $adminUser    = $this->createUser(Role::ADMIN);
        $package      = Package::create([
            'name'   => 'Paket Gold',
            'slug'   => 'paket-gold',
            'price'  => 50000000,
            'status' => Package::STATUS_ACTIVE,
        ]);

        $bookingService = app(BookingManagementService::class);
        $pending = $bookingService->createBooking($customerUser, $package->id, [
            'phone'          => '081234567890',
            'event_date'     => now()->addMonths(4)->format('Y-m-d'),
            'event_location' => 'Jakarta',
            'guest_count'    => 100,
        ]);

        // Pending booking cannot generate invoice via endpoint or service
        $this->actingAs($adminUser)->post(route('invoices.generate', $pending))->assertForbidden();
        $this->assertDatabaseCount('invoices', 0);

        $rejected = $bookingService->transitionStatus($pending, $adminUser, Booking::STATUS_REJECTED, 'Penuh');
        $this->actingAs($adminUser)->post(route('invoices.generate', $rejected))->assertForbidden();
        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_generated_invoice_numbers_are_unique(): void
    {
        $codes = [];
        for ($i = 0; $i < 5; $i++) {
            [, , , , $invoice] = $this->createConfirmedBookingWithInvoice();
            $codes[] = $invoice->invoice_number;
        }

        $this->assertCount(5, array_unique($codes));
    }

    // ════════════════════════════════════════════
    //  2. Customer Manual Payment & Overpayment Prevention
    // ════════════════════════════════════════════

    public function test_customer_can_submit_partial_and_full_payments_with_valid_proof(): void
    {
        Storage::fake('local');

        [$customerUser, $adminUser, , , $invoice] = $this->createConfirmedBookingWithInvoice(null, '15000000.00');

        // Submit first partial payment: Rp 5.000.000
        $proof1 = UploadedFile::fake()->image('bukti-dp.jpg', 600, 800);
        $resp1  = $this->actingAs($customerUser)->post(route('customer.invoices.pay.store', $invoice), [
            'amount'           => '5000000',
            'payment_method'   => Payment::METHOD_BANK_TRANSFER,
            'reference_number' => 'TRF-001',
            'payment_date'     => now()->subHour()->format('Y-m-d H:i:s'),
            'proof_image'      => $proof1,
            'notes'            => 'DP Tahap 1',
        ]);

        $resp1->assertRedirect(route('customer.invoices.show', $invoice));
        $payment1 = Payment::firstOrFail();

        $this->assertEquals(Payment::STATUS_PENDING, $payment1->status);
        $this->assertEquals('5000000.00', $payment1->amount);
        Storage::disk('local')->assertExists($payment1->proof_image);

        // Pending payment does NOT mark invoice as partial or reduce verified balance yet
        $invoice->refresh();
        $this->assertEquals(Invoice::STATUS_UNPAID, $invoice->status);
        $this->assertEquals('0.00', $invoice->verifiedPaidAmount());
        $this->assertEquals('15000000.00', $invoice->remainingAmount());
        // Available to submit accounts for pending (15jt - 5jt pending = 10jt)
        $this->assertEquals('10000000.00', $invoice->availableToSubmitAmount());

        // Attempting to submit Rp 11.000.000 while Rp 5.000.000 is pending must be rejected!
        $this->actingAs($customerUser)->post(route('customer.invoices.pay.store', $invoice), [
            'amount'         => '11000000',
            'payment_method' => Payment::METHOD_BANK_TRANSFER,
            'payment_date'   => now()->format('Y-m-d H:i:s'),
            'proof_image'    => UploadedFile::fake()->image('over.jpg'),
        ])->assertSessionHasErrors('amount');

        // Admin verifies payment 1 -> invoice becomes partial, remaining Rp 10.000.000
        $this->actingAs($adminUser)->patch(route('payments.verify', $payment1), [
            'decision' => 'verify',
        ])->assertRedirect(route('payments.show', $payment1));

        $invoice->refresh();
        $this->assertEquals(Invoice::STATUS_PARTIAL, $invoice->status);
        $this->assertEquals('5000000.00', $invoice->verifiedPaidAmount());
        $this->assertEquals('10000000.00', $invoice->remainingAmount());

        // Submit second payment: Rp 10.000.000
        $this->actingAs($customerUser)->post(route('customer.invoices.pay.store', $invoice), [
            'amount'         => '10000000',
            'payment_method' => Payment::METHOD_BANK_TRANSFER,
            'payment_date'   => now()->format('Y-m-d H:i:s'),
            'proof_image'    => UploadedFile::fake()->image('pelunasan.png'),
        ])->assertRedirect(route('customer.invoices.show', $invoice));

        $payment2 = Payment::where('id', '!=', $payment1->id)->firstOrFail();

        // Admin verifies payment 2 -> invoice becomes paid, remaining Rp 0
        $this->actingAs($adminUser)->patch(route('payments.verify', $payment2), [
            'decision' => 'verify',
        ])->assertRedirect(route('payments.show', $payment2));

        $invoice->refresh();
        $this->assertEquals(Invoice::STATUS_PAID, $invoice->status);
        $this->assertEquals('15000000.00', $invoice->verifiedPaidAmount());
        $this->assertEquals('0.00', $invoice->remainingAmount());
    }

    public function test_invalid_payment_amounts_and_malicious_proof_files_are_rejected(): void
    {
        Storage::fake('local');
        [$customerUser, , , , $invoice] = $this->createConfirmedBookingWithInvoice(null, '10000000.00');

        $validProof = UploadedFile::fake()->image('valid.jpg');

        // Zero amount rejected
        $this->actingAs($customerUser)->post(route('customer.invoices.pay.store', $invoice), [
            'amount'         => '0',
            'payment_method' => Payment::METHOD_BANK_TRANSFER,
            'payment_date'   => now()->format('Y-m-d H:i:s'),
            'proof_image'    => $validProof,
        ])->assertSessionHasErrors('amount');

        // Negative amount rejected
        $this->actingAs($customerUser)->post(route('customer.invoices.pay.store', $invoice), [
            'amount'         => '-50000',
            'payment_method' => Payment::METHOD_BANK_TRANSFER,
            'payment_date'   => now()->format('Y-m-d H:i:s'),
            'proof_image'    => UploadedFile::fake()->image('valid2.jpg'),
        ])->assertSessionHasErrors('amount');

        // Overpayment rejected
        $this->actingAs($customerUser)->post(route('customer.invoices.pay.store', $invoice), [
            'amount'         => '10000001',
            'payment_method' => Payment::METHOD_BANK_TRANSFER,
            'payment_date'   => now()->format('Y-m-d H:i:s'),
            'proof_image'    => UploadedFile::fake()->image('valid3.jpg'),
        ])->assertSessionHasErrors('amount');

        // PHP script disguised as proof rejected
        $this->actingAs($customerUser)->post(route('customer.invoices.pay.store', $invoice), [
            'amount'         => '5000000',
            'payment_method' => Payment::METHOD_BANK_TRANSFER,
            'payment_date'   => now()->format('Y-m-d H:i:s'),
            'proof_image'    => UploadedFile::fake()->create('shell.php', 20, 'application/x-httpd-php'),
        ])->assertSessionHasErrors('proof_image');

        // Fake PDF without %PDF- magic header rejected
        $this->actingAs($customerUser)->post(route('customer.invoices.pay.store', $invoice), [
            'amount'         => '5000000',
            'payment_method' => Payment::METHOD_BANK_TRANSFER,
            'payment_date'   => now()->format('Y-m-d H:i:s'),
            'proof_image'    => UploadedFile::fake()->createWithContent('fake.pdf', '<html>not a pdf</html>'),
        ])->assertSessionHasErrors('proof_image');

        $this->assertDatabaseCount('payments', 0);
    }

    // ════════════════════════════════════════════
    //  3. Admin Verification & Rejection Rules
    // ════════════════════════════════════════════

    public function test_admin_rejection_requires_reason_and_does_not_reduce_invoice_balance(): void
    {
        Storage::fake('local');
        [$customerUser, $adminUser, , , $invoice] = $this->createConfirmedBookingWithInvoice(null, '10000000.00');

        $payment = app(PaymentManagementService::class)->submitPayment(
            $invoice,
            $customerUser,
            [
                'amount'         => '4000000',
                'payment_method' => Payment::METHOD_BANK_TRANSFER,
                'payment_date'   => now()->format('Y-m-d H:i:s'),
            ],
            UploadedFile::fake()->image('proof.jpg')
        );

        // Missing rejection reason rejected
        $this->actingAs($adminUser)->patch(route('payments.verify', $payment), [
            'decision'         => 'reject',
            'rejection_reason' => '',
        ])->assertSessionHasErrors('rejection_reason');

        // Valid rejection succeeds
        $this->actingAs($adminUser)->patch(route('payments.verify', $payment), [
            'decision'         => 'reject',
            'rejection_reason' => 'Dana tidak ditemukan di mutasi rekening.',
        ])->assertRedirect(route('payments.show', $payment));

        $payment->refresh();
        $invoice->refresh();
        $this->assertTrue($payment->isRejected());
        $this->assertEquals('Dana tidak ditemukan di mutasi rekening.', $payment->rejection_reason);
        $this->assertEquals(Invoice::STATUS_UNPAID, $invoice->status);
        $this->assertEquals('10000000.00', $invoice->remainingAmount());

        // Rejected payment cannot be verified later (no double verification)
        $this->actingAs($adminUser)->patch(route('payments.verify', $payment), [
            'decision' => 'verify',
        ])->assertForbidden();
    }

    // ════════════════════════════════════════════
    //  4. Authorization & Protected Proof Access
    // ════════════════════════════════════════════

    public function test_authorization_isolates_customer_invoices_payments_and_proof_files(): void
    {
        Storage::fake('local');
        [$customerA, $adminUser, , , $invoiceA] = $this->createConfirmedBookingWithInvoice(null, '10000000.00');
        $customerB = $this->createUser(Role::CUSTOMER);
        $planner   = $this->createUser(Role::WEDDING_PLANNER);

        $paymentA = app(PaymentManagementService::class)->submitPayment(
            $invoiceA,
            $customerA,
            [
                'amount'         => '5000000',
                'payment_method' => Payment::METHOD_BANK_TRANSFER,
                'payment_date'   => now()->format('Y-m-d H:i:s'),
            ],
            UploadedFile::fake()->image('proof-a.jpg')
        );

        // Owning customer & admin can access proof and print view
        $this->actingAs($customerA)->get(route('payments.proof', $paymentA))->assertOk();
        $this->actingAs($adminUser)->get(route('payments.proof', $paymentA))->assertOk();
        $this->actingAs($customerA)->get(route('customer.invoices.print', $invoiceA))->assertOk();

        // Another customer cannot view invoice, submit payment, view payment, or download proof
        $this->actingAs($customerB)->get(route('customer.invoices.show', $invoiceA))->assertForbidden();
        $this->actingAs($customerB)->get(route('customer.invoices.print', $invoiceA))->assertForbidden();
        $this->actingAs($customerB)->post(route('customer.invoices.pay.store', $invoiceA), [
            'amount'         => '1000000',
            'payment_method' => Payment::METHOD_BANK_TRANSFER,
            'payment_date'   => now()->format('Y-m-d H:i:s'),
            'proof_image'    => UploadedFile::fake()->image('hack.jpg'),
        ])->assertForbidden();
        $this->actingAs($customerB)->get(route('customer.payments.show', $paymentA))->assertForbidden();
        $this->actingAs($customerB)->get(route('payments.proof', $paymentA))->assertForbidden();

        // Customer cannot verify own payment or access admin finance routes
        $this->actingAs($customerA)->get(route('invoices.index'))->assertForbidden();
        $this->actingAs($customerA)->get(route('payments.index'))->assertForbidden();
        $this->actingAs($customerA)->patch(route('payments.verify', $paymentA), ['decision' => 'verify'])->assertForbidden();

        // Wedding planner cannot access any invoice, payment, verification, or proof
        $this->actingAs($planner)->get(route('invoices.index'))->assertForbidden();
        $this->actingAs($planner)->get(route('invoices.show', $invoiceA))->assertForbidden();
        $this->actingAs($planner)->get(route('payments.index'))->assertForbidden();
        $this->actingAs($planner)->get(route('payments.show', $paymentA))->assertForbidden();
        $this->actingAs($planner)->patch(route('payments.verify', $paymentA), ['decision' => 'verify'])->assertForbidden();
        $this->actingAs($planner)->get(route('payments.proof', $paymentA))->assertForbidden();

        // Guest redirected to login
        auth()->logout();
        $this->get(route('customer.invoices.index'))->assertRedirect('/login');
        $this->get(route('payments.proof', $paymentA))->assertRedirect('/login');
    }

    // ════════════════════════════════════════════
    //  5. Atomicity, Cancellation & Concurrency Safety
    // ════════════════════════════════════════════

    public function test_failed_payment_submission_rolls_back_and_cleans_uploaded_proof(): void
    {
        Storage::fake('local');
        [$customerUser, , , , $invoice] = $this->createConfirmedBookingWithInvoice(null, '10000000.00');

        Payment::creating(function () {
            throw new RuntimeException('Simulated DB error while saving payment.');
        });

        try {
            app(PaymentManagementService::class)->submitPayment(
                $invoice,
                $customerUser,
                [
                    'amount'         => '2000000',
                    'payment_method' => Payment::METHOD_BANK_TRANSFER,
                    'payment_date'   => now()->format('Y-m-d H:i:s'),
                ],
                UploadedFile::fake()->image('fail.jpg')
            );
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertDatabaseCount('payments', 0);
            $this->assertCount(0, Storage::disk('local')->files('payment-proofs'));
        } finally {
            Payment::flushEventListeners();
        }
    }

    public function test_cancelling_booking_with_verified_payment_is_blocked_while_unpaid_booking_cancels_cleanly(): void
    {
        Storage::fake('local');
        [$customerUser, $adminUser, , $booking, $invoice] = $this->createConfirmedBookingWithInvoice(null, '10000000.00');
        $bookingService = app(BookingManagementService::class);
        $paymentService = app(PaymentManagementService::class);

        $payment = $paymentService->submitPayment(
            $invoice,
            $customerUser,
            [
                'amount'         => '3000000',
                'payment_method' => Payment::METHOD_BANK_TRANSFER,
                'payment_date'   => now()->format('Y-m-d H:i:s'),
            ],
            UploadedFile::fake()->image('dp.jpg')
        );

        // Verify payment
        $paymentService->processVerification($payment, $adminUser, 'verify');

        // Cancelling booking with verified payment must fail safely (no destructive refund/delete)
        try {
            $bookingService->transitionStatus($booking, $adminUser, Booking::STATUS_CANCELLED, 'Batal sepihak');
            $this->fail('Expected DomainException when cancelling booking with verified payment.');
        } catch (DomainException $e) {
            $this->assertEquals(Booking::STATUS_CONFIRMED, $booking->fresh()->status);
            $this->assertEquals(Invoice::STATUS_PARTIAL, $invoice->fresh()->status);
        }

        // Second booking WITHOUT verified payment (only pending payment) cancels cleanly and preserves history
        [$cust2, , , $booking2, $invoice2] = $this->createConfirmedBookingWithInvoice(null, '8000000.00');
        $pendingPay2 = $paymentService->submitPayment(
            $invoice2,
            $cust2,
            [
                'amount'         => '2000000',
                'payment_method' => Payment::METHOD_BANK_TRANSFER,
                'payment_date'   => now()->format('Y-m-d H:i:s'),
            ],
            UploadedFile::fake()->image('dp2.jpg')
        );

        $bookingService->transitionStatus($booking2, $adminUser, Booking::STATUS_CANCELLED, 'Jadwal dibatalkan');

        $this->assertEquals(Booking::STATUS_CANCELLED, $booking2->fresh()->status);
        $this->assertEquals(Invoice::STATUS_CANCELLED, $invoice2->fresh()->status);
        $this->assertEquals(Payment::STATUS_REJECTED, $pendingPay2->fresh()->status);
        $this->assertDatabaseHas('invoices', ['id' => $invoice2->id]);
        $this->assertDatabaseHas('payments', ['id' => $pendingPay2->id]);
    }
}
