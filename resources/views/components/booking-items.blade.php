@props(['booking'])
<div class="table-wrap"><table class="data-table">
    <thead><tr><th>Perlengkapan</th><th class="text-right">Harga/hari</th><th class="text-right">Jml</th><th class="text-right">Subtotal</th></tr></thead>
    <tbody>
    @foreach ($booking->items as $i)
        @if ($i->product_id === null || $i->package_id === null || $i->unit_price > 0)
            <tr><td class="font-medium">{{ $i->name }} @if($i->size)<span class="badge ml-1 bg-mist text-forest ring-forest/15">Ukuran {{ $i->size }}</span>@endif @if($i->package_id && $i->product_id === null)<span class="badge bg-mist text-forest ring-forest/15">Paket</span>@endif</td><td class="text-right">{{ rp($i->unit_price) }}</td><td class="text-right">{{ $i->quantity }}</td><td class="text-right font-semibold">{{ rp($i->lineTotal($booking->duration_days)) }}</td></tr>
        @else
            <tr class="text-ink/55"><td class="pl-8 text-xs">↳ {{ $i->name }}</td><td class="text-right text-xs">termasuk paket</td><td class="text-right text-xs">{{ $i->quantity }}</td><td></td></tr>
        @endif
    @endforeach
    </tbody></table></div>
