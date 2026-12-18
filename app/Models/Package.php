<?php

namespace App\Models;

use App\Services\SecureMediaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Package extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'guest_capacity',
        'image',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'price'          => 'decimal:2',
            'guest_capacity' => 'integer',
        ];
    }

    // ── Constants ──
    public const STATUS_DRAFT    = 'draft';
    public const STATUS_ACTIVE   = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT,
            self::STATUS_ACTIVE,
            self::STATUS_INACTIVE,
        ];
    }

    // ── Relationships ──
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'package_services')
            ->withPivot('quantity', 'notes')
            ->withTimestamps();
    }

    public function activeServices(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'package_services')
            ->where('services.is_active', true)
            ->withPivot('quantity', 'notes')
            ->withTimestamps();
    }

    public function packageServices(): HasMany
    {
        return $this->hasMany(PackageService::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    // ── Scopes ──
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
              ->orWhere('description', 'like', "%{$term}%");
        });
    }

    // ── Helpers ──
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function getImageUrlAttribute(): ?string
    {
        return SecureMediaService::publicImageUrl($this->image);
    }
}
