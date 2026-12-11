@extends('layouts.panel')
@section('title', 'Dashboard Staff')
@section('heading', 'Dashboard Operasional')
@section('content')
<div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
    @foreach ([
        ['Pickup Hari Ini', $stats['pickups_today'], route('staff.pickups'), 'bg-white'],
        ['Return Hari Ini', $stats['returns_today'], route('staff.returns'), 'bg-white'],
        ['Perlu Disiapkan', $stats['to_prepare'], route('staff.bookings', ['status' => 'confirmed']), 'bg-white'],
        ['Menunggu Penyelesaian', $stats['pending_settle'], route('staff.bookings', ['status' => 'returned']), 'bg-white'],
        ['Terlambat', $stats['late'], route('staff.returns'), $stats['late'] ? 'bg-red-50 border-red-200' : 'bg-white'],
    ] as [$l, $v, $u, $bg])
        <a href="{{ $u }}" class="card {{ $bg }} p-4 transition hover:border-forest/30">
            <p class="text-xs text-ink/60">{{ $l }}</p>
            <p class="mt-1 text-2xl font-extrabold {{ $l === 'Terlambat' && $v ? 'text-red-700' : 'text-forest' }}">{{ $v }}</p>
        </a>
    @endforeach
</div>

@if ($lateReturns->count())
<div class="mt-6 rounded-lg border border-red-200 bg-red-50 p-4">
    <h2 class="flex items-center gap-2 text-sm font-bold text-red-800"><x-icon name="alert" class="size-4" /> Pengembalian Terlambat ({{ $lateReturns->count() }})</h2>
    <div class="mt-3 space-y-2">
        @foreach ($lateReturns as $b)
            @php($mins = \App\Services\PenaltyCalculator::lateMinutes($b->return_at, now()))
            <div class="flex flex-wrap items-center justify-between gap-2 rounded bg-white px-3.5 py-2.5 text-sm">
                <div><a href="{{ route('staff.bookings.show', $b) }}" class="font-bold text-forest hover:underline">{{ $b->code }}</a> · {{ $b->customer_name }} <span class="text-xs text-red-700">(terlambat {{ $mins }} mnt · estimasi denda {{ rp(\App\Services\PenaltyCalculator::forMinutes($mins)) }})</span></div>
                <a href="{{ route('staff.bookings.return', $b) }}" class="btn-primary btn-sm">Proses Return</a>
            </div>
        @endforeach
    </div>
</div>
@endif

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <section class="card p-5">
        <div class="mb-3 flex items-center justify-between"><h2 class="font-bold">Pickup Hari Ini</h2><a href="{{ route('staff.pickups') }}" class="text-xs font-semibold text-forest hover:underline">Semua →</a></div>
        @forelse ($todayPickups as $b)
            <div class="flex items-center justify-between gap-3 border-t border-black/5 py-3 text-sm">
                <div><a href="{{ route('staff.bookings.show', $b) }}" class="font-bold hover:text-forest">{{ $b->code }}</a> · {{ $b->customer_name }}<p class="text-xs text-ink/55">{{ $b->pickup_at->format('H:i') }} · {{ $b->fulfillment === 'delivery' ? 'Diantar' : 'Ambil lokasi' }}</p></div>
                <div class="flex items-center gap-2"><x-status :status="$b->status" />
                    @if($b->status === 'ready_for_pickup')<a href="{{ route('staff.bookings.pickup', $b) }}" class="btn-primary btn-sm">Serah Terima</a>
                    @else<form method="post" action="{{ route('staff.bookings.prepare', $b) }}">@csrf<button class="btn-outline btn-sm">Siapkan</button></form>@endif
                </div>
            </div>
        @empty<p class="py-6 text-center text-sm text-ink/55">Tidak ada jadwal pickup hari ini.</p>@endforelse
    </section>

    <section class="card p-5">
        <div class="mb-3 flex items-center justify-between"><h2 class="font-bold">Return Hari Ini &amp; Menunggu Inspeksi</h2><a href="{{ route('staff.returns') }}" class="text-xs font-semibold text-forest hover:underline">Semua →</a></div>
        @forelse ($todayReturns->merge($pendingInspections) as $b)
            <div class="flex items-center justify-between gap-3 border-t border-black/5 py-3 text-sm">
                <div><a href="{{ route('staff.bookings.show', $b) }}" class="font-bold hover:text-forest">{{ $b->code }}</a> · {{ $b->customer_name }}<p class="text-xs text-ink/55">Jadwal {{ $b->return_at->format('d M H:i') }}</p></div>
                <div class="flex items-center gap-2"><x-status :status="$b->status" />
                    @if($b->status === 'rented')<a href="{{ route('staff.bookings.return', $b) }}" class="btn-primary btn-sm">Return</a>
                    @else<a href="{{ route('staff.bookings.show', $b) }}" class="btn-moss btn-sm">Selesaikan</a>@endif
                </div>
            </div>
        @empty<p class="py-6 text-center text-sm text-ink/55">Tidak ada jadwal return hari ini.</p>@endforelse
    </section>

    <section class="card p-5">
        <h2 class="mb-3 font-bold">Jadwal Mendatang</h2>
        @forelse ($upcoming as $b)
            <a href="{{ route('staff.bookings.show', $b) }}" class="flex items-center justify-between gap-3 border-t border-black/5 py-2.5 text-sm hover:bg-mist-50">
                <span><b>{{ $b->code }}</b> · {{ $b->customer_name }} <span class="text-xs text-ink/55">({{ $b->pickup_at->format('d M H:i') }})</span></span>
                <x-status :status="$b->status" />
            </a>
        @empty<p class="py-6 text-center text-sm text-ink/55">Belum ada jadwal mendatang.</p>@endforelse
    </section>

    <section class="card p-5">
        <div class="mb-3 flex items-center justify-between"><h2 class="font-bold">Riwayat Transaksi Terakhir</h2><a href="{{ route('staff.payments') }}" class="text-xs font-semibold text-forest hover:underline">Semua →</a></div>
        @forelse ($offlinePayments as $p)
            <a href="{{ route('staff.payments.show', $p) }}" class="flex items-center justify-between gap-3 border-t border-black/5 py-2.5 text-sm hover:bg-mist-50">
                <div><b>{{ $p->booking->code }}</b> · {{ \App\Models\Booking::METHODS[$p->method] ?? $p->method }}<p class="text-xs text-ink/55">{{ $p->recorder?->name ?? 'Staff' }} · {{ $p->paid_at?->format('d M H:i') }}</p></div>
                <span class="font-bold text-forest">{{ rp($p->amount) }}</span>
            </a>
        @empty<p class="py-6 text-center text-sm text-ink/55">Belum ada riwayat transaksi.</p>@endforelse
    </section>
</div>
@endsection
