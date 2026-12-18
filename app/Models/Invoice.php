<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = [
        'booking_id',
        'invoice_number',
        'total_amount',
        'due_date',
        'issued_at',
        'status',
        'cancelled_at',
        'cancellation_reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'due_date'     => 'date',
            'issued_at'    => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    // ── Status Constants ──
    public const STATUS_UNPAID    = 'unpaid';
    public const STATUS_PARTIAL   = 'partial';
    public const STATUS_PAID      = 'paid';
    public const STATUS_OVERDUE   = 'overdue';
    public const STATUS_CANCELLED = 'cancelled';

    public static function statuses(): array
    {
        return [
            self::STATUS_UNPAID,
            self::STATUS_PARTIAL,
            self::STATUS_PAID,
            self::STATUS_OVERDUE,
            self::STATUS_CANCELLED,
        ];
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_UNPAID    => 'Belum Dibayar',
            self::STATUS_PARTIAL   => 'Sebagian Dibayar',
            self::STATUS_PAID      => 'Lunas',
            self::STATUS_OVERDUE   => 'Jatuh Tempo',
            self::STATUS_CANCELLED => 'Dibatalkan',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? ucfirst($this->status);
    }

    // ── Relationships ──
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    // ── Financial Calculations (Exact Cents Integer Math, No Float) ──
    public static function toCents(string|int|float $amount): int
    {
        $normalized = number_format((float) $amount, 2, '.', '');
        [$whole, $frac] = explode('.', $normalized);
        $sign = str_starts_with($whole, '-') ? -1 : 1;
        $wholeAbs = ltrim($whole, '-+');

        return $sign * (((int) $wholeAbs * 100) + (int) $frac);
    }

    public static function fromCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $abs  = abs($cents);

        return sprintf('%s%d.%02d', $sign, intdiv($abs, 100), $abs % 100);
    }

    public function verifiedPaidCents(): int
    {
        if ($this->relationLoaded('payments')) {
            return $this->payments
                ->where('status', Payment::STATUS_VERIFIED)
                ->sum(fn (Payment $p) => self::toCents($p->amount));
        }

        return $this->payments()
            ->where('status', Payment::STATUS_VERIFIED)
            ->get(['amount'])
            ->sum(fn (Payment $p) => self::toCents($p->amount));
    }

    public function pendingPaidCents(): int
    {
        if ($this->relationLoaded('payments')) {
            return $this->payments
                ->where('status', Payment::STATUS_PENDING)
                ->sum(fn (Payment $p) => self::toCents($p->amount));
        }

        return $this->payments()
            ->where('status', Payment::STATUS_PENDING)
            ->get(['amount'])
            ->sum(fn (Payment $p) => self::toCents($p->amount));
    }

    public function verifiedPaidAmount(): string
    {
        return self::fromCents($this->verifiedPaidCents());
    }

    public function pendingAmount(): string
    {
        return self::fromCents($this->pendingPaidCents());
    }

    public function remainingCents(): int
    {
        return max(0, self::toCents($this->total_amount) - $this->verifiedPaidCents());
    }

    public function remainingAmount(): string
    {
        return self::fromCents($this->remainingCents());
    }

    /**
     * Maximum amount still eligible for new customer payment submission
     * (accounts for both verified and pending payments to prevent overpayment).
     */
    public function availableToSubmitCents(): int
    {
        return max(
            0,
            self::toCents($this->total_amount) - $this->verifiedPaidCents() - $this->pendingPaidCents()
        );
    }

    public function availableToSubmitAmount(): string
    {
        return self::fromCents($this->availableToSubmitCents());
    }

    public function isPayable(): bool
    {
        return $this->status !== self::STATUS_CANCELLED
            && $this->status !== self::STATUS_PAID
            && $this->availableToSubmitCents() > 0;
    }

    public function isOverdue(): bool
    {
        return $this->status !== self::STATUS_PAID
            && $this->status !== self::STATUS_CANCELLED
            && $this->due_date !== null
            && $this->due_date->isPast()
            && $this->remainingCents() > 0;
    }

    // ── Helper ──
    public static function generateInvoiceNumber(): string
    {
        $prefix = 'INV';
        $date   = now()->format('Ymd');

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $suffix = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            $code   = "{$prefix}-{$date}-{$suffix}";

            if (! static::where('invoice_number', $code)->exists()) {
                return $code;
            }
        }

        return sprintf('%s-%s-%s', $prefix, $date, strtoupper(substr(bin2hex(random_bytes(4)), 0, 6)));
    }
}
