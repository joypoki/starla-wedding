<?php

namespace App\Console\Commands;

use App\Models\Package;
use App\Models\Portfolio;
use App\Models\Service;
use App\Models\Vendor;
use App\Services\SecureMediaService;
use DomainException;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class SeedDemoContentCommand extends Command
{
    protected $signature = 'starla:seed-demo-content
                            {--force-demo : Tambahkan item demo yang belum ada meskipun tabel sudah berisi data (tanpa menimpa/menghapus data existing)}
                            {--refresh-demo-images : Perbarui hanya kolom image pada 5 layanan demo menggunakan pemetaan foto terbaru melalui SecureMediaService}';

    protected $description = 'Import data demo STARLA Wedding Organizer secara aman dan idempoten menggunakan foto lokal melalui SecureMediaService';

    public function handle(SecureMediaService $mediaService): int
    {
        if (app()->environment('production')) {
            $this->error('Perintah starla:seed-demo-content DILARANG dijalankan di environment production.');

            return self::FAILURE;
        }

        if ((bool) $this->option('refresh-demo-images')) {
            return $this->refreshDemoServiceImages($mediaService, $this->servicesSpec());
        }

        $forceDemo = (bool) $this->option('force-demo');

        $servicesSpec   = $this->servicesSpec();
        $vendorsSpec    = $this->vendorsSpec();
        $packagesSpec   = $this->packagesSpec();
        $portfoliosSpec = $this->portfoliosSpec();

        // Protect existing non-demo business data unless --force-demo is explicitly passed
        $hasExistingCustomData = $this->hasNonDemoRecords($servicesSpec, $vendorsSpec, $packagesSpec, $portfoliosSpec);
        if ($hasExistingCustomData && ! $forceDemo) {
            $this->warn('Tabel sudah berisi data bisnis non-demo. Import dihentikan agar data existing tetap aman.');
            $this->line('Gunakan opsi --force-demo apabila ingin menyisipkan data demo yang belum ada tanpa menghapus/menimpa data existing.');

            return self::FAILURE;
        }

        // Verify all required source photos exist before starting
        foreach (array_merge($servicesSpec, $vendorsSpec, $packagesSpec, $portfoliosSpec) as $spec) {
            if (! is_file($spec['source_path'])) {
                $this->error("File foto sumber tidak ditemukan: {$spec['source_path']}");

                return self::FAILURE;
            }
        }

        $storedPaths = [];
        $stats = [
            'services'   => ['created' => 0, 'skipped' => 0],
            'vendors'    => ['created' => 0, 'skipped' => 0],
            'packages'   => ['created' => 0, 'skipped' => 0],
            'portfolios' => ['created' => 0, 'skipped' => 0],
        ];
        $processedImages = [];

        try {
            DB::transaction(function () use (
                $mediaService,
                $servicesSpec,
                $vendorsSpec,
                $packagesSpec,
                $portfoliosSpec,
                &$storedPaths,
                &$stats,
                &$processedImages
            ): void {
                $serviceMap = [];

                // 1. Services
                foreach ($servicesSpec as $spec) {
                    $existing = Service::withTrashed()->where('name', $spec['name'])->first();
                    if ($existing !== null) {
                        $stats['services']['skipped']++;
                        if ($existing->deleted_at === null) {
                            $serviceMap[$spec['name']] = $existing;
                        }
                        continue;
                    }

                    $imagePath = $this->processImage($mediaService, $spec['source_path'], 'services');
                    $storedPaths[] = $imagePath;
                    $processedImages[] = [
                        'module' => 'Service',
                        'name'   => $spec['name'],
                        'source' => basename($spec['source_path']),
                        'stored' => $imagePath,
                    ];

                    $service = Service::create([
                        'name'        => $spec['name'],
                        'description' => $spec['description'],
                        'price'       => $spec['price'],
                        'image'       => $imagePath,
                        'is_active'   => true,
                    ]);

                    $serviceMap[$spec['name']] = $service;
                    $stats['services']['created']++;
                }

                // 2. Vendors
                $vendorMap = [];
                foreach ($vendorsSpec as $spec) {
                    $existing = Vendor::withTrashed()->where('name', $spec['name'])->first();
                    if ($existing !== null) {
                        $stats['vendors']['skipped']++;
                        if ($existing->deleted_at === null) {
                            $vendorMap[$spec['name']] = $existing;
                        }
                        continue;
                    }

                    $imagePath = $this->processImage($mediaService, $spec['source_path'], 'vendors');
                    $storedPaths[] = $imagePath;
                    $processedImages[] = [
                        'module' => 'Vendor',
                        'name'   => $spec['name'],
                        'source' => basename($spec['source_path']),
                        'stored' => $imagePath,
                    ];

                    $vendor = Vendor::create([
                        'name'              => $spec['name'],
                        'category'          => Vendor::normalizeCategory($spec['category']),
                        'description'       => $spec['description'],
                        'services_offered'  => $spec['services_offered'],
                        'image'             => $imagePath,
                        'status'            => Vendor::STATUS_ACTIVE,
                        'is_contact_public' => false,
                    ]);

                    $vendorMap[$spec['name']] = $vendor;
                    $stats['vendors']['created']++;
                }

                // 3. Packages + package_services relations
                foreach ($packagesSpec as $spec) {
                    $existing = Package::withTrashed()->where('slug', $spec['slug'])->first();
                    if ($existing !== null) {
                        $stats['packages']['skipped']++;
                        continue;
                    }

                    $imagePath = $this->processImage($mediaService, $spec['source_path'], 'packages');
                    $storedPaths[] = $imagePath;
                    $processedImages[] = [
                        'module' => 'Package',
                        'name'   => $spec['name'],
                        'source' => basename($spec['source_path']),
                        'stored' => $imagePath,
                    ];

                    $package = Package::create([
                        'name'           => $spec['name'],
                        'slug'           => $spec['slug'],
                        'description'    => $spec['description'],
                        'price'          => $spec['price'],
                        'guest_capacity' => $spec['guest_capacity'],
                        'image'          => $imagePath,
                        'status'         => Package::STATUS_ACTIVE,
                    ]);

                    $syncData = [];
                    foreach ($spec['services'] as $srvEntry) {
                        $srvModel = $serviceMap[$srvEntry['name']] ?? Service::where('name', $srvEntry['name'])->first();
                        if ($srvModel !== null) {
                            $syncData[$srvModel->id] = [
                                'quantity' => $srvEntry['quantity'],
                                'notes'    => $srvEntry['notes'],
                            ];
                        }
                    }

                    if (! empty($syncData)) {
                        $package->services()->sync($syncData);
                    }

                    $stats['packages']['created']++;
                }

                // 4. Portfolios
                foreach ($portfoliosSpec as $spec) {
                    $existing = Portfolio::where('slug', $spec['slug'])->first();
                    if ($existing !== null) {
                        $stats['portfolios']['skipped']++;
                        continue;
                    }

                    $imagePath = $this->processImage($mediaService, $spec['source_path'], 'portfolios');
                    $storedPaths[] = $imagePath;
                    $processedImages[] = [
                        'module' => 'Portfolio',
                        'name'   => $spec['title'],
                        'source' => basename($spec['source_path']),
                        'stored' => $imagePath,
                    ];

                    $vendorModel = $vendorMap[$spec['vendor_name']]
                        ?? Vendor::where('name', $spec['vendor_name'])->first();

                    Portfolio::create([
                        'vendor_id'   => $vendorModel?->id,
                        'title'       => $spec['title'],
                        'slug'        => $spec['slug'],
                        'category'    => Vendor::normalizeCategory($spec['category']),
                        'description' => $spec['description'],
                        'image'       => $imagePath,
                        'is_featured' => $spec['is_featured'],
                        'sort_order'  => $spec['sort_order'],
                        'status'      => Portfolio::STATUS_PUBLISHED,
                        'is_active'   => true,
                    ]);

                    $stats['portfolios']['created']++;
                }
            });
        } catch (Throwable $e) {
            foreach ($storedPaths as $orphan) {
                $mediaService->deleteIfValid($orphan, 'public');
            }

            $this->error('Import data demo gagal dan telah di-rollback (seluruh file yatim dibersihkan): ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info('Import konten demo STARLA selesai.');
        $this->table(
            ['Modul', 'Dibuat', 'Dilewati'],
            [
                ['Services', $stats['services']['created'], $stats['services']['skipped']],
                ['Vendors', $stats['vendors']['created'], $stats['vendors']['skipped']],
                ['Packages', $stats['packages']['created'], $stats['packages']['skipped']],
                ['Portfolios', $stats['portfolios']['created'], $stats['portfolios']['skipped']],
            ]
        );

        if (! empty($processedImages)) {
            $this->table(
                ['Modul', 'Nama', 'Sumber', 'Path Storage Public'],
                array_map(fn ($img) => [$img['module'], $img['name'], $img['source'], $img['stored']], $processedImages)
            );
        }

        return self::SUCCESS;
    }

    /**
     * Refresh only the `image` column on the 5 predefined demo Service records.
     */
    protected function refreshDemoServiceImages(SecureMediaService $mediaService, array $servicesSpec): int
    {
        foreach ($servicesSpec as $spec) {
            if (! is_file($spec['source_path'])) {
                $this->error("File foto sumber tidak ditemukan: {$spec['source_path']}");

                return self::FAILURE;
            }
        }

        $storedPaths = [];
        $rows        = [];

        try {
            DB::transaction(function () use ($mediaService, $servicesSpec, &$storedPaths, &$rows): void {
                foreach ($servicesSpec as $spec) {
                    $service = Service::where('name', $spec['name'])->first();
                    if ($service === null) {
                        $rows[] = [
                            $spec['name'],
                            basename($spec['source_path']),
                            '-',
                            '-',
                            'SKIPPED (Not Found)',
                        ];
                        continue;
                    }

                    $oldImage  = $service->image ?? '-';
                    $newImage  = $this->processImage($mediaService, $spec['source_path'], 'services');
                    $storedPaths[] = $newImage;

                    $service->image = $newImage;
                    $service->save();

                    $rows[] = [
                        $service->name,
                        basename($spec['source_path']),
                        $oldImage,
                        $newImage,
                        'UPDATED',
                    ];
                }
            });
        } catch (Throwable $e) {
            foreach ($storedPaths as $orphan) {
                $mediaService->deleteIfValid($orphan, 'public');
            }

            $this->error('Pembaruan foto layanan demo gagal dan telah di-rollback (seluruh file baru dibersihkan): ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info('Pembaruan foto layanan demo STARLA selesai (hanya kolom image yang diperbarui).');
        $this->table(
            ['Layanan', 'Sumber Baru', 'Foto Lama', 'Foto Baru', 'Status'],
            $rows
        );

        return self::SUCCESS;
    }

    /**
     * @throws DomainException|RuntimeException
     */
    protected function processImage(SecureMediaService $mediaService, string $sourcePath, string $targetDir): string
    {
        if (! is_file($sourcePath)) {
            throw new RuntimeException("File sumber tidak ditemukan: {$sourcePath}");
        }

        $uploadedFile = new UploadedFile(
            $sourcePath,
            basename($sourcePath),
            'image/jpeg',
            null,
            true
        );

        return $mediaService->storePublicImage($uploadedFile, $targetDir);
    }

    protected function hasNonDemoRecords(array $servicesSpec, array $vendorsSpec, array $packagesSpec, array $portfoliosSpec): bool
    {
        $demoServiceNames   = array_column($servicesSpec, 'name');
        $demoVendorNames    = array_column($vendorsSpec, 'name');
        $demoPackageSlugs   = array_column($packagesSpec, 'slug');
        $demoPortfolioSlugs = array_column($portfoliosSpec, 'slug');

        return Service::withTrashed()->whereNotIn('name', $demoServiceNames)->exists()
            || Vendor::withTrashed()->whereNotIn('name', $demoVendorNames)->exists()
            || Package::withTrashed()->whereNotIn('slug', $demoPackageSlugs)->exists()
            || Portfolio::whereNotIn('slug', $demoPortfolioSlugs)->exists();
    }

    protected function servicesSpec(): array
    {
        return [
            [
                'name'        => 'Wedding Planning',
                'description' => 'Perencanaan pernikahan secara menyeluruh mulai dari konsep, jadwal, koordinasi, hingga pelaksanaan acara.',
                'price'       => '5000000.00',
                'source_path' => resource_path('views/packages/pexels-rebornfilmes-26202234.jpg'),
            ],
            [
                'name'        => 'Wedding Decoration',
                'description' => 'Penataan dekorasi pernikahan yang elegan sesuai tema dan konsep pasangan.',
                'price'       => '7500000.00',
                'source_path' => resource_path('views/packages/pexels-masoodaslami-29624022.jpg'),
            ],
            [
                'name'        => 'Catering Wedding',
                'description' => 'Penyediaan hidangan dan layanan catering untuk menjamu tamu undangan.',
                'price'       => '15000000.00',
                'source_path' => resource_path('views/vendors/pexels-kevin-yung-2152346613-36766881.jpg'),
            ],
            [
                'name'        => 'Photography & Videography',
                'description' => 'Dokumentasi momen pernikahan melalui foto dan video profesional.',
                'price'       => '4500000.00',
                'source_path' => resource_path('views/vendors/pexels-bertellifotografia-29486078.jpg'),
            ],
            [
                'name'        => 'Makeup Artist',
                'description' => 'Layanan tata rias pengantin untuk mendukung penampilan pada hari istimewa.',
                'price'       => '3500000.00',
                'source_path' => resource_path('views/services/pexels-patrapts-36703977.jpg'),
            ],
        ];
    }

    protected function vendorsSpec(): array
    {
        return [
            [
                'name'             => 'Vendor Dekorasi',
                'category'         => 'Dekorasi',
                'description'      => 'Data vendor demonstrasi untuk kategori dekorasi dan penataan ruang pernikahan.',
                'services_offered' => 'Dekorasi pelaminan, rangkaian bunga, dan pencahayaan panggung (data demonstrasi).',
                'source_path'      => resource_path('views/vendors/pexels-eugenia-remark-5767088-14270535.jpg'),
            ],
            [
                'name'             => 'Vendor Catering',
                'category'         => 'Catering',
                'description'      => 'Data vendor demonstrasi untuk kategori layanan catering dan jamuan pernikahan.',
                'services_offered' => 'Buffet resepsi, gubukan menu tradisional/internasional, dan pelayanan meja (data demonstrasi).',
                'source_path'      => resource_path('views/vendors/pexels-jonathanborba-16884249.jpg'),
            ],
            [
                'name'             => 'Vendor Photography',
                'category'         => 'Fotografi',
                'description'      => 'Data vendor demonstrasi untuk kategori dokumentasi fotografi momen pernikahan.',
                'services_offered' => 'Dokumentasi akad/pemberkatan, liputan resepsi, dan album foto (data demonstrasi).',
                'source_path'      => resource_path('views/vendors/pexels-bertellifotografia-29486078.jpg'),
            ],
            [
                'name'             => 'Vendor Wedding Service',
                'category'         => 'Dekorasi',
                'description'      => 'Data vendor demonstrasi untuk layanan perlengkapan dan penataan area acara pernikahan.',
                'services_offered' => 'Penataan area tamu, photobooth, dan detail dekoratif acara (data demonstrasi).',
                'source_path'      => resource_path('views/vendors/pexels-kalamata-creative-2153072762-32541817.jpg'),
            ],
            [
                'name'             => 'Vendor Wedding Reception',
                'category'         => 'Catering',
                'description'      => 'Data vendor demonstrasi untuk penyajian hidangan dan tata jamuan resepsi pernikahan.',
                'services_offered' => 'Jamuan resepsi elegan, penyajian meja VIP, dan layanan minuman (data demonstrasi).',
                'source_path'      => resource_path('views/vendors/pexels-kevin-yung-2152346613-36766881.jpg'),
            ],
        ];
    }

    protected function packagesSpec(): array
    {
        return [
            [
                'name'           => 'Intimate Wedding',
                'slug'           => 'demo-intimate-wedding',
                'description'    => 'Paket demonstrasi untuk perayaan hangat berkapasitas 100 tamu dengan pendampingan perencanaan inti, tata rias pengantin, serta dokumentasi. Harga merupakan nilai demonstrasi, bukan harga resmi STARLA.',
                'price'          => '15000000.00',
                'guest_capacity' => 100,
                'source_path'    => resource_path('views/packages/pexels-rebornfilmes-26202234.jpg'),
                'services'       => [
                    ['name' => 'Wedding Planning', 'quantity' => 1, 'notes' => 'Koordinasi acara intimate'],
                    ['name' => 'Photography & Videography', 'quantity' => 1, 'notes' => 'Dokumentasi sesi inti'],
                    ['name' => 'Makeup Artist', 'quantity' => 1, 'notes' => 'Tata rias pengantin'],
                ],
            ],
            [
                'name'           => 'Classic Wedding',
                'slug'           => 'demo-classic-wedding',
                'description'    => 'Paket demonstrasi bernuansa klasik elegan untuk 300 tamu dengan penataan dekorasi pelaminan, koordinasi acara, dokumentasi, dan tata rias pengantin. Harga merupakan nilai demonstrasi, bukan harga resmi STARLA.',
                'price'          => '25000000.00',
                'guest_capacity' => 300,
                'source_path'    => resource_path('views/packages/pexels-bertellifotografia-17206048.jpg'),
                'services'       => [
                    ['name' => 'Wedding Planning', 'quantity' => 1, 'notes' => 'Koordinasi timeline & vendor hari-H'],
                    ['name' => 'Wedding Decoration', 'quantity' => 1, 'notes' => 'Dekorasi pelaminan klasik'],
                    ['name' => 'Photography & Videography', 'quantity' => 1, 'notes' => 'Liputan foto & video klasik'],
                    ['name' => 'Makeup Artist', 'quantity' => 1, 'notes' => 'Tata rias pengantin & retouch'],
                ],
            ],
            [
                'name'           => 'Premium Wedding',
                'slug'           => 'demo-premium-wedding',
                'description'    => 'Paket demonstrasi untuk resepsi 500 tamu yang menggabungkan perencanaan menyeluruh, dekorasi elegan, jamuan catering, dokumentasi lengkap, dan tata rias. Harga merupakan nilai demonstrasi, bukan harga resmi STARLA.',
                'price'          => '40000000.00',
                'guest_capacity' => 500,
                'source_path'    => resource_path('views/packages/pexels-masoodaslami-29624022.jpg'),
                'services'       => [
                    ['name' => 'Wedding Planning', 'quantity' => 1, 'notes' => 'Pendampingan penuh persiapan hingga hari-H'],
                    ['name' => 'Wedding Decoration', 'quantity' => 1, 'notes' => 'Dekorasi menyeluruh area resepsi'],
                    ['name' => 'Catering Wedding', 'quantity' => 1, 'notes' => 'Layanan jamuan resepsi demonstrasi'],
                    ['name' => 'Photography & Videography', 'quantity' => 1, 'notes' => 'Tim foto & video lengkap'],
                    ['name' => 'Makeup Artist', 'quantity' => 1, 'notes' => 'Tata rias pengantin profesional'],
                ],
            ],
            [
                'name'           => 'Royal Wedding',
                'slug'           => 'demo-royal-wedding',
                'description'    => 'Paket demonstrasi berskala grand wedding hingga 1000 tamu dengan cakupan layanan lengkap mulai dari manajemen penuh acara, dekorasi megah, catering, dokumentasi, dan tata rias. Harga merupakan nilai demonstrasi, bukan harga resmi STARLA.',
                'price'          => '75000000.00',
                'guest_capacity' => 1000,
                'source_path'    => resource_path('views/packages/pexels-bertellifotografia-17315417.jpg'),
                'services'       => [
                    ['name' => 'Wedding Planning', 'quantity' => 1, 'notes' => 'Manajemen penuh tim wedding organizer skala besar'],
                    ['name' => 'Wedding Decoration', 'quantity' => 1, 'notes' => 'Dekorasi grand wedding elegan'],
                    ['name' => 'Catering Wedding', 'quantity' => 2, 'notes' => 'Cakupan layanan catering skala besar (demonstrasi)'],
                    ['name' => 'Photography & Videography', 'quantity' => 1, 'notes' => 'Dokumentasi multi-sesi menyeluruh'],
                    ['name' => 'Makeup Artist', 'quantity' => 1, 'notes' => 'Tata rias & pendampingan penuh'],
                ],
            ],
        ];
    }

    protected function portfoliosSpec(): array
    {
        return [
            [
                'title'       => 'Traditional Wedding Inspiration',
                'slug'        => 'demo-traditional-wedding-inspiration',
                'category'    => 'Dekorasi',
                'vendor_name' => 'Vendor Dekorasi',
                'is_featured' => true,
                'sort_order'  => 1,
                'description' => 'Inspirasi konsep pernikahan bernuansa tradisional yang hangat, anggun, dan berkelas dengan sentuhan detail klasik. Catatan: Foto merupakan visual referensi/demo Pexels, bukan dokumentasi pekerjaan aktual STARLA.',
                'source_path' => resource_path('views/portfolios/pexels-bertellifotografia-17109150.jpg'),
            ],
            [
                'title'       => 'Elegant Wedding Ceremony',
                'slug'        => 'demo-elegant-wedding-ceremony',
                'category'    => 'Fotografi',
                'vendor_name' => 'Vendor Photography',
                'is_featured' => false,
                'sort_order'  => 2,
                'description' => 'Inspirasi prosesi upacara pernikahan bergaya elegan dengan pencahayaan lembut dan komposisi ruang yang syahdu. Catatan: Foto merupakan visual referensi/demo Pexels, bukan dokumentasi pekerjaan aktual STARLA.',
                'source_path' => resource_path('views/portfolios/pexels-davidguerrero-10123068.jpg'),
            ],
            [
                'title'       => 'Garden Wedding Inspiration',
                'slug'        => 'demo-garden-wedding-inspiration',
                'category'    => 'Dekorasi',
                'vendor_name' => 'Vendor Wedding Service',
                'is_featured' => false,
                'sort_order'  => 3,
                'description' => 'Inspirasi konsep resepsi taman terbuka yang romantis dengan rangkaian bunga alami bernuansa champagne dan ivory. Catatan: Foto merupakan visual referensi/demo Pexels, bukan dokumentasi pekerjaan aktual STARLA.',
                'source_path' => resource_path('views/portfolios/pexels-rebornfilmes-35546899.jpg'),
            ],
        ];
    }
}
