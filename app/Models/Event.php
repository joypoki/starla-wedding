<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    protected $fillable = [
        'booking_id',
        'event_name',
        'bride_name',
        'groom_name',
        'start_date',
        'end_date',
        'venue',
        'description',
        'progress',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date'   => 'date',
            'progress'   => 'integer',
        ];
    }

    // ── Status Constants ──
    public const STATUS_PLANNING    = 'planning';
    public const STATUS_PREPARATION = 'preparation';
    public const STATUS_READY       = 'ready';
    public const STATUS_ONGOING     = 'ongoing';
    public const STATUS_COMPLETED   = 'completed';
    public const STATUS_CANCELLED   = 'cancelled';

    public static function statuses(): array
    {
        return [
            self::STATUS_PLANNING,
            self::STATUS_PREPARATION,
            self::STATUS_READY,
            self::STATUS_ONGOING,
            self::STATUS_COMPLETED,
            self::STATUS_CANCELLED,
        ];
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_PLANNING    => 'Perencanaan Awal',
            self::STATUS_PREPARATION => 'Persiapan Berjalan',
            self::STATUS_READY       => 'Siap Dilaksanakan',
            self::STATUS_ONGOING     => 'Sedang Berlangsung',
            self::STATUS_COMPLETED   => 'Selesai',
            self::STATUS_CANCELLED   => 'Dibatalkan',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? ucfirst($this->status);
    }

    /**
     * Valid event status transitions preventing completed/cancelled events
     * from reverting arbitrarily back to preparation states.
     */
    public function allowedTransitions(): array
    {
        return match ($this->status) {
            self::STATUS_PLANNING    => [self::STATUS_PREPARATION, self::STATUS_READY, self::STATUS_ONGOING, self::STATUS_CANCELLED],
            self::STATUS_PREPARATION => [self::STATUS_READY, self::STATUS_ONGOING, self::STATUS_COMPLETED, self::STATUS_CANCELLED],
            self::STATUS_READY       => [self::STATUS_PREPARATION, self::STATUS_ONGOING, self::STATUS_COMPLETED, self::STATUS_CANCELLED],
            self::STATUS_ONGOING     => [self::STATUS_COMPLETED, self::STATUS_CANCELLED],
            default                  => [],
        };
    }

    public function canTransitionTo(string $targetStatus): bool
    {
        return in_array($targetStatus, $this->allowedTransitions(), true);
    }

    public function isFinal(): bool
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED], true);
    }

    public function hasAssignedStaff(User $user): bool
    {
        if ($this->relationLoaded('staff')) {
            return $this->staff->contains('id', $user->id);
        }

        return $this->staff()->where('users.id', $user->id)->exists();
    }

    // ── Relationships ──
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function eventStaff(): HasMany
    {
        return $this->hasMany(EventStaff::class);
    }

    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'event_staff', 'event_id', 'staff_id')
            ->withPivot('assignment', 'assigned_at', 'status')
            ->withTimestamps();
    }

    public function eventVendors(): HasMany
    {
        return $this->hasMany(EventVendor::class);
    }

    public function vendors(): BelongsToMany
    {
        return $this->belongsToMany(Vendor::class, 'event_vendors')
            ->withPivot('service_description', 'agreed_price', 'status')
            ->withTimestamps();
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class)->orderByRaw("CASE WHEN due_date IS NULL THEN 1 ELSE 0 END")->orderBy('due_date')->orderBy('id');
    }

    public function timelines(): HasMany
    {
        return $this->hasMany(Timeline::class)->orderBy('start_at')->orderBy('id');
    }

    public function rundowns(): HasMany
    {
        return $this->hasMany(Rundown::class)->orderBy('id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(EventActivityLog::class)->orderByDesc('created_at')->orderByDesc('id');
    }
}
