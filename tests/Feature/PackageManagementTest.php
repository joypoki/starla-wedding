<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Services\PackageManagementService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PackageManagementTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function createUser(string $roleSlug, array $overrides = []): User
    {
        return User::factory()->withRole($roleSlug)->create($overrides);
    }

    // ════════════════════════════════════════════
    //  1. Package CRUD by Admin & Super Admin
    // ════════════════════════════════════════════

    public function test_admin_can_create_package_with_services_and_image(): void
    {
        Storage::fake('public');

        $admin    = $this->createUser(Role::ADMIN);
        $service1 = Service::create(['name' => 'Dekorasi Pelaminan', 'price' => 15000000, 'is_active' => true]);
        $service2 = Service::create(['name' => 'Catering 500 Pax', 'price' => 35000000, 'is_active' => true]);
        $image    = UploadedFile::fake()->image('royal.jpg', 800, 600);

        $response = $this->actingAs($admin)->post(route('packages.store'), [
            'name'           => 'Royal Heritage Package',
            'slug'           => 'royal-heritage-package',
            'description'    => 'Paket pernikahan mewah klasik.',
            'price'          => '75000000.00',
            'guest_capacity' => 500,
            'status'         => Package::STATUS_ACTIVE,
            'image'          => $image,
            'services'       => [
                ['service_id' => $service1->id, 'quantity' => 1, 'notes' => 'Tema emas & ivory'],
                ['service_id' => $service2->id, 'quantity' => 2, 'notes' => 'Menu prasmanan VIP'],
            ],
        ]);

        $response->assertRedirect(route('packages.index'));
        $this->assertDatabaseHas('packages', [
            'name'           => 'Royal Heritage Package',
            'slug'           => 'royal-heritage-package',
            'guest_capacity' => 500,
            'status'         => Package::STATUS_ACTIVE,
        ]);

        $package = Package::where('slug', 'royal-heritage-package')->firstOrFail();
        $this->assertEquals('75000000.00', $package->price);
        $this->assertNotNull($package->image);
        Storage::disk('public')->assertExists($package->image);

        $this->assertCount(2, $package->services);
        $this->assertDatabaseHas('package_services', [
            'package_id' => $package->id,
            'service_id' => $service2->id,
            'quantity'   => 2,
            'notes'      => 'Menu prasmanan VIP',
        ]);
    }

    public function test_admin_can_view_and_edit_package_and_replace_image_safely(): void
    {
        Storage::fake('public');

        $admin   = $this->createUser(Role::ADMIN);
        $oldPath = UploadedFile::fake()->image('old.jpg')->store('packages', 'public');
        $srv1    = Service::create(['name' => 'Makeup Artist', 'price' => 5000000, 'is_active' => true]);
        $srv2    = Service::create(['name' => 'Dokumentasi Foto', 'price' => 8000000, 'is_active' => true]);

        $package = Package::create([
            'name'           => 'Intimate Wedding',
            'slug'           => 'intimate-wedding',
            'description'    => 'Konsep intim.',
            'price'          => 35000000,
            'guest_capacity' => 150,
            'image'          => $oldPath,
            'status'         => Package::STATUS_DRAFT,
        ]);
        $package->services()->attach($srv1->id, ['quantity' => 1]);

        // View index & show
        $this->actingAs($admin)->get(route('packages.index'))->assertOk()->assertSee('Intimate Wedding');
        $this->actingAs($admin)->get(route('packages.show', $package))->assertOk()->assertSee('Makeup Artist');
        $this->actingAs($admin)->get(route('packages.edit', $package))->assertOk();

        // Update package & replace image + change services
        $newImage = UploadedFile::fake()->image('new.png');
        $response = $this->actingAs($admin)->put(route('packages.update', $package), [
            'name'           => 'Intimate Wedding Premium',
            'slug'           => 'intimate-wedding-premium',
            'description'    => 'Konsep intim diperbarui.',
            'price'          => '42000000',
            'guest_capacity' => 200,
            'status'         => Package::STATUS_ACTIVE,
            'image'          => $newImage,
            'services'       => [
                ['service_id' => $srv2->id, 'quantity' => 1, 'notes' => 'Full day'],
            ],
        ]);

        $response->assertRedirect(route('packages.index'));
        $package->refresh();

        $this->assertEquals('Intimate Wedding Premium', $package->name);
        $this->assertEquals('42000000.00', $package->price);
        $this->assertEquals(Package::STATUS_ACTIVE, $package->status);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($package->image);

        // Service 1 detached (master service still exists), Service 2 attached
        $this->assertCount(1, $package->services);
        $this->assertEquals($srv2->id, $package->services->first()->id);
        $this->assertDatabaseHas('services', ['id' => $srv1->id, 'deleted_at' => null]);
    }

    public function test_admin_and_super_admin_can_toggle_package_status(): void
    {
        $superAdmin = $this->createUser(Role::SUPER_ADMIN);
        $package    = Package::create([
            'name'   => 'Garden Party',
            'slug'   => 'garden-party',
            'price'  => 50000000,
            'status' => Package::STATUS_DRAFT,
        ]);

        $this->actingAs($superAdmin)
            ->patch(route('packages.toggle-status', $package))
            ->assertRedirect(route('packages.index'));
        $this->assertEquals(Package::STATUS_ACTIVE, $package->fresh()->status);

        $this->actingAs($superAdmin)
            ->patch(route('packages.toggle-status', $package))
            ->assertRedirect(route('packages.index'));
        $this->assertEquals(Package::STATUS_INACTIVE, $package->fresh()->status);
    }

    // ════════════════════════════════════════════
    //  2. Validation & Image Safety
    // ════════════════════════════════════════════

    public function test_negative_package_price_is_rejected(): void
    {
        $admin = $this->createUser(Role::ADMIN);

        $response = $this->actingAs($admin)->post(route('packages.store'), [
            'name'   => 'Negative Price Package',
            'slug'   => 'negative-price-package',
            'price'  => -1000,
            'status' => Package::STATUS_DRAFT,
        ]);

        $response->assertSessionHasErrors('price');
        $this->assertDatabaseMissing('packages', ['slug' => 'negative-price-package']);
    }

    public function test_duplicate_package_name_and_slug_are_rejected(): void
    {
        $admin = $this->createUser(Role::ADMIN);

        Package::create([
            'name'   => 'Gold Signature',
            'slug'   => 'gold-signature',
            'price'  => 80000000,
            'status' => Package::STATUS_ACTIVE,
        ]);

        // Duplicate name
        $respName = $this->actingAs($admin)->post(route('packages.store'), [
            'name'   => 'Gold Signature',
            'slug'   => 'gold-signature-other',
            'price'  => 85000000,
            'status' => Package::STATUS_ACTIVE,
        ]);
        $respName->assertSessionHasErrors('name');

        // Duplicate slug
        $respSlug = $this->actingAs($admin)->post(route('packages.store'), [
            'name'   => 'Different Name',
            'slug'   => 'gold-signature',
            'price'  => 85000000,
            'status' => Package::STATUS_ACTIVE,
        ]);
        $respSlug->assertSessionHasErrors('slug');
    }

    public function test_invalid_image_upload_is_rejected(): void
    {
        Storage::fake('public');
        $admin = $this->createUser(Role::ADMIN);
        $fakeScript = UploadedFile::fake()->create('exploit.php', 50, 'application/x-httpd-php');

        $response = $this->actingAs($admin)->post(route('packages.store'), [
            'name'   => 'Bad Image Package',
            'price'  => 25000000,
            'status' => Package::STATUS_DRAFT,
            'image'  => $fakeScript,
        ]);

        $response->assertSessionHasErrors('image');
        $this->assertDatabaseMissing('packages', ['name' => 'Bad Image Package']);
    }

    public function test_missing_image_file_on_disk_does_not_break_package_pages(): void
    {
        Storage::fake('public');
        $admin   = $this->createUser(Role::ADMIN);
        $package = Package::create([
            'name'   => 'Missing Image Package',
            'slug'   => 'missing-image-package',
            'price'  => 45000000,
            'image'  => 'packages/non-existent-file.jpg',
            'status' => Package::STATUS_ACTIVE,
        ]);

        $this->assertNull($package->image_url);
        $this->actingAs($admin)->get(route('packages.show', $package))->assertOk();
        $this->actingAs($admin)->get(route('packages.catalog'))->assertOk();
        $this->actingAs($admin)->get(route('packages.catalog.show', $package))->assertOk();
    }

    // ════════════════════════════════════════════
    //  3. Historical Integrity & Relations & Rollback
    // ════════════════════════════════════════════

    public function test_deleting_package_with_historical_booking_uses_soft_delete_safely(): void
    {
        $admin        = $this->createUser(Role::ADMIN);
        $customerUser = $this->createUser(Role::CUSTOMER);
        $customer     = Customer::create(['user_id' => $customerUser->id]);

        $package = Package::create([
            'name'   => 'Platinum Archive',
            'slug'   => 'platinum-archive',
            'price'  => 120000000,
            'status' => Package::STATUS_ACTIVE,
        ]);

        $booking = Booking::create([
            'booking_code'           => 'STR-HIST-0001',
            'customer_id'            => $customer->id,
            'package_id'             => $package->id,
            'event_date'             => now()->addMonths(4),
            'package_name_snapshot'  => $package->name,
            'package_price_snapshot' => $package->price,
            'total_amount'           => $package->price,
            'status'                 => Booking::STATUS_CONFIRMED,
        ]);

        $this->actingAs($admin)
            ->delete(route('packages.destroy', $package))
            ->assertRedirect(route('packages.index'));

        $this->assertSoftDeleted('packages', ['id' => $package->id]);

        $booking->refresh();
        $this->assertEquals($package->id, $booking->package_id);
        $this->assertEquals('Platinum Archive', $booking->package_name_snapshot);
        $this->assertEquals('120000000.00', $booking->package_price_snapshot);

        // Deleted package no longer appears in customer catalog
        $this->actingAs($customerUser)
            ->get(route('packages.catalog'))
            ->assertOk()
            ->assertDontSee('Platinum Archive');
    }

    public function test_many_to_many_package_service_relation_and_no_duplicates(): void
    {
        $admin    = $this->createUser(Role::ADMIN);
        $service1 = Service::create(['name' => 'MC & Entertainment', 'price' => 6000000, 'is_active' => true]);
        $service2 = Service::create(['name' => 'Venue Ballroom', 'price' => 40000000, 'is_active' => true]);

        // Duplicate service_id in request must fail validation
        $dupResponse = $this->actingAs($admin)->post(route('packages.store'), [
            'name'     => 'Dup Relation Package',
            'price'    => 50000000,
            'status'   => Package::STATUS_DRAFT,
            'services' => [
                ['service_id' => $service1->id, 'quantity' => 1],
                ['service_id' => $service1->id, 'quantity' => 2],
            ],
        ]);
        $dupResponse->assertSessionHasErrors('services.0.service_id');

        // A single service can belong to multiple packages
        $pkgA = Package::create(['name' => 'Pkg A', 'slug' => 'pkg-a', 'price' => 20000000, 'status' => Package::STATUS_ACTIVE]);
        $pkgB = Package::create(['name' => 'Pkg B', 'slug' => 'pkg-b', 'price' => 30000000, 'status' => Package::STATUS_ACTIVE]);

        $pkgA->services()->attach([$service1->id => ['quantity' => 1], $service2->id => ['quantity' => 1]]);
        $pkgB->services()->attach([$service1->id => ['quantity' => 2]]);

        $this->assertCount(2, $pkgA->services);
        $this->assertCount(2, $service1->packages);
    }

    public function test_transaction_failure_does_not_leave_partial_package_or_orphan_image(): void
    {
        Storage::fake('public');

        $image   = UploadedFile::fake()->image('rollback.jpg');
        $service = app(PackageManagementService::class);

        try {
            // Pass invalid non-existent service_id to trigger FK error inside DB::transaction
            $service->create([
                'name'     => 'Rollback Package',
                'slug'     => 'rollback-package',
                'price'    => 10000000,
                'status'   => Package::STATUS_DRAFT,
                'services' => [
                    ['service_id' => 999999, 'quantity' => 1, 'notes' => 'Invalid FK'],
                ],
            ], $image);

            $this->fail('Expected database exception on invalid foreign key was not thrown.');
        } catch (\Throwable $e) {
            $this->assertDatabaseMissing('packages', ['slug' => 'rollback-package']);
            $this->assertCount(0, Storage::disk('public')->files('packages'));
        }
    }

    // ════════════════════════════════════════════
    //  4. Authorization & Customer Catalog
    // ════════════════════════════════════════════

    public function test_customer_cannot_access_package_admin_routes_or_mutate_packages(): void
    {
        $customer = $this->createUser(Role::CUSTOMER);
        $package  = Package::create([
            'name'   => 'Active Pkg',
            'slug'   => 'active-pkg',
            'price'  => 50000000,
            'status' => Package::STATUS_ACTIVE,
        ]);

        $this->actingAs($customer)->get(route('packages.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('packages.create'))->assertForbidden();
        $this->actingAs($customer)->post(route('packages.store'), ['name' => 'Hack', 'price' => 1000, 'status' => 'active'])->assertForbidden();
        $this->actingAs($customer)->get(route('packages.show', $package))->assertForbidden();
        $this->actingAs($customer)->get(route('packages.edit', $package))->assertForbidden();
        $this->actingAs($customer)->put(route('packages.update', $package), ['name' => 'Hack', 'price' => 1000, 'status' => 'active'])->assertForbidden();
        $this->actingAs($customer)->patch(route('packages.toggle-status', $package))->assertForbidden();
        $this->actingAs($customer)->delete(route('packages.destroy', $package))->assertForbidden();
    }

    public function test_customer_catalog_shows_only_active_packages_and_active_services(): void
    {
        $customer      = $this->createUser(Role::CUSTOMER);
        $activeSrv     = Service::create(['name' => 'Dekorasi Aktif', 'price' => 10000000, 'is_active' => true]);
        $inactiveSrv   = Service::create(['name' => 'Layanan Nonaktif', 'price' => 5000000, 'is_active' => false]);

        $activePkg = Package::create([
            'name'   => 'Paket Aktif Elegan',
            'slug'   => 'paket-aktif-elegan',
            'price'  => 65000000,
            'status' => Package::STATUS_ACTIVE,
        ]);
        $activePkg->services()->attach([
            $activeSrv->id   => ['quantity' => 1],
            $inactiveSrv->id => ['quantity' => 1],
        ]);

        $draftPkg = Package::create([
            'name'   => 'Paket Draft Rahasia',
            'slug'   => 'paket-draft-rahasia',
            'price'  => 55000000,
            'status' => Package::STATUS_DRAFT,
        ]);

        $inactivePkg = Package::create([
            'name'   => 'Paket Nonaktif Lama',
            'slug'   => 'paket-nonaktif-lama',
            'price'  => 45000000,
            'status' => Package::STATUS_INACTIVE,
        ]);

        // Catalog index only displays active packages
        $catalogResp = $this->actingAs($customer)->get(route('packages.catalog'));
        $catalogResp->assertOk()
            ->assertSee('Paket Aktif Elegan')
            ->assertDontSee('Paket Draft Rahasia')
            ->assertDontSee('Paket Nonaktif Lama');

        // Catalog detail displays active package and only active services
        $detailResp = $this->actingAs($customer)->get(route('packages.catalog.show', $activePkg));
        $detailResp->assertOk()
            ->assertSee('Dekorasi Aktif')
            ->assertDontSee('Layanan Nonaktif');

        // Direct URL manipulation to draft or inactive package in catalog is forbidden
        $this->actingAs($customer)->get(route('packages.catalog.show', $draftPkg))->assertForbidden();
        $this->actingAs($customer)->get(route('packages.catalog.show', $inactivePkg))->assertForbidden();
    }

    public function test_guest_cannot_access_package_catalog(): void
    {
        $activePkg = Package::create([
            'name'   => 'Public Check',
            'slug'   => 'public-check',
            'price'  => 50000000,
            'status' => Package::STATUS_ACTIVE,
        ]);

        $this->get(route('packages.catalog'))->assertRedirect('/login');
        $this->get(route('packages.catalog.show', $activePkg))->assertRedirect('/login');
    }

    public function test_wedding_planner_can_view_packages_readonly_but_cannot_modify_master_data(): void
    {
        $planner = $this->createUser(Role::WEDDING_PLANNER);
        $package = Package::create([
            'name'   => 'Planner View Package',
            'slug'   => 'planner-view-package',
            'price'  => 70000000,
            'status' => Package::STATUS_ACTIVE,
        ]);

        // Read-only access allowed
        $this->actingAs($planner)->get(route('packages.index'))->assertOk()->assertSee('Planner View Package');
        $this->actingAs($planner)->get(route('packages.show', $package))->assertOk();
        $this->actingAs($planner)->get(route('packages.catalog'))->assertOk();

        // Mutations forbidden
        $this->actingAs($planner)->get(route('packages.create'))->assertForbidden();
        $this->actingAs($planner)->post(route('packages.store'), ['name' => 'Hack', 'price' => 1000, 'status' => 'active'])->assertForbidden();
        $this->actingAs($planner)->get(route('packages.edit', $package))->assertForbidden();
        $this->actingAs($planner)->put(route('packages.update', $package), ['name' => 'Hack', 'price' => 1000, 'status' => 'active'])->assertForbidden();
        $this->actingAs($planner)->patch(route('packages.toggle-status', $package))->assertForbidden();
        $this->actingAs($planner)->delete(route('packages.destroy', $package))->assertForbidden();
    }
}
