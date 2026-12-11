@extends('layouts.panel')
@section('title', 'Riwayat Transaksi')
@section('heading', 'Riwayat Transaksi & Pembayaran')
@section('content')
<form method="get" class="card mb-5 grid gap-3 p-4 sm:grid-cols-6">
    <input name="q" value="{{ request('q') }}" placeholder="Kode transaksi, booking, nama…" class="input sm:col-span-2">
    <select name="method" class="input pr-8"><option value="">Semua metode</option>@foreach (\App\Models\Booking::METHODS as $k => $l)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $l }}</option>@endforeach</select>
    <select name="kind" class="input pr-8"><option value="">Semua jenis</option>@foreach (\App\Models\Payment::KIND_LABELS as $k => $l)<option value="{{ $k }}" @selected(request('kind') === $k)>{{ $l }}</option>@endforeach</select>
    <select name="status" class="input pr-8"><option value="">Semua status</option>@foreach (\App\Models\Payment::STATUS_LABELS as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
    <div class="flex gap-2"><button class="btn-primary flex-1">Filter</button>@if(request()->query())<a href="{{ route('staff.payments') }}" class="btn-outline">Reset</a>@endif</div>
</form>

<div class="table-wrap"><table class="data-table">
    <thead><tr><th>Kode Transaksi</th><th>Booking &amp; Customer</th><th>Tanggal</th><th>Metode</th><th>Jenis</th><th>Nominal</th><th>Status</th><th>Petugas</th><th></th></tr></thead>
    <tbody>
    @forelse ($payments as $p)
        <tr>
            <td class="font-mono text-xs font-bold text-forest">{{ $p->reference }}</td>
            <td>
                <a href="{{ route('staff.bookings.show', $p->booking) }}" class="font-bold text-forest hover:underline">{{ $p->booking->code }}</a>
                <p class="text-xs text-ink/60">{{ $p->booking->customer_name }}</p>
            </td>
            <td class="whitespace-nowrap text-xs">{{ ($p->paid_at ?? $p->created_at)->format('d M Y H:i') }}</td>
            <td class="text-xs">{{ \App\Models\Booking::METHODS[$p->method] ?? $p->method }}</td>
            <td class="text-xs"><span class="badge bg-mist text-forest ring-forest/15">{{ $p->kindLabel() }}</span></td>
            <td class="tabular-nums font-bold">{{ rp($p->amount) }}</td>
            <td><span class="badge {{ status_class($p->status) }}">{{ $p->statusLabel() }}</span></td>
            <td class="text-xs text-ink/65">{{ $p->verifier?->name ?? $p->recorder?->name ?? ($p->channel === 'online' ? 'Gateway' : '-') }}</td>
            <td class="text-right"><a href="{{ route('staff.payments.show', $p) }}" class="btn-outline btn-sm">Detail</a></td>
        </tr>
    @empty
        <tr><td colspan="9" class="py-10 text-center text-ink/55">Belum ada transaksi ditemukan.</td></tr>
    @endforelse
    </tbody>
</table></div>
<div class="mt-4">{{ $payments->links() }}</div>
@endsection
