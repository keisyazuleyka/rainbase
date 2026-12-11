@props(['summary', 'fulfillment' => 'pickup', 'dp' => false])
@php
    $rental = $summary['subtotal'] - $summary['discount'];
    $fee = $summary['delivery_fee'] ?? 0;
    $total = $rental + $fee + $summary['deposit'];
@endphp
<dl class="space-y-2 text-sm">
    <div class="flex justify-between"><dt class="text-ink/65">Sewa ({{ $summary['days'] }} hari)</dt><dd class="font-semibold">{{ rp($summary['subtotal']) }}</dd></div>
    @if ($summary['discount'])<div class="flex justify-between text-moss-700"><dt>Diskon voucher</dt><dd class="font-semibold">−{{ rp($summary['discount']) }}</dd></div>@endif
    @if ($fee)<div class="flex justify-between"><dt class="text-ink/65">Ongkir antar</dt><dd class="font-semibold">{{ rp($fee) }}</dd></div>@endif
    <div class="flex justify-between"><dt class="text-ink/65">Deposit <span class="text-xs">(dikembalikan)</span></dt><dd class="font-semibold">{{ rp($summary['deposit']) }}</dd></div>
    <div class="flex justify-between border-t border-black/10 pt-3 text-base"><dt class="font-bold">Total</dt><dd class="font-extrabold text-forest">{{ rp($total) }}</dd></div>
    @if ($dp)<div class="flex justify-between text-xs text-ink/60"><dt>DP 50%</dt><dd>{{ rp((int) ceil(($rental + $fee + $summary['deposit']) / 2)) }}</dd></div>@endif
</dl>
