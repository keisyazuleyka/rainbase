@extends('layouts.account')
@section('title', 'Dashboard')
@section('account')
<h1 class="text-2xl font-extrabold">Halo, {{ \Illuminate\Support\Str::words(auth()->user()->name, 1, '') }}!</h1>
<p class="mt-1 text-sm text-ink/60">Selamat datang kembali di Rainbase Outdoor.</p>

<div class="mt-6 grid grid-cols-3 gap-3">
    @foreach ([['Total booking', $stats['total']], ['Selesai', $stats['completed']], ['Tagihan aktif', rp($stats['due'])]] as [$l, $v])
        <div class="panel !p-4"><p class="text-xs text-ink/55">{{ $l }}</p><p class="mt-1 text-lg font-extrabold text-forest sm:text-xl">{{ $v }}</p></div>
    @endforeach
</div>

<h2 class="mb-3 mt-8 font-bold">Booking Aktif</h2>
@forelse ($active as $b)
    <div class="card mb-3 p-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div><a href="{{ route('account.bookings.show', $b) }}" class="font-bold text-forest hover:underline">{{ $b->code }}</a>
                <p class="mt-0.5 text-xs text-ink/60">{{ $b->pickup_at->format('d M H:i') }} – {{ $b->return_at->format('d M Y H:i') }}</p></div>
            <x-status :status="$b->status" />
        </div>
        <p class="mt-2 text-sm text-ink/70">{{ $b->items->where('unit_price', '>', 0)->pluck('name')->take(3)->implode(', ') ?: $b->items->pluck('name')->take(3)->implode(', ') }}</p>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm">Sisa tagihan <b>{{ rp($b->outstanding()) }}</b></p>
            <div class="flex gap-2">
                @if (in_array($b->status, ['pending', 'waiting_payment']) && $b->payment_method !== 'cash')<form method="post" action="{{ route('account.bookings.pay', $b) }}">@csrf<button class="btn-primary btn-sm">Bayar Sekarang</button></form>@endif
                <a href="{{ route('account.bookings.show', $b) }}" class="btn-outline btn-sm">Lihat Detail</a>
            </div>
        </div>
        @if ($b->isLate())
            <div class="mt-2 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-800">
                <b>Peringatan Keterlambatan:</b> Jadwal kembali ({{ $b->return_at->format('d M Y H:i') }}) sudah terlewat. Estimasi denda <b>{{ rp($b->estimatedLatePenalty()) }}</b> (Rp10.000/jam). Pengingat dikirim ke WhatsApp <b>{{ $b->customer_phone }}</b>.
            </div>
        @endif
        @if ($b->expires_at && in_array($b->status, ['pending', 'waiting_payment']))<p class="mt-2 text-xs text-amber-800">Bayar sebelum {{ $b->expires_at->format('d M H:i') }}</p>@endif
    </div>
@empty
    <div class="panel text-center text-sm"><p>Tidak ada booking aktif.</p><a href="{{ route('catalog') }}" class="btn-primary btn-sm mt-3">Mulai Sewa</a></div>
@endforelse

<div class="mt-8 flex items-center justify-between"><h2 class="font-bold">Riwayat Terbaru</h2><a href="{{ route('account.bookings') }}" class="text-sm font-semibold text-forest hover:underline">Semua →</a></div>
<div class="mt-3 divide-y divide-black/5 rounded-lg border border-black/8 bg-white">
    @forelse ($recent as $b)<a href="{{ route('account.bookings.show', $b) }}" class="flex items-center justify-between gap-3 px-4 py-3 text-sm hover:bg-mist-50"><span><b>{{ $b->code }}</b> <span class="text-ink/55">· {{ $b->pickup_at->format('d M Y') }}</span></span><x-status :status="$b->status" /></a>
    @empty<p class="p-4 text-sm text-ink/55">Belum ada riwayat.</p>@endforelse
</div>
@endsection
