@extends('layouts.panel')
@section('title', 'Deposit')
@section('heading', 'Manajemen Deposit (Terpisah dari Pendapatan Sewa)')
@section('content')
<div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
    @foreach ([['Deposit Diterima', $summary['received']], ['Sedang Dipegang', $summary['held']], ['Dikembalikan', $summary['refunded']], ['Dipotong (Denda/Rusak)', $summary['deducted']]] as [$l, $v])
        <div class="card p-4"><p class="text-xs text-ink/55">{{ $l }}</p><p class="mt-1 text-xl font-extrabold text-forest">{{ rp($v) }}</p></div>
    @endforeach
</div>

<div class="mt-6 table-wrap"><table class="data-table"><thead><tr><th>Booking</th><th>Tagihan</th><th>Diterima</th><th>Dipotong</th><th>Dikembalikan</th><th>Status</th><th>Alasan Potongan</th></tr></thead><tbody>
@forelse ($deposits as $d)
    <tr><td><a href="{{ route('staff.bookings.show', $d->booking) }}" class="font-bold text-forest hover:underline">{{ $d->booking->code }}</a></td><td>{{ rp($d->amount) }}</td><td>{{ rp($d->received) }}</td><td class="text-red-700">{{ rp($d->deducted) }}</td><td class="text-moss-700">{{ rp($d->refunded) }}</td><td><x-status :status="$d->status" /></td><td class="text-xs text-ink/60">{{ $d->deduction_reason ?? '-' }}</td></tr>
@empty<tr><td colspan="7" class="py-10 text-center text-ink/55">Belum ada data deposit.</td></tr>@endforelse
</tbody></table></div>
<div class="mt-4">{{ $deposits->links() }}</div>
@endsection
