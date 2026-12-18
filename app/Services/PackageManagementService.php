<?php

namespace App\Services;

use App\Models\Package;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PackageManagementService
{
    public function __construct(
        protected ?SecureMediaService $mediaService = null
    ) {
        $this->mediaService ??= app(SecureMediaService::class);
    }

    /**
     * Create a new wedding package and attach selected services transactionally.
     */
    public function create(array $data, ?UploadedFile $imageFile = null): Package
    {
        $newImagePath = $imageFile ? $this->mediaService->storePublicImage($imageFile, 'packages') : null;

        try {
            return DB::transaction(function () use ($data, $newImagePath): Package {
                $servicesData = $data['services'] ?? [];
                unset($data['services'], $data['image'], $data['remove_image']);

                if ($newImagePath !== null) {
                    $data['image'] = $newImagePath;
                }

                $package = Package::create($data);
                $package->services()->sync($this->formatPivotData($servicesData));

                return $package->load('services');
            });
        } catch (Throwable $e) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $e;
        }
    }

    /**
     * Update package, sync services transactionally, and replace old image only after commit.
     */
    public function update(
        Package $package,
        array $data,
        ?UploadedFile $imageFile = null,
        bool $removeImage = false
    ): Package {
        $oldImagePath = $package->image;
        $newImagePath = $imageFile ? $this->mediaService->storePublicImage($imageFile, 'packages') : null;

        try {
            $updated = DB::transaction(function () use ($package, $data, $newImagePath, $removeImage): Package {
                $servicesData = $data['services'] ?? [];
                unset($data['services'], $data['image'], $data['remove_image']);

                if ($newImagePath !== null) {
                    $data['image'] = $newImagePath;
                } elseif ($removeImage) {
                    $data['image'] = null;
                }

                $package->update($data);
                $package->services()->sync($this->formatPivotData($servicesData));

                return $package->load('services');
            });
        } catch (Throwable $e) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $e;
        }

        if ($oldImagePath && ($newImagePath !== null || $removeImage) && $oldImagePath !== $newImagePath) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return $updated;
    }

    /**
     * Toggle package status between active and inactive.
     */
    public function toggleStatus(Package $package): Package
    {
        $nextStatus = $package->isActive()
            ? Package::STATUS_INACTIVE
            : Package::STATUS_ACTIVE;

        $package->update(['status' => $nextStatus]);

        return $package;
    }

    /**
     * Soft-delete package safely so historical booking references and snapshots remain intact.
     */
    public function delete(Package $package): void
    {
        DB::transaction(function () use ($package): void {
            $package->delete();
        });
    }

    /**
     * Format validated service entries into a deduplicated Eloquent sync array.
     */
    protected function formatPivotData(array $servicesData): array
    {
        $sync = [];

        foreach ($servicesData as $entry) {
            if (empty($entry['service_id'])) {
                continue;
            }

            $serviceId = (int) $entry['service_id'];
            $sync[$serviceId] = [
                'quantity' => max(1, (int) ($entry['quantity'] ?? 1)),
                'notes'    => isset($entry['notes']) && trim((string) $entry['notes']) !== ''
                    ? trim((string) $entry['notes'])
                    : null,
            ];
        }

        return $sync;
    }
}
