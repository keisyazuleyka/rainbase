@extends('layouts.panel')
@section('title', 'Pickup '.$booking->code)
@section('heading', 'Checklist Pickup · '.$booking->code)
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <p class="text-sm">Penyewa: <b>{{ $booking->customer_name }}</b> ({{ $booking->customer_phone }})</p>
    @if ($booking->outstanding() > 0)<span class="badge bg-red-50 text-red-700 ring-red-200">Sisa tagihan {{ rp($booking->outstanding()) }} - lunasi sebelum serah terima</span>@endif
</div>

<form method="post" action="{{ route('staff.bookings.pickup.store', $booking) }}" class="space-y-4">
    @csrf
    @foreach ($booking->checklists->where('stage', 'pickup') as $c)
        <div class="card grid gap-4 p-4 sm:grid-cols-4">
            <div><p class="font-mono text-xs font-bold text-forest">{{ $c->unit->code }}</p><p class="font-semibold">{{ $c->unit->product->name }}</p></div>
            <div><label class="label">Kondisi Awal</label><select name="rows[{{ $c->id }}][condition]" class="input">@foreach(['Sangat Baik', 'Baik', 'Layak Pakai'] as $opt)<option @selected($c->condition === $opt)>{{ $opt }}</option>@endforeach</select></div>
            <div><label class="label">Aksesori Disertakan</label><input name="rows[{{ $c->id }}][accessories]" class="input" placeholder="Contoh: pasak 10, frame 2, tas"></div>
            <div><label class="label">Catatan</label><input name="rows[{{ $c->id }}][notes]" class="input" placeholder="Opsional"></div>
        </div>
    @endforeach
    <div class="flex gap-3">
        <button class="btn-primary" @disabled($booking->outstanding() > 0)>Konfirmasi Serah Terima</button>
        <a href="{{ route('staff.bookings.show', $booking) }}" class="btn-outline">Kembali</a>
    </div>
</form>
@endsection
