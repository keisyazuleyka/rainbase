@extends('layouts.panel')
@section('title', 'Jadwal Return')
@section('heading', 'Jadwal Pengembalian (Return)')
@section('content')
<div class="table-wrap"><table class="data-table"><thead><tr><th>Kode</th><th>Pelanggan</th><th>Jadwal Kembali</th><th>Keterlambatan</th><th>Status</th><th></th></tr></thead><tbody>
@forelse ($bookings as $b)
    @php($late = $b->isLate() ? \App\Services\PenaltyCalculator::lateMinutes($b->return_at, now()) : 0)
    <tr><td class="font-bold text-forest"><a href="{{ route('staff.bookings.show', $b) }}" class="hover:underline">{{ $b->code }}</a></td><td>{{ $b->customer_name }}<p class="text-xs text-ink/55">{{ $b->customer_phone }}</p></td><td>{{ $b->return_at->format('d M Y, H:i') }}</td>
    <td>@if($late)<span class="text-xs font-semibold text-red-700">{{ $late }} mnt ({{ rp(\App\Services\PenaltyCalculator::forMinutes($late)) }})</span>@else<span class="text-xs text-ink/50">Tepat waktu</span>@endif</td>
    <td><x-status :status="$b->status" /></td>
    <td class="text-right whitespace-nowrap">
        @if($late && $b->status === 'rented')
            <a href="{{ $b->overdueWaUrl() }}" target="_blank" rel="noopener" class="btn-outline btn-sm border-red-300 text-red-700 hover:bg-red-50">Peringatan WA</a>
        @endif
        @if($b->status === 'rented')<a href="{{ route('staff.bookings.return', $b) }}" class="btn-primary btn-sm">Proses Return</a>@else<a href="{{ route('staff.bookings.show', $b) }}" class="btn-moss btn-sm">Selesaikan</a>@endif
    </td></tr>
@empty<tr><td colspan="6" class="py-10 text-center text-ink/55">Tidak ada jadwal pengembalian.</td></tr>@endforelse
</tbody></table></div>
<div class="mt-4">{{ $bookings->links() }}</div>
@endsection
