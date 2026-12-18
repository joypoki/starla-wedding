<?php

namespace Tests\Feature;

use App\Models\Booking;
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
use App\Services\PortfolioManagementService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VendorAndPortfolioTest extends TestCase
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

    private function createConfirmedEventWithPlanner(User $planner): array
    {
        $customerUser = $this->createUser(Role::CUSTOMER, 'Customer Event');
        $customer     = Customer::create([
            'user_id' => $customerUser->id,
            'phone'   => '081234567890',
        ]);

        $package = Package::create([
            'name'   => 'Paket Royal',
            'slug'   => 'paket-royal-' . uniqid(),
            'price'  => 50000000,
            'status' => Package::STATUS_ACTIVE,
        ]);

        $booking = Booking::create([
            'booking_code'          => 'STR-VND-' . random_int(1000, 9999),
            'customer_id'           => $customer->id,
            'package_id'            => $package->id,
            'package_name_snapshot' => $package->name,
            'package_price_snapshot' => $package->price,
            'event_date'            => now()->addMonths(3)->toDateString(),
            'total_amount'          => 50000000,
            'status'                => Booking::STATUS_CONFIRMED,
        ]);

        $invoice = Invoice::create([
            'booking_id'     => $booking->id,
            'invoice_number' => 'INV-VND-' . random_int(1000, 9999),
            'total_amount'   => 50000000,
            'due_date'       => now()->addDays(14)->toDateString(),
            'issued_at'      => now(),
            'status'         => Invoice::STATUS_PARTIAL,
        ]);

        Payment::create([
            'invoice_id'     => $invoice->id,
            'submitted_by'   => $customerUser->id,
            'payment_code'   => 'PAY-VND-' . random_int(1000, 9999),
            'amount'         => 10000000,
            'payment_method' => 'bank_transfer',
            'payment_date'   => now()->toDateString(),
            'status'         => Payment::STATUS_VERIFIED,
        ]);

        $event = Event::create([
            'booking_id' => $booking->id,
            'event_name' => 'Wedding ' . $customerUser->name,
            'start_date' => now()->addMonths(3)->toDateString(),
            'status'     => Event::STATUS_PREPARATION,
        ]);

        EventStaff::create([
            'event_id'   => $event->id,
            'staff_id'   => $planner->id,
            'assignment' => 'Lead Wedding Planner',
            'status'     => 'active',
        ]);

        return compact('customerUser', 'customer', 'booking', 'invoice', 'event');
    }

    public function test_admin_can_crud_vendor_with_secure_image_and_normalized_categories(): void
    {
        Storage::fake('public');

        $admin = $this->createUser(Role::ADMIN, 'Admin Vendor');

        $response = $this->actingAs($admin)->post(route('vendors.store'), [
            'name'              => 'Aura Dekorasi Nusantara',
            'category'          => '  dekorasi   ',
            'contact_person'    => 'Budi Santoso',
            'phone'             => '+62 812-1111-2222',
            'email'             => 'private@auradekor.id',
            'website'           => 'https://auradekor.id',
            'city'              => 'Jakarta Selatan',
            'address'           => 'Jl. Rahasia Internal No. 88',
            'description'       => 'Vendor dekorasi pernikahan luxury.',
            'services_offered'  => 'Pelaminan, Lighting, Floral Arch',
            'status'            => Vendor::STATUS_ACTIVE,
            'is_contact_public' => '0',
            'image'             => UploadedFile::fake()->image('aura.jpg', 400, 300),
        ]);

        $vendor = Vendor::where('name', 'Aura Dekorasi Nusantara')->firstOrFail();
        $response->assertRedirect(route('vendors.show', $vendor));
        $this->assertSame('Dekorasi', $vendor->category);
        $this->assertNotNull($vendor->image);
        Storage::disk('public')->assertExists($vendor->image);

        // Second vendor with different casing/whitespace normalizes identically without duplicate categories
        $this->actingAs($admin)->post(route('vendors.store'), [
            'name'     => 'Klasik Dekor',
            'category' => 'DEKORASI',
            'status'   => Vendor::STATUS_ACTIVE,
        ])->assertRedirect();

        $dekorasiMatches = collect(Vendor::availableCategories())
            ->filter(fn (string $cat) => mb_strtolower($cat) === 'dekorasi');
        $this->assertCount(1, $dekorasiMatches);

        // View detail & index
        $this->actingAs($admin)->get(route('vendors.index'))->assertOk()->assertSee('Aura Dekorasi Nusantara');
        $this->actingAs($admin)->get(route('vendors.show', $vendor))->assertOk()->assertSee('private@auradekor.id');

        // Edit & replace image safely
        $oldImage = $vendor->image;
        $this->actingAs($admin)->put(route('vendors.update', $vendor), [
            'name'              => 'Aura Dekorasi Signature',
            'category'          => 'Dekorasi',
            'city'              => 'Bandung',
            'status'            => Vendor::STATUS_ACTIVE,
            'is_contact_public' => '0',
            'image'             => UploadedFile::fake()->image('aura-new.png', 400, 300),
        ])->assertRedirect(route('vendors.show', $vendor));

        $vendor->refresh();
        $this->assertSame('Aura Dekorasi Signature', $vendor->name);
        $this->assertNotSame($oldImage, $vendor->image);
        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists($vendor->image);

        // Toggle status active <-> inactive
        $this->actingAs($admin)->patch(route('vendors.toggle-status', $vendor))->assertRedirect();
        $this->assertSame(Vendor::STATUS_INACTIVE, $vendor->fresh()->status);

        $this->actingAs($admin)->patch(route('vendors.toggle-status', $vendor))->assertRedirect();
        $this->assertSame(Vendor::STATUS_ACTIVE, $vendor->fresh()->status);
    }

    public function test_vendor_deactivation_and_soft_delete_preserve_event_history_and_block_new_assignment(): void
    {
        $admin   = $this->createUser(Role::ADMIN, 'Admin Event');
        $planner = $this->createUser(Role::WEDDING_PLANNER, 'Planner Event');
        $bundle  = $this->createConfirmedEventWithPlanner($planner);
        $event   = $bundle['event'];

        $vendor = Vendor::create([
            'name'     => 'Sinar Catering',
            'category' => 'Catering',
            'status'   => Vendor::STATUS_ACTIVE,
        ]);

        $inactiveVendor = Vendor::create([
            'name'     => 'Vendor Dormant',
            'category' => 'Entertainment',
            'status'   => Vendor::STATUS_INACTIVE,
        ]);

        // Assigning inactive vendor to event must be rejected
        $this->actingAs($admin)->post(route('events.vendors.assign', $event), [
            'vendor_id'           => $inactiveVendor->id,
            'service_description' => 'Live acoustic',
            'status'              => 'assigned',
        ])->assertSessionHasErrors('vendor_id');

        // Assign active vendor to event
        $this->actingAs($admin)->post(route('events.vendors.assign', $event), [
            'vendor_id'           => $vendor->id,
            'service_description' => 'Buffet 500 Pax',
            'status'              => 'confirmed',
        ])->assertRedirect();

        $eventVendor = EventVendor::where('event_id', $event->id)->where('vendor_id', $vendor->id)->firstOrFail();
        $this->assertSame('Sinar Catering', $eventVendor->vendor_name_snapshot);

        // Deactivate and update master name -> historical snapshot stays intact
        $this->actingAs($admin)->patch(route('vendors.toggle-status', $vendor))->assertRedirect();
        $vendor->update(['name' => 'Sinar Catering Rebranded']);

        $eventVendor->refresh();
        $this->assertSame('Sinar Catering', $eventVendor->displayVendorName());
        $this->assertSame('Catering', $eventVendor->displayVendorCategory());

        // Soft delete vendor -> historical event, booking, invoice, and payment remain intact
        $this->actingAs($admin)->delete(route('vendors.destroy', $vendor))->assertRedirect(route('vendors.index'));
        $this->assertSoftDeleted('vendors', ['id' => $vendor->id]);
        $this->assertDatabaseHas('event_vendors', ['id' => $eventVendor->id, 'event_id' => $event->id]);
        $this->assertNotNull($eventVendor->fresh()->vendor);
        $this->assertSame(Booking::STATUS_CONFIRMED, $bundle['booking']->fresh()->status);
        $this->assertSame('50000000.00', $bundle['invoice']->fresh()->total_amount);
        $this->assertSame(1, Payment::where('invoice_id', $bundle['invoice']->id)->count());
    }

    public function test_portfolio_crud_visibility_multiple_per_vendor_and_delete_preserves_vendor(): void
    {
        Storage::fake('public');
        $admin = $this->createUser(Role::ADMIN, 'Admin Portfolio');

        $vendor = Vendor::create([
            'name'     => 'Lumina Studio',
            'category' => 'Fotografi',
            'city'     => 'Surabaya',
            'status'   => Vendor::STATUS_ACTIVE,
        ]);

        // Create two portfolios linked to the same vendor (1 draft, 1 published)
        $this->actingAs($admin)->post(route('portfolios.store'), [
            'vendor_id'   => $vendor->id,
            'title'       => 'Intimate Garden Wedding',
            'category'    => 'Fotografi',
            'description' => 'Konsep outdoor romantis di taman.',
            'location'    => 'Surabaya Barat',
            'event_date'  => now()->subMonth()->toDateString(),
            'status'      => Portfolio::STATUS_DRAFT,
            'is_active'   => '1',
            'sort_order'  => 2,
            'image'       => UploadedFile::fake()->image('garden.jpg', 600, 400),
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('portfolios.store'), [
            'vendor_id'   => $vendor->id,
            'title'       => 'Grand Ballroom Elegance',
            'category'    => 'Fotografi',
            'description' => 'Pencahayaan dramatis di ballroom mewah.',
            'location'    => 'Surabaya Pusat',
            'event_date'  => now()->subWeeks(2)->toDateString(),
            'status'      => Portfolio::STATUS_PUBLISHED,
            'is_featured' => '1',
            'is_active'   => '1',
            'sort_order'  => 1,
            'image'       => UploadedFile::fake()->image('ballroom.jpg', 600, 400),
        ])->assertRedirect();

        $this->assertCount(2, $vendor->fresh()->portfolios);

        $draftPortfolio     = Portfolio::where('title', 'Intimate Garden Wedding')->firstOrFail();
        $publishedPortfolio = Portfolio::where('title', 'Grand Ballroom Elegance')->firstOrFail();

        // Publish & unpublish toggle
        $this->actingAs($admin)->patch(route('portfolios.toggle-status', $draftPortfolio))->assertRedirect();
        $this->assertTrue($draftPortfolio->fresh()->isPublished());

        // Deactivate for history -> disappears from public gallery without deleting row
        $this->actingAs($admin)->patch(route('portfolios.toggle-active', $draftPortfolio))->assertRedirect();
        $this->assertFalse($draftPortfolio->fresh()->is_active);
        $this->actingAs($admin)->get(route('portfolios.gallery.show', $draftPortfolio))->assertNotFound();

        // Delete portfolio -> deletes portfolio and image without deleting vendor
        $imgPath = $draftPortfolio->image;
        Storage::disk('public')->assertExists($imgPath);
        $this->actingAs($admin)->delete(route('portfolios.destroy', $draftPortfolio))->assertRedirect(route('portfolios.index'));

        $this->assertDatabaseMissing('portfolios', ['id' => $draftPortfolio->id]);
        Storage::disk('public')->assertMissing($imgPath);
        $this->assertNotNull(Vendor::find($vendor->id));
        $this->assertCount(1, $vendor->fresh()->portfolios);
        $this->assertTrue($publishedPortfolio->isPubliclyVisible());
    }

    public function test_failed_portfolio_image_transaction_rolls_back_orphans_and_rejects_malicious_payload(): void
    {
        Storage::fake('public');
        $admin = $this->createUser(Role::ADMIN, 'Admin Media');

        // Fake script masquerading as .jpg image must be rejected
        $fakeScript = UploadedFile::fake()->createWithContent('shell.jpg', "<?php system(\$_GET['cmd']); ?>");

        $this->actingAs($admin)->post(route('portfolios.store'), [
            'title'  => 'Fake Upload Test',
            'status' => Portfolio::STATUS_DRAFT,
            'image'  => $fakeScript,
        ])->assertSessionHasErrors('image');

        $this->assertSame([], Storage::disk('public')->allFiles('portfolios'));

        // Successful upload then simulated DB failure during update preserves old image and removes orphan new image
        $service   = app(PortfolioManagementService::class);
        $portfolio = $service->create([
            'title'  => 'Safe Portfolio',
            'status' => Portfolio::STATUS_PUBLISHED,
        ], UploadedFile::fake()->image('original.jpg', 300, 200), $admin, '127.0.0.1');

        $originalImage = $portfolio->image;
        Storage::disk('public')->assertExists($originalImage);

        // Trigger explicit DB constraint failure via invalid vendor_id inside service transaction
        try {
            DB::statement('PRAGMA foreign_keys = ON');
            $service->update(
                $portfolio->fresh(),
                [
                    'title'     => 'Will Fail FK',
                    'vendor_id' => 999999,
                    'status'    => Portfolio::STATUS_PUBLISHED,
                ],
                UploadedFile::fake()->image('orphan-candidate.jpg', 300, 200),
                false,
                $admin,
                '127.0.0.1'
            );
            $this->fail('Expected QueryException on non-existent vendor_id foreign key.');
        } catch (QueryException) {
            $portfolio->refresh();
            $this->assertSame($originalImage, $portfolio->image);
            Storage::disk('public')->assertExists($originalImage);
            $this->assertCount(1, Storage::disk('public')->allFiles('portfolios'));
        }
    }

    public function test_public_catalog_and_portfolio_gallery_filter_properly_and_never_leak_private_data(): void
    {
        $customer = $this->createUser(Role::CUSTOMER, 'Calon Pengantin');

        $activeVendor = Vendor::create([
            'name'              => 'Mawar Florist Publik',
            'category'          => 'Dekorasi',
            'contact_person'    => 'PIC Rahasia 1',
            'phone'             => '081999888777',
            'email'             => 'secret-internal@mawar.test',
            'address'           => 'Gudang Privat Jalan Rahasia',
            'city'              => 'Yogyakarta',
            'website'           => 'https://mawarflorist.example.com',
            'description'       => 'Dekorasi floral artistik.',
            'services_offered'  => 'Hand Bouquet, Standing Flower',
            'status'            => Vendor::STATUS_ACTIVE,
            'is_contact_public' => false,
        ]);

        $inactiveVendor = Vendor::create([
            'name'     => 'Vendor Nonaktif Rahasia',
            'category' => 'Catering',
            'status'   => Vendor::STATUS_INACTIVE,
        ]);

        $publishedPortfolio = Portfolio::create([
            'vendor_id'   => $activeVendor->id,
            'title'       => 'Jogja Royal Floral',
            'slug'        => 'jogja-royal-floral',
            'category'    => 'Dekorasi',
            'description' => 'Hasil karya florist terbaik.',
            'status'      => Portfolio::STATUS_PUBLISHED,
            'is_active'   => true,
        ]);

        $draftPortfolio = Portfolio::create([
            'vendor_id' => $activeVendor->id,
            'title'     => 'Draft Rahasia Konsep',
            'slug'      => 'draft-rahasia-konsep',
            'category'  => 'Dekorasi',
            'status'    => Portfolio::STATUS_DRAFT,
            'is_active' => true,
        ]);

        $inactivePortfolio = Portfolio::create([
            'vendor_id' => $activeVendor->id,
            'title'     => 'Arsip Lama Nonaktif',
            'slug'      => 'arsip-lama-nonaktif',
            'category'  => 'Dekorasi',
            'status'    => Portfolio::STATUS_PUBLISHED,
            'is_active' => false,
        ]);

        // Guest & Customer see active catalog vendor WITHOUT private internal contact fields
        foreach ([null, $customer] as $viewer) {
            $request = $viewer ? $this->actingAs($viewer) : $this;

            $catalogRes = $request->get(route('vendors.catalog', ['category' => 'Dekorasi', 'search' => 'Mawar']));
            $catalogRes->assertOk()
                ->assertSee('Mawar Florist Publik')
                ->assertDontSee('Vendor Nonaktif Rahasia')
                ->assertDontSee('secret-internal@mawar.test')
                ->assertDontSee('081999888777');

            $detailRes = $request->get(route('vendors.catalog.show', $activeVendor));
            $detailRes->assertOk()
                ->assertSee('Mawar Florist Publik')
                ->assertSee('Jogja Royal Floral')
                ->assertDontSee('PIC Rahasia 1')
                ->assertDontSee('secret-internal@mawar.test')
                ->assertDontSee('081999888777')
                ->assertDontSee('Gudang Privat Jalan Rahasia');

            // Inactive vendor catalog page returns 404
            $request->get(route('vendors.catalog.show', $inactiveVendor))->assertNotFound();

            // Gallery shows only published & active portfolios
            $galleryRes = $request->get(route('portfolios.gallery', ['category' => 'Dekorasi']));
            $galleryRes->assertOk()
                ->assertSee('Jogja Royal Floral')
                ->assertDontSee('Draft Rahasia Konsep')
                ->assertDontSee('Arsip Lama Nonaktif');

            $request->get(route('portfolios.gallery.show', $publishedPortfolio))->assertOk();
            $request->get(route('portfolios.gallery.show', $draftPortfolio))->assertNotFound();
            $request->get(route('portfolios.gallery.show', $inactivePortfolio))->assertNotFound();
        }
    }

    public function test_role_authorization_isolates_customer_guest_and_wedding_planner(): void
    {
        $admin    = $this->createUser(Role::ADMIN, 'Admin Guard');
        $plannerA = $this->createUser(Role::WEDDING_PLANNER, 'Planner A');
        $plannerB = $this->createUser(Role::WEDDING_PLANNER, 'Planner B');
        $customer = $this->createUser(Role::CUSTOMER, 'Customer Guard');

        $eventBundleA = $this->createConfirmedEventWithPlanner($plannerA);
        $eventBundleB = $this->createConfirmedEventWithPlanner($plannerB);

        $vendorA = Vendor::create(['name' => 'Vendor Milik Planner A', 'category' => 'Fotografi', 'status' => Vendor::STATUS_ACTIVE]);
        $vendorB = Vendor::create(['name' => 'Vendor Milik Planner B', 'category' => 'Catering', 'status' => Vendor::STATUS_ACTIVE]);

        EventVendor::create(['event_id' => $eventBundleA['event']->id, 'vendor_id' => $vendorA->id, 'status' => 'assigned']);
        EventVendor::create(['event_id' => $eventBundleB['event']->id, 'vendor_id' => $vendorB->id, 'status' => 'assigned']);

        $portfolio = Portfolio::create([
            'vendor_id' => $vendorA->id,
            'title'     => 'Portfolio Admin Only',
            'slug'      => 'portfolio-admin-only',
            'status'    => Portfolio::STATUS_DRAFT,
        ]);

        // Guest redirected to login from admin routes
        $this->get(route('vendors.index'))->assertRedirect(route('login'));
        $this->get(route('portfolios.index'))->assertRedirect(route('login'));

        // Customer blocked from all vendor/portfolio management routes
        $this->actingAs($customer)->get(route('vendors.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('vendors.show', $vendorA))->assertForbidden();
        $this->actingAs($customer)->post(route('vendors.store'), ['name' => 'Hack', 'status' => 'active'])->assertForbidden();
        $this->actingAs($customer)->get(route('portfolios.index'))->assertForbidden();
        $this->actingAs($customer)->patch(route('portfolios.toggle-status', $portfolio))->assertForbidden();

        // Wedding Planner A sees only Vendor A, blocked from Vendor B and all write/portfolio routes
        $this->actingAs($plannerA)->get(route('vendors.index'))
            ->assertOk()
            ->assertSee('Vendor Milik Planner A')
            ->assertDontSee('Vendor Milik Planner B');

        $this->actingAs($plannerA)->get(route('vendors.show', $vendorA))->assertOk();
        $this->actingAs($plannerA)->get(route('vendors.show', $vendorB))->assertForbidden();

        $this->actingAs($plannerA)->get(route('vendors.create'))->assertForbidden();
        $this->actingAs($plannerA)->post(route('vendors.store'), ['name' => 'Unauthorized', 'status' => 'active'])->assertForbidden();
        $this->actingAs($plannerA)->put(route('vendors.update', $vendorA), ['name' => 'Mutate', 'status' => 'active'])->assertForbidden();
        $this->actingAs($plannerA)->delete(route('vendors.destroy', $vendorA))->assertForbidden();
        $this->actingAs($plannerA)->get(route('portfolios.index'))->assertForbidden();
        $this->actingAs($plannerA)->post(route('portfolios.store'), ['title' => 'Hack', 'status' => 'published'])->assertForbidden();

        // Admin cannot escalate user role to Super Admin
        $superAdminRole = Role::where('slug', Role::SUPER_ADMIN)->firstOrFail();
        $this->actingAs($admin)->post(route('users.store'), [
            'name'                  => 'Escalation Attempt',
            'email'                 => 'escalate@starla.test',
            'role_id'               => $superAdminRole->id,
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'escalate@starla.test']);
    }
}
