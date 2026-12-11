<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Delivery extends Model
{
    public const PENDING = 'pending';
    public const PREPARING = 'preparing';
    public const WAITING_DISPATCH = 'waiting_dispatch';
    public const ON_THE_WAY = 'on_the_way';
    public const DELIVERED = 'delivered';
    public const FAILED = 'failed';
    public const CANCELLED = 'cancelled';

    public const LABELS = [
        self::PENDING => 'Menunggu diproses',
        self::PREPARING => 'Barang disiapkan',
        self::WAITING_DISPATCH => 'Menunggu pengantaran',
        self::ON_THE_WAY => 'Dalam perjalanan',
        self::DELIVERED => 'Berhasil diantarkan',
        self::FAILED => 'Gagal diantarkan',
        self::CANCELLED => 'Dibatalkan',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'distance_km' => 'float', 'lat' => 'float', 'lng' => 'float'];
    }

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function staff(): BelongsTo { return $this->belongsTo(User::class, 'staff_id'); }
    public function histories(): HasMany { return $this->hasMany(DeliveryStatusHistory::class)->latest('id'); }

    public function statusLabel(): string { return self::LABELS[$this->status] ?? $this->status; }
    public function typeLabel(): string { return $this->type === 'return_pickup' ? 'Pickup Pengembalian' : 'Delivery Awal'; }
}
