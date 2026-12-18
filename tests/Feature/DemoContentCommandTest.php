<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Portfolio;
use App\Models\Service;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoContentCommandTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_seed_demo_content_command_imports_idempotently_and_populates_landing_page(): void
    {
        Storage::fake('public');

        $exitCode = Artisan::call('starla:seed-demo-content');
        $this->assertSame(0, $exitCode);

        $this->assertSame(5, Service::active()->count());
        $this->assertSame(5, Vendor::active()->count());
        $this->assertSame(4, Package::active()->count());
        $this->assertSame(3, Portfolio::publiclyVisible()->count());

        // Check activeServices links and non-null GD-processed image URLs
        foreach (Service::all() as $service) {
            $this->assertNotNull($service->image);
            Storage::disk('public')->assertExists($service->image);
            $this->assertNotNull($service->image_url);
        }

        foreach (Vendor::all() as $vendor) {
            $this->assertNotNull($vendor->image);
            Storage::disk('public')->assertExists($vendor->image);
            $this->assertNotNull($vendor->image_url);
            $this->assertFalse($vendor->is_contact_public);
        }

        foreach (Package::with('activeServices')->get() as $package) {
            $this->assertNotNull($package->image);
            Storage::disk('public')->assertExists($package->image);
            $this->assertNotNull($package->image_url);
            $this->assertGreaterThanOrEqual(3, $package->activeServices->count());
        }

        $featured = Portfolio::where('slug', 'demo-traditional-wedding-inspiration')->firstOrFail();
        $this->assertTrue($featured->is_featured);
        $this->assertSame(1, $featured->sort_order);
        Storage::disk('public')->assertExists($featured->image);

        // Landing page renders all sections without empty states
        $this->get('/')
            ->assertOk()
            ->assertSee('Traditional Wedding Inspiration')
            ->assertSee('Wedding Planning')
            ->assertSee('Intimate Wedding')
            ->assertSee('Royal Wedding')
            ->assertSee('Vendor Dekorasi')
            ->assertDontSee('Daftar Layanan Sedang Disiapkan')
            ->assertDontSee('Belum Ada Paket Aktif yang Ditampilkan')
            ->assertDontSee('Galeri Portofolio Segera Hadir')
            ->assertDontSee('Daftar Partner Vendor Segera Tersedia');

        // Re-running is idempotent: no duplicates created
        $secondExit = Artisan::call('starla:seed-demo-content');
        $this->assertSame(0, $secondExit);
        $this->assertSame(5, Service::count());
        $this->assertSame(5, Vendor::count());
        $this->assertSame(4, Package::count());
        $this->assertSame(3, Portfolio::count());
    }

    public function test_seed_demo_content_protects_existing_user_data_unless_force_demo(): void
    {
        Storage::fake('public');

        Service::create([
            'name'      => 'Layanan Existing User',
            'price'     => 1000000,
            'is_active' => true,
        ]);

        // Without --force-demo, stops safely without modifying or duplicating
        $this->assertSame(1, Artisan::call('starla:seed-demo-content'));
        $this->assertSame(1, Service::count());

        // With --force-demo, inserts missing demo items while preserving user's existing record intact
        $this->assertSame(0, Artisan::call('starla:seed-demo-content', ['--force-demo' => true]));
        $this->assertSame(6, Service::count());
        $this->assertDatabaseHas('services', ['name' => 'Layanan Existing User']);
    }

    public function test_refresh_demo_images_updates_only_demo_service_images_with_new_mapping(): void
    {
        Storage::fake('public');

        // Seed demo content + 1 custom non-demo service
        $this->assertSame(0, Artisan::call('starla:seed-demo-content'));

        $customService = Service::create([
            'name'        => 'Layanan Custom Non-Demo',
            'description' => 'Tidak boleh diubah oleh refresh demo images.',
            'price'       => '2500000.00',
            'image'       => 'services/custom-untouched.jpg',
            'is_active'   => true,
        ]);
        Storage::disk('public')->put('services/custom-untouched.jpg', 'custom-bytes');

        // Simulate stale old service images before running --refresh-demo-images
        $oldSnapshot = [];
        foreach (Service::where('name', '!=', 'Layanan Custom Non-Demo')->orderBy('id')->get() as $srv) {
            $oldSnapshot[$srv->name] = [
                'description' => $srv->description,
                'price'       => (string) $srv->price,
                'is_active'   => $srv->is_active,
                'old_image'   => $srv->image,
                'pkg_count'   => $srv->packages()->count(),
            ];
        }

        $vendorImagesBefore    = Vendor::pluck('image', 'name')->all();
        $packageImagesBefore   = Package::pluck('image', 'slug')->all();
        $portfolioImagesBefore = Portfolio::pluck('image', 'slug')->all();

        $exitCode = Artisan::call('starla:seed-demo-content', ['--refresh-demo-images' => true]);
        $this->assertSame(0, $exitCode);
        $output = Artisan::output();

        $expectedMappings = [
            'Catering Wedding'          => 'pexels-kevin-yung-2152346613-36766881.jpg',
            'Makeup Artist'             => 'pexels-patrapts-36703977.jpg',
            'Photography & Videography' => 'pexels-bertellifotografia-29486078.jpg',
            'Wedding Decoration'        => 'pexels-masoodaslami-29624022.jpg',
            'Wedding Planning'          => 'pexels-rebornfilmes-26202234.jpg',
        ];

        $this->assertSame(6, Service::count());

        foreach ($expectedMappings as $serviceName => $expectedSourceFilename) {
            $service = Service::where('name', $serviceName)->firstOrFail();
            $before  = $oldSnapshot[$serviceName];

            // Business fields and relations must remain untouched
            $this->assertSame($before['description'], $service->description);
            $this->assertSame($before['price'], (string) $service->price);
            $this->assertSame($before['is_active'], $service->is_active);
            $this->assertSame($before['pkg_count'], $service->packages()->count());

            // Image path updated to a fresh GD-processed file, old file kept safe on disk
            $this->assertNotSame($before['old_image'], $service->image);
            Storage::disk('public')->assertExists($before['old_image']);
            Storage::disk('public')->assertExists($service->image);
            $this->assertNotNull($service->image_url);
            $this->assertStringContainsString('services/', (string) $service->image);
            $this->assertStringContainsString($expectedSourceFilename, $output);

            // Verify image dimensions match the exact mapped source photo
            $sourceFile = match ($serviceName) {
                'Catering Wedding'          => resource_path('views/vendors/' . $expectedSourceFilename),
                'Makeup Artist'             => resource_path('views/services/' . $expectedSourceFilename),
                'Photography & Videography' => resource_path('views/vendors/' . $expectedSourceFilename),
                'Wedding Decoration'        => resource_path('views/packages/' . $expectedSourceFilename),
                'Wedding Planning'          => resource_path('views/packages/' . $expectedSourceFilename),
            };
            $expectedDim = @getimagesize($sourceFile);
            $actualDim   = @getimagesizefromstring((string) Storage::disk('public')->get($service->image));
            $this->assertIsArray($expectedDim);
            $this->assertIsArray($actualDim);
            $this->assertSame([$expectedDim[0], $expectedDim[1]], [$actualDim[0], $actualDim[1]]);
        }

        // Non-demo service, vendors, packages, and portfolios remain completely untouched
        $customService->refresh();
        $this->assertSame('services/custom-untouched.jpg', $customService->image);
        $this->assertSame($vendorImagesBefore, Vendor::pluck('image', 'name')->all());
        $this->assertSame($packageImagesBefore, Package::pluck('image', 'slug')->all());
        $this->assertSame($portfolioImagesBefore, Portfolio::pluck('image', 'slug')->all());
    }
}
