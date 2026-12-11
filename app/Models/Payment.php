<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    public const PENDING = 'pending';
    public const PAID = 'paid';
    public const FAILED = 'failed';
    public const EXPIRED = 'expired';
    public const REFUNDED = 'refunded';

    public const STATUS_LABELS = [
        self::PENDING => 'Pending',
        self::PAID => 'Berhasil',
        self::FAILED => 'Gagal',
        self::EXPIRED => 'Expired',
        self::REFUNDED => 'Refund',
    ];

    public const KIND_LABELS = [
        'dp' => 'DP 50%',
        'settlement' => 'Pelunasan',
        'full' => 'Pembayaran Penuh',
        'penalty' => 'Denda Keterlambatan',
        'damage' => 'Biaya Kerusakan',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'verified_at' => 'datetime',
            'expires_at' => 'datetime',
            'gateway_payload' => 'array',
        ];
    }

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }
    public function verifier(): BelongsTo { return $this->belongsTo(User::class, 'verified_by'); }
    public function histories(): HasMany { return $this->hasMany(PaymentStatusHistory::class)->latest('id'); }
    public function transactions(): HasMany { return $this->hasMany(Transaction::class); }

    public function statusLabel(): string { return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status); }
    public function kindLabel(): string { return self::KIND_LABELS[$this->kind ?? 'full'] ?? 'Pembayaran'; }

    public function isExpired(): bool
    {
        return $this->status === self::EXPIRED || ($this->status === self::PENDING && $this->expires_at && now()->gt($this->expires_at));
    }
}
