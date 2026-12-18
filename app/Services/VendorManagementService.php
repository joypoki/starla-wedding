<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class VendorManagementService
{
    public function __construct(
        protected SecureMediaService $mediaService
    ) {}

    public function create(array $data, ?UploadedFile $imageFile, User $actor, ?string $ipAddress = null): Vendor
    {
        $newImagePath = $imageFile
            ? $this->mediaService->storePublicImage($imageFile, 'vendors')
            : null;

        try {
            return DB::transaction(function () use ($data, $newImagePath, $actor, $ipAddress): Vendor {
                unset($data['image'], $data['remove_image']);
                $data['category']          = Vendor::normalizeCategory($data['category'] ?? null);
                $data['is_contact_public'] = (bool) ($data['is_contact_public'] ?? false);

                if ($newImagePath !== null) {
                    $data['image'] = $newImagePath;
                }

                $vendor = Vendor::create($data);

                AuditLog::create([
                    'user_id'     => $actor->id,
                    'action'      => 'create_vendor',
                    'module'      => 'vendors',
                    'description' => "Created vendor '{$vendor->name}' (category: " . ($vendor->category ?? '-') . ").",
                    'ip_address'  => $ipAddress,
                ]);

                return $vendor;
            });
        } catch (Throwable $e) {
            $this->mediaService->deleteIfValid($newImagePath, 'public');

            throw $e;
        }
    }

    public function update(
        Vendor $vendor,
        array $data,
        ?UploadedFile $imageFile,
        bool $removeImage,
        User $actor,
        ?string $ipAddress = null
    ): Vendor {
        $oldImagePath = $vendor->image;
        $newImagePath = $imageFile
            ? $this->mediaService->storePublicImage($imageFile, 'vendors')
            : null;

        try {
            $updated = DB::transaction(function () use ($vendor, $data, $newImagePath, $removeImage, $actor, $ipAddress): Vendor {
                unset($data['image'], $data['remove_image']);
                $data['category']          = Vendor::normalizeCategory($data['category'] ?? null);
                $data['is_contact_public'] = (bool) ($data['is_contact_public'] ?? false);

                if ($newImagePath !== null) {
                    $data['image'] = $newImagePath;
                } elseif ($removeImage) {
                    $data['image'] = null;
                }

                $vendor->update($data);

                AuditLog::create([
                    'user_id'     => $actor->id,
                    'action'      => 'update_vendor',
                    'module'      => 'vendors',
                    'description' => "Updated vendor '{$vendor->name}'.",
                    'ip_address'  => $ipAddress,
                ]);

                return $vendor->fresh();
            });
        } catch (Throwable $e) {
            $this->mediaService->deleteIfValid($newImagePath, 'public');

            throw $e;
        }

        if ($oldImagePath && ($newImagePath !== null || $removeImage) && $oldImagePath !== $newImagePath) {
            $this->mediaService->deleteIfValid($oldImagePath, 'public');
        }

        return $updated;
    }

    public function toggleStatus(Vendor $vendor, User $actor, ?string $ipAddress = null): Vendor
    {
        return DB::transaction(function () use ($vendor, $actor, $ipAddress): Vendor {
            $nextStatus = $vendor->status === Vendor::STATUS_ACTIVE
                ? Vendor::STATUS_INACTIVE
                : Vendor::STATUS_ACTIVE;

            $vendor->update(['status' => $nextStatus]);

            AuditLog::create([
                'user_id'     => $actor->id,
                'action'      => 'toggle_vendor_status',
                'module'      => 'vendors',
                'description' => "Changed vendor '{$vendor->name}' status to {$nextStatus}.",
                'ip_address'  => $ipAddress,
            ]);

            return $vendor->fresh();
        });
    }

    /**
     * Soft-delete vendor safely so historical event_vendors, events, bookings, and invoices remain intact.
     */
    public function delete(Vendor $vendor, User $actor, ?string $ipAddress = null): void
    {
        DB::transaction(function () use ($vendor, $actor, $ipAddress): void {
            $hadEvents = $vendor->hasEventHistory();

            if ($vendor->status === Vendor::STATUS_ACTIVE) {
                $vendor->update(['status' => Vendor::STATUS_INACTIVE]);
            }

            $vendor->delete();

            AuditLog::create([
                'user_id'     => $actor->id,
                'action'      => 'delete_vendor',
                'module'      => 'vendors',
                'description' => "Soft-deleted vendor '{$vendor->name}'" . ($hadEvents ? ' (preserved historical events).' : '.'),
                'ip_address'  => $ipAddress,
            ]);
        });
    }
}
