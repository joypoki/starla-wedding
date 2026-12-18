<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Services\PaymentManagementService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductionHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function createUser(string $roleSlug): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        return User::create([
            'role_id'   => $role->id,
            'name'      => ucfirst($roleSlug),
            'email'     => uniqid($roleSlug . '_') . '@starla.test',
            'password'  => Hash::make('Password123!'),
            'is_active' => true,
        ]);
    }

    public function test_security_headers_are_applied_to_web_responses(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    public function test_package_and_service_uploads_reject_disguised_script_payloads_via_gd(): void
    {
        Storage::fake('public');
        $admin = $this->createUser(Role::ADMIN);

        $polyglotJpg = UploadedFile::fake()->createWithContent('shell.jpg', '<?php phpinfo(); ?>');

        $this->actingAs($admin)->post(route('packages.store'), [
            'name'   => 'Paket Uji Keamanan',
            'price'  => 10000000,
            'status' => 'active',
            'image'  => $polyglotJpg,
        ])->assertSessionHasErrors('image');

        $this->assertSame([], Storage::disk('public')->allFiles('packages'));

        $this->actingAs($admin)->post(route('services.store'), [
            'name'      => 'Layanan Uji Keamanan',
            'price'     => 2500000,
            'is_active' => '1',
            'image'     => UploadedFile::fake()->createWithContent('evil.png', '<script>alert(1)</script>'),
        ])->assertSessionHasErrors('image');

        $this->assertSame([], Storage::disk('public')->allFiles('services'));
    }

    public function test_payment_proof_rejects_disguised_image_and_prevents_double_full_submission(): void
    {
        Storage::fake('local');
        $custUser = $this->createUser(Role::CUSTOMER);
        $customer = Customer::create(['user_id' => $custUser->id]);

        $booking = Booking::create([
            'booking_code' => 'STR-HRD-001',
            'customer_id'  => $customer->id,
            'event_date'   => now()->addMonths(2)->toDateString(),
            'total_amount' => '10000000.00',
            'status'       => Booking::STATUS_CONFIRMED,
        ]);

        $invoice = Invoice::create([
            'booking_id'     => $booking->id,
            'invoice_number' => 'INV-HRD-001',
            'total_amount'   => '10000000.00',
            'due_date'       => now()->addDays(14)->toDateString(),
            'issued_at'      => now(),
            'status'         => Invoice::STATUS_UNPAID,
        ]);

        // Disguised PNG script rejected cleanly before saving
        $this->actingAs($custUser)->post(route('customer.invoices.pay.store', $invoice), [
            'amount'         => '5000000',
            'payment_method' => Payment::METHOD_BANK_TRANSFER,
            'payment_date'   => now()->toDateString(),
            'proof_image'    => UploadedFile::fake()->createWithContent('bad.png', 'not-an-image'),
        ])->assertSessionHasErrors('proof_image');

        $this->assertSame([], Storage::disk('local')->allFiles('payment-proofs'));

        // First full submission succeeds; immediate second submission for same balance is blocked
        $paymentService = app(PaymentManagementService::class);
        $paymentService->submitPayment($invoice, $custUser, [
            'amount'         => '10000000.00',
            'payment_method' => Payment::METHOD_BANK_TRANSFER,
            'payment_date'   => now()->toDateString(),
        ], UploadedFile::fake()->image('valid-proof.jpg', 400, 300), '127.0.0.1');

        $this->expectException(DomainException::class);
        $paymentService->submitPayment($invoice->fresh(), $custUser, [
            'amount'         => '1000.00',
            'payment_method' => Payment::METHOD_BANK_TRANSFER,
            'payment_date'   => now()->toDateString(),
        ], UploadedFile::fake()->image('duplicate.jpg', 400, 300), '127.0.0.1');
    }
}
