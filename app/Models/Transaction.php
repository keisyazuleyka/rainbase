<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    public const TYPE_LABELS = [
        'rental' => 'Pendapatan Sewa',
        'dp' => 'DP 50%',
        'settlement' => 'Pelunasan',
        'full' => 'Pembayaran Penuh',
        'deposit_in' => 'Deposit Diterima',
        'deposit_refund' => 'Deposit Dikembalikan',
        'deposit_deduction' => 'Potongan Deposit',
        'penalty' => 'Denda Keterlambatan',
        'damage' => 'Biaya Kerusakan',
        'delivery' => 'Biaya Delivery',
        'return_pickup' => 'Biaya Pickup Return',
        'maintenance' => 'Biaya Maintenance',
        'refund' => 'Refund',
    ];

    protected $guarded = [];

    protected function casts(): array { return ['occurred_at' => 'datetime']; }

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function payment(): BelongsTo { return $this->belongsTo(Payment::class); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }

    public function label(): string
    {
        return self::TYPE_LABELS[$this->kind ?? $this->type] ?? ucfirst($this->type);
    }
}
