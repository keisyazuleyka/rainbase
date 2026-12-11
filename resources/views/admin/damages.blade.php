@extends('layouts.panel')
@section('title', 'Kerusakan & Kehilangan')
@section('heading', 'Laporan Kerusakan & Kehilangan')
@section('content')
<div class="table-wrap"><table class="data-table"><thead><tr><th>Tanggal</th><th>Unit</th><th>Booking</th><th>Tipe &amp; Keterangan</th><th>Biaya</th><th>Status</th><th></th></tr></thead><tbody>
@forelse ($reports as $r)
    <tr>
        <td class="text-xs">{{ $r->inspected_on->format('d M Y') }}</td>
        <td><a href="{{ route('admin.inventory.show', $r->unit) }}" class="font-mono text-xs font-bold text-forest hover:underline">{{ $r->unit->code }}</a><p class="text-xs text-ink/55">{{ $r->product->name }}</p></td>
        <td>@if($r->booking)<a href="{{ route('staff.bookings.show', $r->booking) }}" class="font-semibold hover:underline">{{ $r->booking->code }}</a>@else - @endif</td>
        <td class="text-xs"><span class="badge bg-red-50 text-red-700 ring-red-200">{{ strtoupper($r->type) }}</span> {{ $r->description }}</td>
        <td><form method="post" action="{{ route('admin.damages.update', $r) }}" class="flex items-center gap-2">@csrf @method('PUT')
            <input type="number" name="charge" value="{{ $r->charge }}" class="input w-28 py-1 text-xs"></td>
        <td><select name="status" class="input w-auto py-1 pr-7 text-xs">@foreach (['open' => 'Open', 'repairing' => 'Diperbaiki', 'resolved' => 'Selesai'] as $k => $l)<option value="{{ $k }}" @selected($r->status === $k)>{{ $l }}</option>@endforeach</select></td>
        <td class="text-right"><button class="btn-outline btn-sm">Update</button></form></td>
    </tr>
@empty<tr><td colspan="7" class="py-10 text-center text-ink/55">Tidak ada laporan kerusakan atau kehilangan.</td></tr>@endforelse
</tbody></table></div>
<div class="mt-4">{{ $reports->links() }}</div>
@endsection
