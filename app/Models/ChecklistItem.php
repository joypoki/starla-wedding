<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistItem extends Model
{
    protected $fillable = [
        'event_id',
        'template_id',
        'category',
        'title',
        'description',
        'due_date',
        'priority',
        'assigned_to',
        'status',
        'notes',
        'is_customer_visible',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date'            => 'date',
            'completed_at'        => 'datetime',
            'is_customer_visible' => 'boolean',
        ];
    }

    // ── Status Constants ──
    public const STATUS_PENDING     = 'pending';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED   = 'completed';
    public const STATUS_BLOCKED     = 'blocked';

    // ── Priority & Category Helpers ──
    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_IN_PROGRESS,
            self::STATUS_COMPLETED,
            self::STATUS_BLOCKED,
        ];
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_PENDING     => 'Belum Dimulai',
            self::STATUS_IN_PROGRESS => 'Dikerjakan',
            self::STATUS_COMPLETED   => 'Selesai',
            self::STATUS_BLOCKED     => 'Terhambat',
        ];
    }

    public static function priorities(): array
    {
        return [
            'low'    => 'Rendah',
            'medium' => 'Sedang',
            'high'   => 'Tinggi',
        ];
    }

    public static function categories(): array
    {
        return [
            'Persiapan Awal',
            'Persiapan Vendor',
            'Menjelang Hari Pernikahan',
            'Hari Pernikahan',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? ucfirst($this->status);
    }

    // ── Relationships ──
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplate::class, 'template_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
