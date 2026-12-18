<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Timeline extends Model
{
    protected $fillable = [
        'event_id',
        'assigned_to',
        'title',
        'description',
        'start_at',
        'end_at',
        'status',
        'is_customer_visible',
    ];

    protected function casts(): array
    {
        return [
            'start_at'            => 'datetime',
            'end_at'              => 'datetime',
            'is_customer_visible' => 'boolean',
        ];
    }

    // ── Constants ──
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_COMPLETED = 'completed';

    public static function statuses(): array
    {
        return [
            self::STATUS_SCHEDULED,
            self::STATUS_COMPLETED,
        ];
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_SCHEDULED => 'Terjadwal',
            self::STATUS_COMPLETED => 'Selesai',
        ];
    }

    public function isOverdue(): bool
    {
        return $this->status !== self::STATUS_COMPLETED
            && $this->start_at !== null
            && $this->start_at->isPast();
    }

    // ── Relationships ──
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
