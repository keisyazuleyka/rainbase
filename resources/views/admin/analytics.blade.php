@extends('layouts.panel')
@section('title', 'Analitik Lanjutan')
@section('heading', 'Analitik Bisnis & Inventori')
@section('content')
@php
    $revDiff = $prevMonth && $prevMonth['revenue'] > 0 ? round(($thisMonth['revenue'] - $prevMonth['revenue']) / $prevMonth['revenue'] * 100, 1) : 0;
@endphp
<div class="grid gap-3 sm:grid-cols-4">
    <div class="card p-4"><p class="text-xs text-ink/55">Pendapatan Bulan Ini</p><p class="mt-1 text-xl font-extrabold text-forest">{{ rp($thisMonth['revenue']) }}</p><p class="mt-0.5 text-xs {{ $revDiff >= 0 ? 'text-moss-700' : 'text-red-600' }}">{{ $revDiff >= 0 ? '+' : '' }}{{ $revDiff }}% vs bulan lalu</p></div>
    <div class="card p-4"><p class="text-xs text-ink/55">Booking Bulan Ini</p><p class="mt-1 text-xl font-extrabold text-forest">{{ $thisMonth['bookings'] }}</p><p class="mt-0.5 text-xs text-ink/50">Bulan lalu: {{ $prevMonth['bookings'] ?? 0 }}</p></div>
    <div class="card p-4"><p class="text-xs text-ink/55">Pelanggan Repeat</p><p class="mt-1 text-xl font-extrabold text-forest">{{ $customerStats['repeat'] }} / {{ $customerStats['total'] }}</p><p class="mt-0.5 text-xs text-ink/50">≥ 2 kali sewa</p></div>
    <div class="card p-4"><p class="text-xs text-ink/55">Rata-rata Nilai Sewa</p><p class="mt-1 text-xl font-extrabold text-forest">{{ rp($customerStats['avg_value']) }}</p><p class="mt-0.5 text-xs text-ink/50">Di luar deposit</p></div>
</div>

<div class="mt-6 grid gap-5 lg:grid-cols-3">
    <section class="card p-5 lg:col-span-2">
        <h2 class="mb-4 font-bold">Perbandingan Bulanan (12 Bulan)</h2>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Bulan</th><th class="text-right">Jumlah Booking</th><th class="text-right">Pendapatan</th></tr></thead><tbody>
        @foreach ($monthly as $m)
            <tr><td class="font-medium">{{ $m['label'] }}</td><td class="text-right">{{ $m['bookings'] }}</td><td class="text-right font-semibold text-forest">{{ rp($m['revenue']) }}</td></tr>
        @endforeach
        </tbody></table></div>
    </section>

    <div class="space-y-5">
        <section class="card p-5">
            <h2 class="mb-3 font-bold">Utilisasi Unit Inventori</h2>
            <div class="space-y-2 text-sm">
                @foreach (['available' => 'Tersedia', 'reserved' => 'Direservasi', 'rented' => 'Sedang Disewa', 'maintenance' => 'Maintenance', 'damaged' => 'Rusak', 'lost' => 'Hilang'] as $k => $l)
                    <div class="flex justify-between"><span>{{ $l }}</span><span class="font-bold">{{ $unitBreakdown[$k] ?? 0 }} unit</span></div>
                @endforeach
            </div>
        </section>
        <section class="card p-5">
            <h2 class="mb-3 font-bold">Popularitas Produk</h2>
            <div class="space-y-2 text-sm">
                @foreach ($topProducts as $p)
                    <div class="flex justify-between"><span class="truncate pr-2">{{ $p->name }}</span><span class="font-semibold text-forest">{{ $p->rent_count }}× ({{ $p->units_count }} unit)</span></div>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection
