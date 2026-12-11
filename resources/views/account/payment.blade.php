@extends('layouts.app')
@section('title', 'Pembayaran')
@section('content')
@php($expTs = $payment->expires_at?->getTimestamp() * 1000)
<div class="container-page max-w-2xl py-10">
    <div class="card p-6 sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs text-ink/55">Booking {{ $booking->code }} · {{ $payment->kindLabel() }}</p>
                <h1 class="text-2xl font-extrabold">Pembayaran</h1>
            </div>
            <span class="badge {{ status_class($payment->status) }}">{{ $payment->statusLabel() }}</span>
        </div>

        <p class="mt-5 text-sm text-ink/60">Total yang harus dibayar</p>
        <p class="tabular-nums text-3xl font-extrabold text-forest">{{ rp($payment->amount) }}</p>
        <p class="mt-1 text-xs text-ink/55">Referensi <span class="font-mono font-semibold">{{ $payment->reference }}</span> · {{ \App\Models\Booking::METHODS[$payment->method] ?? $payment->method }}</p>

        @if ($payment->status === 'paid')
            <div class="mt-6 rounded-md border border-forest/20 bg-mist p-4 text-sm text-forest">Pembayaran berhasil dikonfirmasi pada {{ $payment->paid_at->format('d M Y H:i') }}.</div>
        @elseif ($payment->status === 'expired')
            <div class="mt-6 rounded-md border border-zinc-300 bg-zinc-100 p-4 text-sm text-zinc-700">Batas waktu pembayaran telah berakhir (Expired).</div>
        @elseif ($payment->status === 'failed')
            <div class="mt-6 rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-800">Pembayaran gagal atau ditolak. Anda dapat membuat pembayaran baru dari halaman detail booking.</div>
        @elseif ($payment->status === 'refunded')
            <div class="mt-6 rounded-md border border-sky-200 bg-sky-50 p-4 text-sm text-sky-800">Pembayaran berstatus Refund (dana dikembalikan).</div>
        @else
            {{-- Live Countdown synced with Server Deadline --}}
            @if ($expTs)
                <div class="mt-5 flex items-center justify-between rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"
                     x-data="{
                         exp: {{ $expTs }},
                         now: {{ now()->getTimestamp() * 1000 }},
                         left: '',
                         expired: false,
                         tick() {
                             const d = Math.max(0, Math.floor((this.exp - this.now) / 1000));
                             if (d <= 0) { this.expired = true; this.left = '00:00:00'; return; }
                             const h = String(Math.floor(d / 3600)).padStart(2, '0');
                             const m = String(Math.floor((d % 3600) / 60)).padStart(2, '0');
                             const s = String(d % 60).padStart(2, '0');
                             this.left = `${h}:${m}:${s}`;
                             this.now += 1000;
                         }
                     }" x-init="tick(); setInterval(() => tick(), 1000)">
                    <div>
                        <p class="font-semibold" x-show="!expired">Selesaikan pembayaran sebelum {{ $payment->expires_at->format('d M Y H:i') }}</p>
                        <p class="font-semibold text-red-700" x-show="expired" x-cloak>Batas waktu pembayaran telah habis.</p>
                    </div>
                    <span class="font-mono text-base font-extrabold tabular-nums" x-text="left"></span>
                </div>
            @endif

            <div class="mt-5 rounded-md bg-mist-50 p-4 text-sm">
                @if ($payment->method === 'bank_transfer')
                    <p class="font-semibold">Transfer Bank Manual ke:</p>
                    <p class="mt-1 whitespace-pre-line">{{ setting('bank_info') }}</p>
                    <p class="mt-2 text-xs text-ink/60">Transfer manual diverifikasi oleh Staff/Admin setelah Anda mengunggah bukti pembayaran.</p>

                    <form method="post" action="{{ route('account.payments.proof', $payment) }}" enctype="multipart/form-data" class="mt-4 space-y-2 border-t border-black/8 pt-4">
                        @csrf
                        <label class="label">Unggah Bukti Transfer (JPG/PNG)</label>
                        <div class="flex flex-wrap gap-2">
                            <input type="file" name="proof" accept="image/*" class="input flex-1 bg-white text-xs" required>
                            <button class="btn-primary btn-sm">Unggah Bukti</button>
                        </div>
                        @error('proof')<p class="field-error">{{ $message }}</p>@enderror
                        @if ($payment->proof_path)
                            <p class="text-xs font-semibold text-forest">✓ Bukti sudah diunggah - menunggu verifikasi Staff/Admin.</p>
                        @endif
                    </form>
                @elseif ($payment->method === 'virtual_account')
                    <p class="font-semibold">Virtual Account (Mode Simulasi Demo)</p>
                    <p class="mt-1 font-mono text-base font-bold text-forest">8808 {{ substr(preg_replace('/\D/', '', $booking->code), -8) }}</p>
                    <p class="mt-1 text-xs text-ink/60">Status berubah otomatis setelah konfirmasi webhook payment gateway.</p>
                @elseif ($payment->method === 'qris')
                    <p class="font-semibold">Scan QRIS (Mode Simulasi Demo)</p>
                    <div class="mt-3 grid size-36 place-items-center rounded border border-dashed border-forest/40 bg-white text-xs text-ink/50">QRIS Simulasi</div>
                    <p class="mt-2 text-xs text-ink/55">{{ setting('qris_info') }}</p>
                @else
                    <p class="font-semibold">Pembayaran Kartu Debit (Gateway)</p>
                    <p class="mt-1 text-ink/70">Aplikasi tidak menyimpan nomor kartu atau CVV. Pembayaran diproses melalui payment gateway.</p>
                @endif
            </div>

            @if ($simulator && $payment->method !== 'bank_transfer')
                <form method="post" action="{{ route('account.payments.simulate', $payment) }}" class="mt-5 rounded-md border border-dashed border-moss p-4">@csrf
                    <p class="mb-2 text-xs text-ink/60"><b>MODE DEMO:</b> simulasikan callback webhook payment gateway (ber-signature) tanpa transaksi uang sungguhan.</p>
                    <button class="btn-moss btn-sm">Simulasikan Webhook Berhasil</button>
                </form>
            @endif
        @endif

        <div class="mt-6 flex flex-wrap gap-2">
            <a href="{{ route('account.bookings.show', $booking) }}" class="btn-outline">Detail Booking</a>
            <a href="{{ route('account.bookings.invoice', $booking) }}" class="btn-ghost">Invoice</a>
        </div>
    </div>
</div>
@endsection
