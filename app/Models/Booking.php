<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'booking_code',
        'customer_id',
        'package_id',
        'partner_name',
        'event_date',
        'event_time',
        'event_location',
        'guest_count',
        'package_name_snapshot',
        'package_price_snapshot',
        'total_amount',
        'notes',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'event_date'             => 'date',
            'event_time'             => 'datetime:H:i',
            'package_price_snapshot' => 'decimal:2',
            'total_amount'           => 'decimal:2',
            'reviewed_at'            => 'datetime',
            'guest_count'            => 'integer',
        ];
    }

    // ── Status Constants ──
    public const STATUS_PENDING     = 'pending';
    public const STATUS_CONFIRMED   = 'confirmed';
    public const STATUS_REJECTED    = 'rejected';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED   = 'completed';
    public const STATUS_CANCELLED   = 'cancelled';

    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_CONFIRMED,
            self::STATUS_REJECTED,
            self::STATUS_IN_PROGRESS,
            self::STATUS_COMPLETED,
            self::STATUS_CANCELLED,
        ];
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_PENDING     => 'Menunggu Verifikasi',
            self::STATUS_CONFIRMED   => 'Disetujui',
            self::STATUS_REJECTED    => 'Ditolak',
            self::STATUS_IN_PROGRESS => 'Berlangsung',
            self::STATUS_COMPLETED   => 'Selesai',
            self::STATUS_CANCELLED   => 'Dibatalkan',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? ucfirst($this->status);
    }

    /**
     * Allowed server-side transitions from current status.
     */
    public function allowedAdminTransitions(): array
    {
        return match ($this->status) {
            self::STATUS_PENDING   => [self::STATUS_CONFIRMED, self::STATUS_REJECTED, self::STATUS_CANCELLED],
            self::STATUS_CONFIRMED => [self::STATUS_CANCELLED],
            default                => [],
        };
    }

    public function canTransitionTo(string $targetStatus): bool
    {
        return in_array($targetStatus, $this->allowedAdminTransitions(), true);
    }

    public function canBeCancelledByCustomer(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isFinalStatus(): bool
    {
        return in_array($this->status, [
            self::STATUS_REJECTED,
            self::STATUS_COMPLETED,
            self::STATUS_CANCELLED,
        ], true);
    }

    // ── Relationships ──
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class)->withTrashed();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function bookingItems(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function event(): HasOne
    {
        return $this->hasOne(Event::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function testimonial(): HasOne
    {
        return $this->hasOne(Testimonial::class);
    }

    // ── Code Generator ──
    public static function generateBookingCode(): string
    {
        $prefix = 'STR';
        $date   = now()->format('Ymd');

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $suffix = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            $code   = "{$prefix}-{$date}-{$suffix}";

            if (! static::withTrashed()->where('booking_code', $code)->exists()) {
                return $code;
            }
        }

        // Fallback longer suffix if same-day 4-digit space becomes dense
        return sprintf('%s-%s-%s', $prefix, $date, strtoupper(substr(bin2hex(random_bytes(4)), 0, 6)));
    }
}
