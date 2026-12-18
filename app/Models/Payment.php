<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'invoice_id',
        'submitted_by',
        'payment_code',
        'amount',
        'payment_method',
        'reference_number',
        'payment_date',
        'proof_image',
        'status',
        'verified_by',
        'verified_at',
        'rejection_reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount'       => 'decimal:2',
            'payment_date' => 'datetime',
            'verified_at'  => 'datetime',
        ];
    }

    // ── Status Constants ──
    public const STATUS_PENDING  = 'pending';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED = 'rejected';

    // ── Payment Methods ──
    public const METHOD_BANK_TRANSFER = 'bank_transfer';

    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_VERIFIED,
            self::STATUS_REJECTED,
        ];
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_PENDING  => 'Menunggu Verifikasi',
            self::STATUS_VERIFIED => 'Terverifikasi',
            self::STATUS_REJECTED => 'Ditolak',
        ];
    }

    public static function paymentMethods(): array
    {
        return [
            self::METHOD_BANK_TRANSFER => 'Transfer Bank Manual',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? ucfirst($this->status);
    }

    public function methodLabel(): string
    {
        return self::paymentMethods()[$this->payment_method] ?? ($this->payment_method ?: '—');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isVerified(): bool
    {
        return $this->status === self::STATUS_VERIFIED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    // ── Relationships ──
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // ── Helper ──
    public static function generatePaymentCode(): string
    {
        $prefix = 'PAY';
        $date   = now()->format('Ymd');

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $suffix = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            $code   = "{$prefix}-{$date}-{$suffix}";

            if (! static::where('payment_code', $code)->exists()) {
                return $code;
            }
        }

        return sprintf('%s-%s-%s', $prefix, $date, strtoupper(substr(bin2hex(random_bytes(4)), 0, 6)));
    }
}
