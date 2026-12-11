<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];
    }

    /** Returns an error message, or null when the voucher can be applied to this rental subtotal. */
    public function validationError(int $subtotal): ?string
    {
        if (! $this->is_active) return 'Voucher tidak aktif.';
        if ($this->starts_at && now()->lt($this->starts_at)) return 'Voucher belum berlaku.';
        if ($this->ends_at && now()->gt($this->ends_at)) return 'Voucher sudah kedaluwarsa.';
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) return 'Kuota voucher sudah habis.';
        if ($subtotal < $this->min_transaction) return 'Minimal transaksi sewa Rp'.number_format($this->min_transaction, 0, ',', '.').'.';
        return null;
    }

    public function discountFor(int $subtotal): int
    {
        $d = $this->type === 'percent' ? (int) floor($subtotal * $this->value / 100) : $this->value;
        if ($this->type === 'percent' && $this->max_discount) $d = min($d, $this->max_discount);
        return min($d, $subtotal);
    }
}
