<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Portfolio;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LandingPageTest extends TestCase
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

    public function test_guest_can_access_landing_page_with_empty_database_without_errors(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('STARLA Wedding Organizer')
            ->assertSee(route('portfolios.gallery'))
            ->assertSee(route('vendors.catalog'))
            ->assertSee(route('login'))
            ->assertDontSee('Redirecting to');
    }

    public function test_authenticated_users_still_redirect_to_their_role_dashboards(): void
    {
        $cases = [
            Role::SUPER_ADMIN     => 'super-admin.dashboard',
            Role::ADMIN           => 'admin.dashboard',
            Role::WEDDING_PLANNER => 'wedding-planner.dashboard',
            Role::CUSTOMER        => 'customer.dashboard',
        ];

        foreach ($cases as $roleSlug => $expectedRoute) {
            $user = $this->createUser($roleSlug);
            $this->actingAs($user)->get('/')->assertRedirect(route($expectedRoute));
            auth()->logout();
        }
    }

    public function test_landing_page_dynamically_filters_packages_services_portfolios_and_vendors_without_privacy_leaks(): void
    {
        Storage::fake('public');

        // 1. Services: active vs inactive
        $activeServiceImage = UploadedFile::fake()->image('dekor-service.jpg', 400, 300)->store('services', 'public');
        $activeService = Service::create([
            'name'        => 'Dekorasi Pelaminan Eksklusif',
            'description' => 'Dekorasi bunga segar penuh elegan.',
            'price'       => 12500000,
            'image'       => $activeServiceImage,
            'is_active'   => true,
        ]);

        $inactiveService = Service::create([
            'name'        => 'Layanan Nonaktif Rahasia',
            'description' => 'Tidak boleh tampil di landing page.',
            'price'       => 9999999,
            'is_active'   => false,
        ]);

        // 2. Packages: active vs draft vs inactive, with activeServices pivot filtering
        $activePkgImage = UploadedFile::fake()->image('royal-pkg.jpg', 600, 400)->store('packages', 'public');
        $activePackage = Package::create([
            'name'           => 'Paket Royal Champagne',
            'slug'           => 'paket-royal-champagne',
            'description'    => 'Paket lengkap untuk resepsi ballroom mewah.',
            'price'          => 85000000,
            'guest_capacity' => 500,
            'image'          => $activePkgImage,
            'status'         => Package::STATUS_ACTIVE,
        ]);
        $activePackage->services()->attach([
            $activeService->id   => ['quantity' => 1],
            $inactiveService->id => ['quantity' => 1],
        ]);

        Package::create([
            'name'   => 'Paket Draft Internal',
            'slug'   => 'paket-draft-internal',
            'price'  => 10000000,
            'status' => Package::STATUS_DRAFT,
        ]);

        Package::create([
            'name'   => 'Paket Nonaktif Lama',
            'slug'   => 'paket-nonaktif-lama',
            'price'  => 15000000,
            'status' => Package::STATUS_INACTIVE,
        ]);

        // 3. Vendors: active (private contact hidden) vs inactive
        $activeVendorImage = UploadedFile::fake()->image('vendor-pub.jpg', 400, 300)->store('vendors', 'public');
        $activeVendor = Vendor::create([
            'name'              => 'Cahaya Catering Publik',
            'category'          => 'Catering',
            'city'              => 'Jakarta Selatan',
            'contact_person'    => 'PIC Privat Vendor',
            'phone'             => '081999111222',
            'email'             => 'rahasia-vendor@catering.test',
            'address'           => 'Alamat Gudang Privat No. 9',
            'description'       => 'Sajian kuliner premium pernikahan.',
            'image'             => $activeVendorImage,
            'status'            => Vendor::STATUS_ACTIVE,
            'is_contact_public' => false,
        ]);

        Vendor::create([
            'name'     => 'Vendor Nonaktif Tersembunyi',
            'category' => 'Venue',
            'status'   => Vendor::STATUS_INACTIVE,
        ]);

        // 4. Portfolios: featured+published+active vs draft vs deactivated (is_active=false)
        $heroImage = UploadedFile::fake()->image('hero-wedding.jpg', 800, 600)->store('portfolios', 'public');
        Portfolio::create([
            'vendor_id'   => $activeVendor->id,
            'title'       => 'Pernikahan Agung Grand Hyatt',
            'slug'        => 'pernikahan-agung-grand-hyatt',
            'category'    => 'Dekorasi',
            'location'    => 'Jakarta Pusat',
            'description' => 'Konsep mewah dengan nuansa champagne dan emas.',
            'image'       => $heroImage,
            'is_featured' => true,
            'status'      => Portfolio::STATUS_PUBLISHED,
            'is_active'   => true,
        ]);

        Portfolio::create([
            'vendor_id' => $activeVendor->id,
            'title'     => 'Portofolio Draft Belum Rilis',
            'slug'      => 'portofolio-draft-belum-rilis',
            'status'    => Portfolio::STATUS_DRAFT,
            'is_active' => true,
        ]);

        Portfolio::create([
            'vendor_id' => $activeVendor->id,
            'title'     => 'Portofolio Dinonaktifkan Arsip',
            'slug'      => 'portofolio-dinonaktifkan-arsip',
            'status'    => Portfolio::STATUS_PUBLISHED,
            'is_active' => false,
        ]);

        $response = $this->get('/');

        $response->assertOk()
            // Hero & Published Active Portfolio appear + storage image URLs render via active host
            ->assertSee('Pernikahan Agung Grand Hyatt')
            ->assertSee(asset('storage/' . $heroImage))
            // Active Service appears, Inactive Service hidden
            ->assertSee('Dekorasi Pelaminan Eksklusif')
            ->assertSee('Rp 12.500.000')
            ->assertSee(asset('storage/' . $activeServiceImage))
            ->assertDontSee('Layanan Nonaktif Rahasia')
            // Active Package appears (with Rupiah & capacity), Draft/Inactive hidden
            ->assertSee('Paket Royal Champagne')
            ->assertSee('Rp 85.000.000')
            ->assertSee('500 Tamu')
            ->assertSee(asset('storage/' . $activePkgImage))
            ->assertDontSee('Paket Draft Internal')
            ->assertDontSee('Paket Nonaktif Lama')
            // Draft & Deactivated Portfolios hidden
            ->assertDontSee('Portofolio Draft Belum Rilis')
            ->assertDontSee('Portofolio Dinonaktifkan Arsip')
            // Active Vendor appears, Inactive Vendor & Private Contact info hidden
            ->assertSee('Cahaya Catering Publik')
            ->assertSee(asset('storage/' . $activeVendorImage))
            ->assertDontSee('Vendor Nonaktif Tersembunyi')
            ->assertDontSee('PIC Privat Vendor')
            ->assertDontSee('081999111222')
            ->assertDontSee('rahasia-vendor@catering.test')
            ->assertDontSee('Alamat Gudang Privat No. 9');

        // Confirm protected catalog remains behind auth middleware
        $this->get(route('packages.catalog'))->assertRedirect(route('login'));
    }

    public function test_hero_prioritizes_featured_portfolio_with_valid_image_over_imageless_featured_item(): void
    {
        Storage::fake('public');

        // Featured portfolio WITHOUT image should not leave hero blank when another published portfolio has an image
        Portfolio::create([
            'title'       => 'Featured Tanpa Foto',
            'slug'        => 'featured-tanpa-foto',
            'is_featured' => true,
            'sort_order'  => 0,
            'status'      => Portfolio::STATUS_PUBLISHED,
            'is_active'   => true,
        ]);

        $photoPath = UploadedFile::fake()->image('hero-photo.jpg', 800, 600)->store('portfolios', 'public');
        Portfolio::create([
            'title'       => 'Portofolio Dengan Foto',
            'slug'        => 'portofolio-dengan-foto',
            'image'       => $photoPath,
            'is_featured' => false,
            'sort_order'  => 1,
            'status'      => Portfolio::STATUS_PUBLISHED,
            'is_active'   => true,
        ]);

        $response = $this->get('/');
        $response->assertOk()
            ->assertSee(asset('storage/' . $photoPath))
            ->assertSee('Portofolio Dengan Foto');
    }
}
