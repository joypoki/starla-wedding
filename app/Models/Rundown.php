<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rundown extends Model
{
    protected $fillable = [
        'event_id',
        'title',
        'description',
        'status',
    ];

    // ── Constants ──
    public const STATUS_DRAFT    = 'draft';
    public const STATUS_APPROVED = 'approved';

    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT,
            self::STATUS_APPROVED,
        ];
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_DRAFT    => 'Draft (Internal)',
            self::STATUS_APPROVED => 'Dipublikasikan',
        ];
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    // ── Relationships ──
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(RundownItem::class)->orderBy('sort_order')->orderBy('start_time');
    }
}
