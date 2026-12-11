@props(['booking'])
<dl class="space-y-2 text-sm">
    <div class="flex justify-between"><dt class="text-ink/65">Sewa ({{ $booking->duration_days }} hari)</dt><dd class="font-semibold">{{ rp($booking->rental_subtotal) }}</dd></div>
    @if ($booking->discount)<div class="flex justify-between text-moss-700"><dt>Diskon voucher</dt><dd class="font-semibold">−{{ rp($booking->discount) }}</dd></div>@endif
    @if ($booking->delivery_fee)<div class="flex justify-between"><dt class="text-ink/65">Ongkir delivery</dt><dd class="font-semibold">{{ rp($booking->delivery_fee) }}</dd></div>@endif
    @if ($booking->return_pickup_fee)<div class="flex justify-between"><dt class="text-ink/65">Biaya pickup pengembalian</dt><dd class="font-semibold">{{ rp($booking->return_pickup_fee) }}</dd></div>@endif
    <div class="flex justify-between"><dt class="text-ink/65">Deposit</dt><dd class="font-semibold">{{ rp($booking->deposit_total) }}</dd></div>
    @if ($booking->penalty_amount)<div class="flex justify-between text-red-700"><dt>Denda keterlambatan</dt><dd class="font-semibold">{{ rp($booking->penalty_amount) }}</dd></div>@endif
    @if ($booking->damage_amount)<div class="flex justify-between text-red-700"><dt>Biaya kerusakan/kehilangan</dt><dd class="font-semibold">{{ rp($booking->damage_amount) }}</dd></div>@endif
    <div class="flex justify-between border-t border-black/10 pt-2 text-base"><dt class="font-bold">Total</dt><dd class="font-extrabold">{{ rp($booking->grandTotal()) }}</dd></div>
    <div class="flex justify-between"><dt class="text-ink/65">Sudah dibayar</dt><dd class="font-semibold">{{ rp($booking->paidTotal()) }}</dd></div>
    @if (($booking->deposit?->deducted ?? 0) > 0)<div class="flex justify-between"><dt class="text-ink/65">Dipotong dari deposit</dt><dd class="font-semibold">{{ rp($booking->deposit->deducted) }}</dd></div>@endif
    <div class="flex justify-between rounded-md px-3 py-2 {{ $booking->outstanding() ? 'bg-amber-50 text-amber-900' : 'bg-mist text-forest' }}"><dt class="font-semibold">Sisa tagihan</dt><dd class="font-extrabold">{{ rp($booking->outstanding()) }}</dd></div>
</dl>
