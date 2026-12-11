@extends('layouts.panel')
@section('title', 'Jadwal Pickup')
@section('heading', 'Jadwal Pengambilan (Pickup)')
@section('content')
<div class="table-wrap"><table class="data-table"><thead><tr><th>Kode</th><th>Pelanggan</th><th>Jadwal Ambil</th><th>Metode</th><th>Sisa Tagihan</th><th>Status</th><th></th></tr></thead><tbody>
@forelse ($bookings as $b)
    <tr><td class="font-bold text-forest"><a href="{{ route('staff.bookings.show', $b) }}" class="hover:underline">{{ $b->code }}</a></td><td>{{ $b->customer_name }}<p class="text-xs text-ink/55">{{ $b->customer_phone }}</p></td><td>{{ $b->pickup_at->format('d M Y, H:i') }}</td><td>{{ $b->fulfillment === 'delivery' ? 'Diantar' : 'Ambil lokasi' }}</td><td class="font-semibold">{{ rp($b->outstanding()) }}</td><td><x-status :status="$b->status" /></td>
    <td class="text-right">@if($b->status === 'confirmed')<form method="post" action="{{ route('staff.bookings.prepare', $b) }}">@csrf<button class="btn-outline btn-sm">Siapkan</button></form>@else<a href="{{ route('staff.bookings.pickup', $b) }}" class="btn-primary btn-sm">Serah Terima</a>@endif</td></tr>
@empty<tr><td colspan="7" class="py-10 text-center text-ink/55">Tidak ada jadwal pickup.</td></tr>@endforelse
</tbody></table></div>
<div class="mt-4">{{ $bookings->links() }}</div>
@endsection
