@extends('layouts.panel')
@section('title', 'Unit '.$unit->code)
@section('heading', 'Detail Unit · '.$unit->code)
@section('content')
<a href="{{ route('admin.inventory') }}" class="text-sm text-ink/60 hover:text-forest">← Daftar inventori</a>
<div class="card mt-3 grid gap-4 p-5 sm:grid-cols-4">
    <div><p class="text-xs text-ink/55">Kode Unit</p><p class="font-mono font-bold text-forest">{{ $unit->code }}</p></div>
    <div><p class="text-xs text-ink/55">Produk</p><p class="font-semibold">{{ $unit->product->name }}</p></div>
    <div><p class="text-xs text-ink/55">Kondisi</p><p>{{ $unit->condition }}</p></div>
    <div><p class="text-xs text-ink/55">Status</p><x-status :status="$unit->status" /></div>
</div>

<div class="mt-6 grid gap-5 lg:grid-cols-2">
    <section class="card p-5"><h2 class="mb-3 font-bold">Riwayat Sewa</h2>
        <div class="space-y-2 text-sm">@forelse ($unit->checklists as $c)
            <div class="flex justify-between border-t border-black/5 pt-2"><span><a href="{{ route('staff.bookings.show', $c->booking) }}" class="font-semibold text-forest hover:underline">{{ $c->booking->code }}</a> ({{ $c->stage }})</span><span class="text-xs text-ink/55">{{ $c->condition }} · {{ $c->created_at->format('d M Y') }}</span></div>
        @empty<p class="text-ink/55">Belum pernah disewa.</p>@endforelse</div>
    </section>
    <section class="card p-5"><h2 class="mb-3 font-bold">Riwayat Maintenance &amp; Kerusakan</h2>
        <div class="space-y-2 text-sm">@forelse ($unit->maintenances as $m)
            <div class="flex justify-between border-t border-black/5 pt-2"><span>{{ $m->reason }} ({{ rp($m->cost) }})</span><x-status :status="$m->status" /></div>
        @empty<p class="text-ink/55">Belum ada riwayat maintenance.</p>@endforelse</div>
    </section>
</div>
@endsection
