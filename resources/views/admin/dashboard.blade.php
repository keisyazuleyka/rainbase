@extends('layouts.panel')
@section('title', 'Dashboard Admin')
@section('heading', 'Dashboard Admin')
@section('content')
{{-- Primary KPI Row --}}
<div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
    @foreach ([
        ['Total Booking', $stats['bookings'], 'Semua transaksi', 'calendar'],
        ['Booking Aktif', $stats['active_bookings'], 'Confirmed s/d Rented', 'check'],
        ['Menunggu Bayar', $stats['waiting_payment'], 'Pending / Waiting Payment', 'clock'],
        ['Pendapatan Rental', rp($stats['rental_revenue']), 'Terpisah dari deposit', 'banknotes'],
        ['Terlambat Return', $stats['late_returns'], 'Melewati jadwal kembali', 'alert'],
    ] as [$l, $v, $sub, $ic])
        <div class="card flex items-start justify-between gap-3 p-4 {{ $l === 'Terlambat Return' && $v > 0 ? 'border-red-200 bg-red-50/70' : '' }}">
            <div class="min-w-0">
                <p class="text-xs font-medium text-ink/55">{{ $l }}</p>
                <p class="mt-1 tabular-nums text-xl font-extrabold {{ $l === 'Terlambat Return' && $v > 0 ? 'text-red-700' : 'text-forest' }}">{{ $v }}</p>
                <p class="mt-0.5 truncate text-[11px] text-ink/45">{{ $sub }}</p>
            </div>
            <span class="grid size-9 shrink-0 place-items-center rounded-md {{ $l === 'Terlambat Return' && $v > 0 ? 'bg-red-100 text-red-700' : 'bg-mist text-forest' }}"><x-icon :name="$ic" class="size-4" /></span>
        </div>
    @endforeach
</div>

{{-- Operational Status Row --}}
<div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-5">
    @foreach ([
        ['Unit Sedang Disewa', $stats['units_rented'].' unit'],
        ['Unit Tersedia', $stats['units_available'].' unit'],
        ['Delivery Hari Ini', $stats['deliveries_today'].' tugas'],
        ['Return Hari Ini', $stats['returns_today'].' jadwal'],
        ['Belum Pilih Pengambilan', $stats['undecided_count'].' booking'],
    ] as [$l, $v])
        <div class="card flex items-center justify-between px-4 py-3 text-sm">
            <span class="text-ink/65">{{ $l }}</span>
            <span class="font-extrabold text-forest">{{ $v }}</span>
        </div>
    @endforeach
</div>

{{-- Revenue Chart + Top Products --}}
@php
    $maxRev = max(1, $revTrend->max('value'));
    $stepX = $revTrend->count() > 1 ? 400 / ($revTrend->count() - 1) : 400;
    $pts = $revTrend->values()->map(fn ($r, $i) => round($i * $stepX + 30).','.(140 - round($r['value'] / $maxRev * 105)))->implode(' ');
@endphp
<div class="mt-5 grid gap-5 lg:grid-cols-3">
    <section class="card p-5 lg:col-span-2">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div><h2 class="font-bold">Grafik Pendapatan Rental</h2><p class="text-xs text-ink/55">Pendapatan sewa, denda &amp; kerusakan (di luar deposit)</p></div>
            <div class="flex items-center gap-1 rounded-md border border-black/10 p-0.5 text-xs">
                <a href="{{ route('admin.dashboard', ['chart' => '6m']) }}" class="rounded px-2.5 py-1 font-semibold {{ request('chart', '6m') === '6m' ? 'bg-forest text-white' : 'text-ink/60 hover:bg-mist' }}">6 Bulan</a>
                <a href="{{ route('admin.dashboard', ['chart' => '12m']) }}" class="rounded px-2.5 py-1 font-semibold {{ request('chart') === '12m' ? 'bg-forest text-white' : 'text-ink/60 hover:bg-mist' }}">12 Bulan</a>
            </div>
        </div>
        <svg viewBox="0 0 460 170" class="w-full overflow-visible">
            <line x1="20" y1="140" x2="440" y2="140" stroke="#e5e7eb" stroke-width="1"/>
            <line x1="20" y1="88" x2="440" y2="88" stroke="#f3f4f6" stroke-dasharray="4" stroke-width="1"/>
            <line x1="20" y1="35" x2="440" y2="35" stroke="#f3f4f6" stroke-dasharray="4" stroke-width="1"/>
            <polyline fill="none" stroke="#253D32" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" points="{{ $pts }}"/>
            @foreach ($revTrend->values() as $i => $r)
                @php($x = round($i * $stepX + 30)) @php($y = 140 - round($r['value'] / $maxRev * 105))
                <circle cx="{{ $x }}" cy="{{ $y }}" r="4" fill="#253D32" stroke="#fff" stroke-width="2"/>
                <text x="{{ $x }}" y="160" text-anchor="middle" class="fill-ink/55 text-[10px]">{{ $r['label'] }}</text>
                @if($revTrend->count() <= 7 || $i % 2 === 0)
                    <text x="{{ $x }}" y="{{ $y - 9 }}" text-anchor="middle" class="fill-forest text-[9.5px] font-bold">{{ $r['value'] >= 1000000 ? number_format($r['value']/1000000, 1).'jt' : number_format($r['value']/1000, 0).'rb' }}</text>
                @endif
            @endforeach
        </svg>
    </section>

    <section class="card p-5">
        <div class="mb-4 flex items-center justify-between"><h2 class="font-bold">Produk Terlaris</h2><a href="{{ route('admin.analytics') }}" class="text-xs font-semibold text-forest hover:underline">Analitik →</a></div>
        <div class="space-y-3">
            @foreach ($topProducts as $p)
                <div class="flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <img src="{{ $p->mainImage() }}" alt="" class="size-10 shrink-0 rounded bg-mist-50 p-1 object-contain">
                        <div class="min-w-0"><p class="truncate text-sm font-semibold">{{ $p->name }}</p><p class="text-xs text-ink/55">{{ rp($p->price_per_day) }}/hari</p></div>
                    </div>
                    <span class="badge bg-mist text-forest ring-forest/15">{{ $p->rent_count }}×</span>
                </div>
            @endforeach
        </div>
    </section>
</div>

{{-- Alerts & Schedules --}}
<div class="mt-5 grid gap-5 lg:grid-cols-2">
    <section class="card p-5">
        <div class="mb-3 flex items-center justify-between"><h2 class="font-bold">Booking Terbaru</h2><a href="{{ route('staff.bookings') }}" class="text-xs font-semibold text-forest hover:underline">Semua →</a></div>
        <div class="divide-y divide-black/5 text-sm">
            @forelse ($recentBookings as $b)
                <a href="{{ route('staff.bookings.show', $b) }}" class="flex items-center justify-between gap-2 py-2.5 hover:bg-mist-50">
                    <div><span class="font-bold text-forest">{{ $b->code }}</span> · {{ $b->customer_name }}<p class="text-xs text-ink/55">{{ $b->pickup_at->format('d M') }} – {{ $b->return_at->format('d M Y') }}</p></div>
                    <div class="flex items-center gap-1.5"><x-status :status="$b->payment_status" /><x-status :status="$b->status" /></div>
                </a>
            @empty<p class="py-6 text-center text-ink/55">Belum ada booking.</p>@endforelse
        </div>
    </section>

    <section class="card p-5">
        <div class="mb-3 flex items-center justify-between"><h2 class="font-bold">Jadwal Delivery &amp; Penjemputan</h2><a href="{{ route('staff.deliveries') }}" class="text-xs font-semibold text-forest hover:underline">Kelola →</a></div>
        <div class="divide-y divide-black/5 text-sm">
            @forelse ($upcomingDeliveries as $d)
                <div class="flex items-center justify-between gap-2 py-2.5">
                    <div><span class="font-bold">{{ $d->booking->code }}</span> · {{ $d->typeLabel() }}<p class="text-xs text-ink/55">{{ $d->scheduled_at->format('d M H:i') }} · {{ number_format($d->distance_km, 1) }} km</p></div>
                    <x-status :status="$d->status" />
                </div>
            @empty<p class="py-6 text-center text-ink/55">Tidak ada jadwal delivery aktif.</p>@endforelse
        </div>
    </section>

    <section class="card p-5">
        <div class="mb-3 flex items-center justify-between"><h2 class="font-bold">Low Stock Alert &amp; Maintenance</h2><a href="{{ route('admin.maintenance') }}" class="text-xs font-semibold text-forest hover:underline">Maintenance →</a></div>
        <div class="space-y-2.5 text-sm">
            @forelse ($lowStock as $lp)
                <div class="flex items-center justify-between rounded-md border border-amber-200 bg-amber-50/70 px-3 py-2">
                    <span class="font-semibold text-amber-900">{{ $lp->name }}</span>
                    <span class="text-xs font-bold text-amber-800">Tersisa {{ $lp->avail_now }} unit</span>
                </div>
            @empty
                <p class="text-xs text-moss-700">✓ Semua produk memiliki stok aman.</p>
            @endforelse
            @foreach ($maintenanceAlerts as $m)
                <div class="flex items-center justify-between rounded-md border border-black/8 bg-mist-50 px-3 py-2 text-xs">
                    <span><b class="font-mono text-forest">{{ $m->unit->code }}</b> · {{ $m->reason }}</span>
                    <x-status :status="$m->status" />
                </div>
            @endforeach
        </div>
    </section>

    <section class="card p-5">
        <h2 class="mb-3 font-bold">Aktivitas Operasional Terakhir</h2>
        <div class="divide-y divide-black/5 text-xs">
            @forelse ($recentActivities as $a)
                <div class="py-2.5">
                    <p class="font-semibold text-ink">{{ \App\Models\Booking::LABELS[$a->to_status] ?? $a->to_status }} <span class="font-normal text-ink/50">· {{ $a->created_at->diffForHumans() }}</span></p>
                    <p class="text-ink/60">{{ $a->note }} @if($a->user)({{ $a->user->name }})@endif</p>
                </div>
            @empty<p class="py-6 text-center text-ink/55">Belum ada aktivitas.</p>@endforelse
        </div>
    </section>
</div>
@endsection
