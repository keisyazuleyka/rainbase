@extends('layouts.panel')
@section('title', 'Daftar Booking')
@section('heading', 'Manajemen Booking')
@section('content')
<form method="get" class="mb-4 flex flex-wrap gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="Cari kode booking, nama, atau HP…" class="input max-w-xs">
    <select name="status" class="input w-auto pr-8"><option value="">Semua status</option>@foreach (\App\Models\Booking::LABELS as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
    <button class="btn-primary">Filter</button>
    @if(request()->query())<a href="{{ route('staff.bookings') }}" class="btn-outline">Reset</a>@endif
</form>

<div class="table-wrap"><table class="data-table">
    <thead><tr><th>Kode</th><th>Pelanggan</th><th>Jadwal</th><th>Total</th><th>Pembayaran</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($bookings as $b)
        <tr>
            <td class="font-bold text-forest"><a href="{{ route('staff.bookings.show', $b) }}" class="hover:underline">{{ $b->code }}</a></td>
            <td><a href="{{ route('staff.customers.show', $b->user) }}" class="font-medium hover:underline">{{ $b->customer_name }}</a><p class="text-xs text-ink/55">{{ $b->customer_phone }}</p></td>
            <td class="whitespace-nowrap text-xs">{{ $b->pickup_at->format('d M H:i') }} → {{ $b->return_at->format('d M Y H:i') }}</td>
            <td class="font-semibold">{{ rp($b->grandTotal()) }}</td>
            <td><x-status :status="$b->payment_status" /></td>
            <td><x-status :status="$b->status" /></td>
            <td class="text-right"><a href="{{ route('staff.bookings.show', $b) }}" class="btn-outline btn-sm">Kelola</a></td>
        </tr>
    @empty<tr><td colspan="7" class="py-10 text-center text-ink/55">Tidak ada booking.</td></tr>@endforelse
    </tbody>
</table></div>
<div class="mt-4">{{ $bookings->links() }}</div>
@endsection
