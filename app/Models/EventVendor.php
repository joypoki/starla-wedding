<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventVendor extends Model
{
    protected $fillable = [
        'event_id',
        'vendor_id',
        'vendor_name_snapshot',
        'vendor_category_snapshot',
        'service_description',
        'agreed_price',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'agreed_price' => 'decimal:2',
        ];
    }

    // ── Relationships ──
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class)->withTrashed();
    }

    // ── Helpers ──
    public function displayVendorName(): string
    {
        return $this->vendor_name_snapshot ?: ($this->vendor?->name ?? 'Vendor Historis');
    }

    public function displayVendorCategory(): ?string
    {
        return $this->vendor_category_snapshot ?: $this->vendor?->category;
    }
}
