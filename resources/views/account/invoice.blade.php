@extends('layouts.app')
@section('title', 'Invoice '.$booking->code)
@section('content')
<div class="container-page max-w-4xl py-8">
    <div class="mb-4 flex items-center justify-between print:hidden">
        <a href="{{ auth()->user()->isCustomer() ? route('account.bookings.show', $booking) : route('staff.bookings.show', $booking) }}" class="text-sm text-ink/60 hover:text-forest">← Kembali</a>
        <button onclick="window.print()" class="btn-primary btn-sm"><x-icon name="download" class="size-4" /> Cetak / Simpan PDF</button>
    </div>
    <article class="card p-6 sm:p-10">
        <header class="flex flex-wrap items-start justify-between gap-5 border-b border-black/10 pb-6">
            <div><x-logo :light="false" size="h-10" /><p class="mt-3 max-w-xs text-xs text-ink/60">{{ setting('address') }}<br>{{ setting('business_phone') }} · {{ setting('business_email') }}</p></div>
            <div class="text-right"><h1 class="text-2xl font-extrabold text-forest">INVOICE</h1><p class="mt-1 text-sm font-semibold">{{ $booking->invoice?->number ?? 'INV-'.substr($booking->code, 3) }}</p><p class="text-xs text-ink/55">Diterbitkan {{ ($booking->invoice?->issued_at ?? $booking->created_at)->format('d M Y') }}</p></div>
        </header>
        <section class="grid gap-6 border-b border-black/10 py-6 text-sm sm:grid-cols-3">
            <div><p class="text-xs font-semibold uppercase text-ink/50">Penyewa</p><p class="mt-1 font-semibold">{{ $booking->customer_name }}</p><p class="text-ink/70">{{ $booking->customer_phone }}<br>{{ $booking->customer_email }}<br>{{ $booking->customer_address }}</p></div>
            <div><p class="text-xs font-semibold uppercase text-ink/50">Booking</p><p class="mt-1 font-semibold">{{ $booking->code }}</p><p class="text-ink/70">Ambil: {{ $booking->pickup_at->format('d M Y H:i') }}<br>Kembali: {{ $booking->return_at->format('d M Y H:i') }}<br>Durasi: {{ $booking->duration_days }} hari</p></div>
            <div><p class="text-xs font-semibold uppercase text-ink/50">Status</p><div class="mt-1 flex flex-wrap gap-1.5"><x-status :status="$booking->status" /><x-status :status="$booking->payment_status" /></div><p class="mt-2 text-ink/70">{{ \App\Models\Booking::METHODS[$booking->payment_method] }}<br>{{ $booking->payment_option === 'dp' ? 'DP 50%' : 'Pembayaran lunas' }}</p></div>
        </section>
        <section class="py-6"><x-booking-items :booking="$booking" /></section>
        <section class="grid gap-6 sm:grid-cols-2">
            <div class="text-xs text-ink/60"><p class="font-semibold text-ink">Catatan</p><p class="mt-1">Deposit ({{ rp($booking->deposit_total) }}) dicatat terpisah dari pendapatan sewa dan dikembalikan setelah peralatan diperiksa. Denda keterlambatan {{ rp(setting('late_fee_per_hour')) }}/jam.</p></div>
            <x-booking-money :booking="$booking" />
        </section>
    </article>
</div>
@endsection
