@extends('layouts.panel')
@section('title', 'Detail Transaksi '.$payment->reference)
@section('heading', 'Detail Transaksi · '.$payment->reference)
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('staff.payments') }}" class="text-sm text-ink/60 hover:text-forest">← Kembali ke Riwayat Transaksi</a>
    <span class="badge {{ status_class($payment->status) }}">{{ $payment->statusLabel() }}</span>
</div>

<div class="grid gap-5 lg:grid-cols-3">
    <div class="space-y-5 lg:col-span-2">
        <section class="card p-5">
            <h2 class="mb-4 font-bold">Informasi Transaksi</h2>
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-ink/55">Kode Transaksi</dt><dd class="font-mono font-bold text-forest">{{ $payment->reference }}</dd></div>
                <div><dt class="text-xs text-ink/55">Kode Booking</dt><dd><a href="{{ route('staff.bookings.show', $payment->booking) }}" class="font-bold text-forest hover:underline">{{ $payment->booking->code }}</a></dd></div>
                <div><dt class="text-xs text-ink/55">Customer</dt><dd class="font-semibold">{{ $payment->booking->customer_name }} <span class="font-normal text-ink/60">({{ $payment->booking->customer_phone }})</span></dd></div>
                <div><dt class="text-xs text-ink/55">Metode &amp; Kanal</dt><dd>{{ \App\Models\Booking::METHODS[$payment->method] ?? $payment->method }} <span class="text-xs uppercase text-ink/50">({{ $payment->channel }})</span></dd></div>
                <div><dt class="text-xs text-ink/55">Jenis Transaksi</dt><dd>{{ $payment->kindLabel() }}</dd></div>
                <div><dt class="text-xs text-ink/55">Nominal</dt><dd class="tabular-nums text-lg font-extrabold text-forest">{{ rp($payment->amount) }}</dd></div>
                <div><dt class="text-xs text-ink/55">Waktu Dibuat</dt><dd>{{ $payment->created_at->format('d M Y H:i') }}</dd></div>
                <div><dt class="text-xs text-ink/55">Batas Waktu</dt><dd>{{ $payment->expires_at?->format('d M Y H:i') ?? '-' }}</dd></div>
                <div><dt class="text-xs text-ink/55">Petugas Pencatat / Verifikator</dt><dd>{{ $payment->verifier?->name ?? $payment->recorder?->name ?? 'Gateway / Otomatis' }}</dd></div>
                <div><dt class="text-xs text-ink/55">Catatan</dt><dd>{{ $payment->note ?? '-' }}</dd></div>
            </dl>
        </section>

        @if ($payment->transactions->count())
        <section class="card p-5">
            <h2 class="mb-3 font-bold">Alokasi Komponen (Sewa, Delivery, Deposit)</h2>
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Kode</th><th>Komponen</th><th class="text-right">Nominal</th><th>Status</th></tr></thead><tbody>
            @foreach ($payment->transactions as $t)
                <tr><td class="font-mono text-xs">{{ $t->code ?? '#'.$t->id }}</td><td>{{ $t->label() }}</td><td class="text-right tabular-nums font-bold">{{ rp($t->amount) }}</td><td><span class="badge {{ status_class($t->status) }}">{{ ucfirst($t->status) }}</span></td></tr>
            @endforeach
            </tbody></table></div>
        </section>
        @endif

        @if ($payment->proof_path)
        <section class="card p-5">
            <h2 class="mb-3 font-bold">Bukti Pembayaran</h2>
            <a href="{{ asset($payment->proof_path) }}" target="_blank" class="inline-block overflow-hidden rounded-lg border border-black/10">
                <img src="{{ asset($payment->proof_path) }}" alt="Bukti pembayaran" class="max-h-96 object-contain">
            </a>
        </section>
        @endif
    </div>

    <aside class="space-y-4">
        @if ($payment->status === 'pending')
        <div class="card space-y-3 p-5">
            <h3 class="text-sm font-bold">Verifikasi Pembayaran</h3>
            <form method="post" action="{{ route('staff.bookings.verify', [$payment->booking, $payment]) }}">@csrf
                <button class="btn-primary btn-block">Verifikasi &amp; Terima</button>
            </form>
            <form method="post" action="{{ route('staff.payments.reject', $payment) }}" class="space-y-2 border-t border-black/8 pt-3">@csrf
                <input name="note" required placeholder="Alasan penolakan…" class="input text-xs">
                <button class="btn-danger btn-sm btn-block">Tolak Pembayaran</button>
            </form>
        </div>
        @endif

        <div class="card p-5">
            <h3 class="mb-3 text-xs font-bold uppercase tracking-wider text-ink/50">Riwayat Status Pembayaran</h3>
            <ul class="space-y-2.5 text-xs">
                @forelse ($payment->histories as $h)
                    <li>
                        <b>{{ \App\Models\Payment::STATUS_LABELS[$h->to_status] ?? $h->to_status }}</b> · {{ $h->created_at->format('d M Y H:i') }}
                        @if($h->note)<p class="text-ink/60">{{ $h->note }}</p>@endif
                    </li>
                @empty
                    <li class="text-ink/50">Belum ada riwayat.</li>
                @endforelse
            </ul>
        </div>
    </aside>
</div>
@endsection
