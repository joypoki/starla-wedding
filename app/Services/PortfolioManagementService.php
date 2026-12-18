<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Portfolio;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class PortfolioManagementService
{
    public function __construct(
        protected SecureMediaService $mediaService
    ) {}

    public function create(array $data, ?UploadedFile $imageFile, User $actor, ?string $ipAddress = null): Portfolio
    {
        $newImagePath = $imageFile
            ? $this->mediaService->storePublicImage($imageFile, 'portfolios')
            : null;

        try {
            return DB::transaction(function () use ($data, $newImagePath, $actor, $ipAddress): Portfolio {
                unset($data['image'], $data['remove_image']);

                $data['slug']        = $this->resolveUniqueSlug($data['slug'] ?? $data['title']);
                $data['category']    = $this->resolveCategory($data['category'] ?? null, $data['vendor_id'] ?? null);
                $data['is_featured'] = (bool) ($data['is_featured'] ?? false);
                $data['is_active']   = (bool) ($data['is_active'] ?? true);
                $data['sort_order']  = (int) ($data['sort_order'] ?? 0);

                if ($newImagePath !== null) {
                    $data['image'] = $newImagePath;
                }

                $portfolio = Portfolio::create($data);

                AuditLog::create([
                    'user_id'     => $actor->id,
                    'action'      => 'create_portfolio',
                    'module'      => 'portfolios',
                    'description' => "Created portfolio '{$portfolio->title}' ({$portfolio->status}).",
                    'ip_address'  => $ipAddress,
                ]);

                return $portfolio->load('vendor');
            });
        } catch (Throwable $e) {
            $this->mediaService->deleteIfValid($newImagePath, 'public');

            throw $e;
        }
    }

    public function update(
        Portfolio $portfolio,
        array $data,
        ?UploadedFile $imageFile,
        bool $removeImage,
        User $actor,
        ?string $ipAddress = null
    ): Portfolio {
        $oldImagePath = $portfolio->image;
        $newImagePath = $imageFile
            ? $this->mediaService->storePublicImage($imageFile, 'portfolios')
            : null;

        try {
            $updated = DB::transaction(function () use ($portfolio, $data, $newImagePath, $removeImage, $actor, $ipAddress): Portfolio {
                unset($data['image'], $data['remove_image']);

                $data['slug']        = $this->resolveUniqueSlug($data['slug'] ?? $data['title'], $portfolio->id);
                $data['category']    = $this->resolveCategory($data['category'] ?? null, $data['vendor_id'] ?? null);
                $data['is_featured'] = (bool) ($data['is_featured'] ?? false);
                $data['is_active']   = (bool) ($data['is_active'] ?? true);
                $data['sort_order']  = (int) ($data['sort_order'] ?? 0);

                if ($newImagePath !== null) {
                    $data['image'] = $newImagePath;
                } elseif ($removeImage) {
                    $data['image'] = null;
                }

                $portfolio->update($data);

                AuditLog::create([
                    'user_id'     => $actor->id,
                    'action'      => 'update_portfolio',
                    'module'      => 'portfolios',
                    'description' => "Updated portfolio '{$portfolio->title}'.",
                    'ip_address'  => $ipAddress,
                ]);

                return $portfolio->fresh('vendor');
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

    public function toggleStatus(Portfolio $portfolio, User $actor, ?string $ipAddress = null): Portfolio
    {
        return DB::transaction(function () use ($portfolio, $actor, $ipAddress): Portfolio {
            $nextStatus = $portfolio->isPublished()
                ? Portfolio::STATUS_DRAFT
                : Portfolio::STATUS_PUBLISHED;

            $portfolio->update(['status' => $nextStatus]);

            AuditLog::create([
                'user_id'     => $actor->id,
                'action'      => 'toggle_portfolio_status',
                'module'      => 'portfolios',
                'description' => "Changed portfolio '{$portfolio->title}' publication status to {$nextStatus}.",
                'ip_address'  => $ipAddress,
            ]);

            return $portfolio->fresh('vendor');
        });
    }

    public function toggleActive(Portfolio $portfolio, User $actor, ?string $ipAddress = null): Portfolio
    {
        return DB::transaction(function () use ($portfolio, $actor, $ipAddress): Portfolio {
            $nextActive = ! $portfolio->is_active;
            $portfolio->update(['is_active' => $nextActive]);

            AuditLog::create([
                'user_id'     => $actor->id,
                'action'      => 'toggle_portfolio_active',
                'module'      => 'portfolios',
                'description' => "Changed portfolio '{$portfolio->title}' active state to " . ($nextActive ? 'active' : 'inactive') . '.',
                'ip_address'  => $ipAddress,
            ]);

            return $portfolio->fresh('vendor');
        });
    }

    /**
     * Delete portfolio without affecting its associated vendor, and delete image only after commit.
     */
    public function delete(Portfolio $portfolio, User $actor, ?string $ipAddress = null): void
    {
        $imagePath = $portfolio->image;

        DB::transaction(function () use ($portfolio, $actor, $ipAddress): void {
            $title = $portfolio->title;
            $portfolio->delete();

            AuditLog::create([
                'user_id'     => $actor->id,
                'action'      => 'delete_portfolio',
                'module'      => 'portfolios',
                'description' => "Deleted portfolio '{$title}'.",
                'ip_address'  => $ipAddress,
            ]);
        });

        $this->mediaService->deleteIfValid($imagePath, 'public');
    }

    protected function resolveCategory(?string $category, mixed $vendorId): ?string
    {
        $normalized = Vendor::normalizeCategory($category);

        if ($normalized === null && ! empty($vendorId)) {
            $vendor = Vendor::find($vendorId);
            $normalized = $vendor?->category;
        }

        return $normalized;
    }

    protected function resolveUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);
        if ($base === '') {
            $base = 'portfolio-' . Str::lower(Str::random(6));
        }

        $slug  = $base;
        $index = 2;

        while (
            Portfolio::query()
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = "{$base}-{$index}";
            $index++;
        }

        return $slug;
    }
}
