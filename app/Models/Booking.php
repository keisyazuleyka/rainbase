<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    public const PENDING = 'pending';
    public const WAITING_PAYMENT = 'waiting_payment';
    public const CONFIRMED = 'confirmed';
    public const READY = 'ready_for_pickup';
    public const RENTED = 'rented';
    public const RETURNED = 'returned';
    public const COMPLETED = 'completed';
    public const CANCELLED = 'cancelled';
    public const EXPIRED = 'expired';

    public const LABELS = [
        self::PENDING => 'Pending',
        self::WAITING_PAYMENT => 'Menunggu Pembayaran',
        self::CONFIRMED => 'Dikonfirmasi',
        self::READY => 'Siap Diambil',
        self::RENTED => 'Disewa',
        self::RETURNED => 'Dikembalikan',
        self::COMPLETED => 'Selesai',
        self::CANCELLED => 'Dibatalkan',
        self::EXPIRED => 'Kedaluwarsa',
    ];

    /** Statuses that hold inventory for their rental period. */
    public const HOLDING = [self::PENDING, self::WAITING_PAYMENT, self::CONFIRMED, self::READY, self::RENTED];

    public const METHODS = [
        'qris' => 'QRIS',
        'virtual_account' => 'Virtual Account',
        'bank_transfer' => 'Transfer Bank Manual',
        'debit' => 'Kartu Debit',
        'cash' => 'Tunai di Lokasi',
    ];

    public const FULFILLMENT_LABELS = [
        'pickup' => 'Ambil Sendiri',
        'delivery' => 'Delivery Rainbase',
        'undecided' => 'Tentukan Nanti',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'pickup_at' => 'datetime',
            'return_at' => 'datetime',
            'actual_return_at' => 'datetime',
            'delivery_schedule' => 'datetime',
            'return_pickup_schedule' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function voucher(): BelongsTo { return $this->belongsTo(Voucher::class); }
    public function items(): HasMany { return $this->hasMany(BookingItem::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
    public function histories(): HasMany { return $this->hasMany(BookingStatusHistory::class)->latest('id'); }
    public function fulfillmentHistories(): HasMany { return $this->hasMany(BookingFulfillmentHistory::class)->latest('id'); }
    public function invoice(): HasOne { return $this->hasOne(Invoice::class); }
    public function deposit(): HasOne { return $this->hasOne(Deposit::class); }
    public function returnRecord(): HasOne { return $this->hasOne(RentalReturn::class); }
    public function checklists(): HasMany { return $this->hasMany(RentalChecklist::class); }
    public function transactions(): HasMany { return $this->hasMany(Transaction::class); }
    public function deliveries(): HasMany { return $this->hasMany(Delivery::class); }
    public function outboundDelivery(): HasOne { return $this->hasOne(Delivery::class)->where('type', 'outbound'); }
    public function returnPickup(): HasOne { return $this->hasOne(Delivery::class)->where('type', 'return_pickup'); }

    public function getRouteKeyName(): string { return 'code'; }

    public function statusLabel(): string { return self::LABELS[$this->status] ?? $this->status; }

    public function rentalNet(): int { return $this->rental_subtotal - $this->discount; }
    public function shippingTotal(): int { return $this->delivery_fee + $this->return_pickup_fee; }
    public function rentalTotal(): int { return $this->rentalNet() + $this->shippingTotal(); }
    public function extrasTotal(): int { return $this->penalty_amount + $this->damage_amount; }
    public function grandTotal(): int { return $this->rentalNet() + $this->shippingTotal() + $this->deposit_total + $this->extrasTotal(); }

    public function paidTotal(): int
    {
        return (int) ($this->relationLoaded('payments')
            ? $this->payments->where('status', 'paid')->sum('amount')
            : $this->payments()->where('status', 'paid')->sum('amount'));
    }

    public function outstanding(): int
    {
        $deducted = $this->deposit?->deducted ?? 0;
        return max(0, $this->grandTotal() - $this->paidTotal() - $deducted);
    }

    /** Amount that must be paid before the booking becomes Confirmed. */
    public function requiredToConfirm(): int
    {
        $base = $this->rentalTotal() + $this->deposit_total;
        return $this->payment_option === 'dp' ? (int) ceil($base / 2) : $base;
    }

    public function isOpen(): bool { return in_array($this->status, self::HOLDING, true); }

    public function isLate(): bool
    {
        return $this->status === self::RENTED && now()->gt($this->return_at);
    }

    public function lateMinutesNow(): int
    {
        return $this->isLate() ? \App\Services\PenaltyCalculator::lateMinutes($this->return_at, now()) : 0;
    }

    public function estimatedLatePenalty(): int
    {
        return $this->isLate() ? \App\Services\PenaltyCalculator::forMinutes($this->lateMinutesNow()) : 0;
    }

    public function overdueWaUrl(): string
    {
        $digits = preg_replace('/\D/', '', (string) $this->customer_phone);
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }
        $mins = $this->lateMinutesNow();
        $hours = max(1, (int) ceil($mins / 60));
        $fee = rp($this->estimatedLatePenalty());
        $msg = "Halo {$this->customer_name}, kami dari Rainbase Outdoor ingin mengingatkan bahwa jadwal pengembalian pesanan {$this->code} telah melewati batas waktu ({$this->return_at->format('d M Y H:i')}).\n\n"
            ."Keterlambatan saat ini: {$hours} jam (estimasi denda {$fee}).\n"
            ."Mohon segera mengembalikan perlengkapan atau konfirmasi melalui WhatsApp ini. Terima kasih.";

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($msg);
    }

    public function fulfillmentLabel(): string
    {
        return self::FULFILLMENT_LABELS[$this->fulfillment] ?? $this->fulfillment;
    }

    public function canChangeFulfillment(): bool
    {
        if (! in_array($this->status, [self::PENDING, self::WAITING_PAYMENT, self::CONFIRMED], true)) {
            return false;
        }
        $activeDelivery = $this->outboundDelivery()->whereIn('status', [Delivery::PREPARING, Delivery::WAITING_DISPATCH, Delivery::ON_THE_WAY, Delivery::DELIVERED])->exists();
        return ! $activeDelivery;
    }
}
