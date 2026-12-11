@extends('layouts.panel')
@section('title', $user->name)
@section('heading', 'Profil Pelanggan')
@section('content')
<div class="card mb-6 grid gap-4 p-5 sm:grid-cols-4">
    <div><p class="text-xs text-ink/55">Nama</p><p class="font-bold">{{ $user->name }}</p></div>
    <div><p class="text-xs text-ink/55">WhatsApp / Email</p><p class="text-sm">{{ $user->phone }}<br>{{ $user->email }}</p></div>
    <div><p class="text-xs text-ink/55">Alamat</p><p class="text-sm">{{ $user->address ?? '-' }} {{ $user->city }}</p></div>
    <div><p class="text-xs text-ink/55">Total Sewa</p><p class="font-extrabold text-forest">{{ rp($totalSpent) }}</p></div>
</div>
<div class="table-wrap"><table class="data-table"><thead><tr><th>Kode</th><th>Jadwal</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
@forelse ($bookings as $b)
    <tr><td class="font-bold">{{ $b->code }}</td><td class="text-xs">{{ $b->pickup_at->format('d M Y') }} – {{ $b->return_at->format('d M Y') }}</td><td>{{ rp($b->grandTotal()) }}</td><td><x-status :status="$b->status" /></td><td class="text-right"><a href="{{ route('staff.bookings.show', $b) }}" class="btn-outline btn-sm">Detail</a></td></tr>
@empty<tr><td colspan="5" class="py-8 text-center text-ink/55">Belum ada booking.</td></tr>@endforelse
</tbody></table></div>
<div class="mt-4">{{ $bookings->links() }}</div>
@endsection
