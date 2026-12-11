@extends('layouts.panel')
@section('title', 'Pengelolaan Delivery')
@section('heading', 'Pengelolaan Delivery & Penjemputan')
@section('content')
@php
    $tabs = [
        'all' => 'Semua Tugas',
        'outbound' => 'Pengantaran ke Customer',
        'return_pickup' => 'Penjemputan Barang',
        'on_the_way' => 'Dalam Perjalanan',
        'delivered' => 'Selesai',
        'failed' => 'Gagal',
    ];
@endphp

<div class="mb-4 flex flex-wrap gap-1.5 border-b border-black/10 pb-3">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('staff.deliveries', ['tab' => $key] + request()->only('q')) }}"
           class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $tab === $key ? 'bg-forest text-white shadow-xs' : 'bg-white text-ink/70 hover:bg-mist hover:text-forest' }}">
            <span>{{ $label }}</span>
            <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $tab === $key ? 'bg-white/20 text-white' : 'bg-mist text-forest' }}">{{ $counts[$key] ?? 0 }}</span>
        </a>
    @endforeach
</div>

<form method="get" class="mb-5 flex flex-wrap gap-2">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <input name="q" value="{{ request('q') }}" placeholder="Cari kode booking, nama customer, alamat…" class="input max-w-sm bg-white">
    <button class="btn-primary">Cari</button>
    @if (request('q'))<a href="{{ route('staff.deliveries', ['tab' => $tab]) }}" class="btn-outline">Reset</a>@endif
</form>

<div class="space-y-3">
@forelse ($deliveries as $d)
    <div class="card p-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('staff.bookings.show', $d->booking) }}" class="font-bold text-forest hover:underline">{{ $d->booking->code }}</a>
                    <span class="badge bg-mist text-forest ring-forest/15">{{ $d->typeLabel() }}</span>
                    <x-status :status="$d->status" type="delivery" />
                    <x-status :status="$d->booking->payment_status" type="payment" />
                    <span class="text-xs text-ink/55">Booking: <b>{{ $d->booking->statusLabel() }}</b></span>
                </div>
                <p class="mt-1.5 text-sm font-semibold">{{ $d->booking->customer_name }} <span class="font-normal text-ink/60">· {{ $d->booking->customer_phone }}</span></p>
                <p class="mt-1 text-sm text-ink/75">{{ $d->address }}</p>
                <p class="mt-1 text-xs text-ink/55">
                    Jadwal: <b>{{ $d->scheduled_at->format('d M Y, H:i') }}</b>
                    · Jarak: <b>{{ number_format($d->distance_km, 1) }} km</b>
                    · Biaya: <b class="text-forest">{{ rp($d->fee) }}</b>
                </p>
            </div>

            <form method="post" action="{{ route('staff.deliveries.update', $d) }}" class="flex flex-wrap items-end gap-2">
                @csrf @method('PUT')
                <div>
                    <label class="label">Staff Bertugas</label>
                    <select name="staff_id" class="input py-1.5 pr-8 text-xs">
                        <option value="">Belum ditugaskan</option>
                        @foreach ($staffList as $st)
                            <option value="{{ $st->id }}" @selected($d->staff_id === $st->id)>{{ $st->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Status Delivery</label>
                    <select name="status" class="input py-1.5 pr-8 text-xs">
                        @foreach (\App\Models\Delivery::LABELS as $k => $l)
                            <option value="{{ $k }}" @selected($d->status === $k)>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Catatan Staff</label>
                    <input name="note" value="{{ $d->notes }}" placeholder="Catatan pengiriman" class="input py-1.5 text-xs">
                </div>
                <button class="btn-primary btn-sm">Simpan</button>
            </form>
        </div>

        @if ($d->histories->count())
            <div class="mt-3 border-t border-black/8 pt-2.5 text-xs text-ink/60">
                <span class="font-semibold text-ink">Riwayat:</span>
                @foreach ($d->histories->take(4) as $h)
                    <span class="mr-3">{{ \App\Models\Delivery::LABELS[$h->to_status] ?? $h->to_status }} ({{ $h->created_at->format('d M H:i') }})</span>
                @endforeach
            </div>
        @endif
    </div>
@empty
    <div class="card py-12 text-center text-sm text-ink/55">Tidak ada tugas pada kategori ini.</div>
@endforelse
</div>
<div class="mt-4">{{ $deliveries->links() }}</div>
@endsection
