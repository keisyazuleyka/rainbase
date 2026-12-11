@extends('layouts.panel')
@section('title', 'Pelanggan')
@section('heading', 'Manajemen Pelanggan')
@section('content')
<form method="get" class="mb-4 flex gap-2"><input name="q" value="{{ request('q') }}" placeholder="Cari nama, email, atau HP…" class="input max-w-xs"><button class="btn-outline">Cari</button></form>
<div class="table-wrap"><table class="data-table"><thead><tr><th>Nama</th><th>Kontak</th><th>Kota</th><th>Total Booking</th><th>Total Sewa</th><th></th></tr></thead><tbody>
@forelse ($customers as $c)
    <tr><td class="font-semibold">{{ $c->name }}</td><td class="text-xs">{{ $c->phone }}<br>{{ $c->email }}</td><td>{{ $c->city ?? '-' }}</td><td>{{ $c->bookings_count }}</td><td class="font-semibold text-forest">{{ rp($c->bookings_sum_rental_subtotal) }}</td><td class="text-right"><a href="{{ route('staff.customers.show', $c) }}" class="btn-outline btn-sm">Profil &amp; Riwayat</a></td></tr>
@empty<tr><td colspan="6" class="py-10 text-center text-ink/55">Belum ada pelanggan.</td></tr>@endforelse
</tbody></table></div>
<div class="mt-4">{{ $customers->links() }}</div>
@endsection
