<?php

namespace App\Models;

use App\Services\SecureMediaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Vendor extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'category',
        'contact_person',
        'phone',
        'email',
        'website',
        'address',
        'city',
        'description',
        'services_offered',
        'image',
        'status',
        'is_contact_public',
    ];

    protected function casts(): array
    {
        return [
            'is_contact_public' => 'boolean',
        ];
    }

    // ── Constants ──
    public const STATUS_ACTIVE   = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public const CATEGORIES = [
        'Dekorasi',
        'Catering',
        'Fotografi',
        'Videografi',
        'Makeup Artist',
        'Entertainment',
        'Venue',
        'Busana Pengantin',
        'Undangan',
        'Wedding Cake',
    ];

    public static function statuses(): array
    {
        return [
            self::STATUS_ACTIVE,
            self::STATUS_INACTIVE,
        ];
    }

    /**
     * Normalize category names so whitespace or casing differences never produce duplicates.
     */
    public static function normalizeCategory(?string $category): ?string
    {
        $clean = trim(preg_replace('/\s+/', ' ', (string) $category) ?? '');

        if ($clean === '') {
            return null;
        }

        foreach (self::CATEGORIES as $canonical) {
            if (mb_strtolower($canonical) === mb_strtolower($clean)) {
                return $canonical;
            }
        }

        return Str::title(mb_strtolower($clean));
    }

    /**
     * Return deduplicated categories combining canonical defaults and existing vendor records.
     */
    public static function availableCategories(): array
    {
        $dbCategories = self::query()
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->all();

        $merged = [];
        foreach (array_merge(self::CATEGORIES, $dbCategories) as $cat) {
            $normalized = self::normalizeCategory($cat);
            if ($normalized !== null) {
                $merged[mb_strtolower($normalized)] = $normalized;
            }
        }

        return array_values($merged);
    }

    // ── Relationships ──
    public function eventVendors(): HasMany
    {
        return $this->hasMany(EventVendor::class);
    }

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_vendors')
            ->withPivot('vendor_name_snapshot', 'vendor_category_snapshot', 'service_description', 'agreed_price', 'status')
            ->withTimestamps();
    }

    public function portfolios(): HasMany
    {
        return $this->hasMany(Portfolio::class)->orderBy('sort_order')->orderByDesc('id');
    }

    public function publishedPortfolios(): HasMany
    {
        return $this->hasMany(Portfolio::class)
            ->where('status', Portfolio::STATUS_PUBLISHED)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderByDesc('id');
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
              ->orWhere('category', 'like', "%{$term}%")
              ->orWhere('description', 'like', "%{$term}%")
              ->orWhere('services_offered', 'like', "%{$term}%")
              ->orWhere('city', 'like', "%{$term}%");
        });
    }

    public function scopeAssignedToPlanner(Builder $query, User $planner): Builder
    {
        return $query->whereHas('eventVendors.event.staff', fn ($q) => $q->where('users.id', $planner->id));
    }

    // ── Helpers ──
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE && $this->deleted_at === null;
    }

    public function isAssignedToPlanner(User $planner): bool
    {
        return $this->eventVendors()
            ->whereHas('event.staff', fn ($q) => $q->where('users.id', $planner->id))
            ->exists();
    }

    public function hasEventHistory(): bool
    {
        return $this->eventVendors()->exists();
    }

    public function getImageUrlAttribute(): ?string
    {
        return SecureMediaService::publicImageUrl($this->image);
    }
}
