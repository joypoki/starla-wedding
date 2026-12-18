<?php

namespace App\Models;

use App\Services\SecureMediaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Portfolio extends Model
{
    protected $fillable = [
        'vendor_id',
        'title',
        'slug',
        'category',
        'description',
        'image',
        'event_date',
        'location',
        'is_featured',
        'sort_order',
        'status',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'event_date'  => 'date',
            'is_featured' => 'boolean',
            'sort_order'  => 'integer',
            'is_active'   => 'boolean',
        ];
    }

    // ── Constants ──
    public const STATUS_DRAFT     = 'draft';
    public const STATUS_PUBLISHED = 'published';

    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT,
            self::STATUS_PUBLISHED,
        ];
    }

    // ── Relationships ──
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    // ── Scopes ──
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->where('is_active', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
              ->orWhere('category', 'like', "%{$term}%")
              ->orWhere('description', 'like', "%{$term}%")
              ->orWhere('location', 'like', "%{$term}%")
              ->orWhereHas('vendor', fn ($vq) => $vq->where('name', 'like', "%{$term}%"));
        });
    }

    // ── Helpers ──
    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function isPubliclyVisible(): bool
    {
        return $this->status === self::STATUS_PUBLISHED && $this->is_active === true;
    }

    public function effectiveCategory(): ?string
    {
        return $this->category ?: $this->vendor?->category;
    }

    public function getImageUrlAttribute(): ?string
    {
        return SecureMediaService::publicImageUrl($this->image);
    }
}
