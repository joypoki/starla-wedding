<?php

namespace App\Services;

use App\Models\Service;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ServiceManagementService
{
    public function __construct(
        protected ?SecureMediaService $mediaService = null
    ) {
        $this->mediaService ??= app(SecureMediaService::class);
    }

    public function create(array $data, ?UploadedFile $imageFile = null): Service
    {
        $newImagePath = $imageFile ? $this->mediaService->storePublicImage($imageFile, 'services') : null;

        try {
            return DB::transaction(function () use ($data, $newImagePath): Service {
                unset($data['image'], $data['remove_image']);
                $data['is_active'] = (bool) ($data['is_active'] ?? true);

                if ($newImagePath !== null) {
                    $data['image'] = $newImagePath;
                }

                return Service::create($data);
            });
        } catch (Throwable $e) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $e;
        }
    }

    public function update(
        Service $service,
        array $data,
        ?UploadedFile $imageFile = null,
        bool $removeImage = false
    ): Service {
        $oldImagePath = $service->image;
        $newImagePath = $imageFile ? $this->mediaService->storePublicImage($imageFile, 'services') : null;

        try {
            $updated = DB::transaction(function () use ($service, $data, $newImagePath, $removeImage): Service {
                unset($data['image'], $data['remove_image']);

                if (array_key_exists('is_active', $data)) {
                    $data['is_active'] = (bool) $data['is_active'];
                }

                if ($newImagePath !== null) {
                    $data['image'] = $newImagePath;
                } elseif ($removeImage) {
                    $data['image'] = null;
                }

                $service->update($data);

                return $service;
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

    public function toggleStatus(Service $service): Service
    {
        $service->update(['is_active' => ! $service->is_active]);

        return $service;
    }

    /**
     * Soft-delete a service only if it is not referenced by packages or booking items.
     *
     * @throws DomainException
     */
    public function delete(Service $service): void
    {
        if ($service->packageServices()->whereHas('package')->exists()) {
            throw new DomainException('Layanan tidak dapat dihapus karena masih digunakan dalam paket wedding.');
        }

        if ($service->bookingItems()->exists()) {
            throw new DomainException('Layanan tidak dapat dihapus karena memiliki riwayat booking.');
        }

        DB::transaction(function () use ($service): void {
            // Remove pivot rows belonging only to soft-deleted packages so FK remains clean.
            $service->packageServices()->delete();
            $service->delete();
        });
    }
}
