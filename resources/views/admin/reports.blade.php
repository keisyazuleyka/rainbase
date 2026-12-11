@extends('layouts.panel')
@section('title', 'Laporan Transaksi')
@section('heading', 'Laporan Transaksi & Keuangan')
@section('content')
<form method="get" class="mb-5 flex flex-wrap items-end gap-2">
    <div><label class="label">Periode</label><select name="period" class="input w-auto pr-8">
        <option value="daily" @selected($period === 'daily')>Hari Ini</option>
        <option value="monthly" @selected($period === 'monthly')>Bulan Ini</option>
        <option value="yearly" @selected($period === 'yearly')>Tahun Ini</option>
        <option value="custom" @selected($period === 'custom')>Rentang Kustom</option>
    </select></div>
    <div><label class="label">Dari</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="input"></div>
    <div><label class="label">Sampai</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="input"></div>
    <button class="btn-primary">Tampilkan</button>
    <a href="{{ route('admin.reports.export', request()->query()) }}" class="btn-outline"><x-icon name="download" class="size-4" /> Export CSV</a>
</form>

<div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
    @foreach ([
        ['Pendapatan Sewa', rp($summary['rental'])],
        ['Pendapatan Denda', rp($summary['penalty'])],
        ['Biaya Kerusakan', rp($summary['damage'])],
        ['Tagihan Belum Lunas', rp($summary['outstanding'])],
        ['Deposit Masuk', rp($summary['deposit_in'])],
        ['Deposit Dikembalikan', rp($summary['deposit_refund'])],
        ['Potongan Deposit', rp($summary['deposit_deduction'])],
        ['Biaya Maintenance', rp($summary['maintenance'])],
    ] as [$l, $v])
        <div class="card p-4"><p class="text-xs text-ink/55">{{ $l }}</p><p class="mt-1 text-lg font-extrabold text-forest">{{ $v }}</p></div>
    @endforeach
</div>

<div class="mt-4 rounded-lg border border-forest/15 bg-mist p-4 text-sm text-forest">
    Utilisasi unit saat ini: <b>{{ $utilization }}%</b> unit sedang aktif disewa atau direservasi.
</div>

<div class="mt-6 table-wrap"><table class="data-table"><thead><tr><th>Waktu</th><th>Booking</th><th>Tipe</th><th>Nominal</th><th>Catatan</th></tr></thead><tbody>
@forelse ($transactions as $t)
    <tr><td class="text-xs">{{ $t->occurred_at->format('d M Y H:i') }}</td><td>@if($t->booking)<a href="{{ route('staff.bookings.show', $t->booking) }}" class="font-bold text-forest hover:underline">{{ $t->booking->code }}</a>@else - @endif</td><td><span class="badge bg-mist text-forest ring-forest/15">{{ $t->type }}</span></td><td class="font-semibold">{{ rp($t->amount) }}</td><td class="text-xs text-ink/60">{{ $t->note ?? '-' }}</td></tr>
@empty<tr><td colspan="5" class="py-10 text-center text-ink/55">Belum ada transaksi pada periode ini.</td></tr>@endforelse
</tbody></table></div>
<div class="mt-4">{{ $transactions->links() }}</div>
@endsection
