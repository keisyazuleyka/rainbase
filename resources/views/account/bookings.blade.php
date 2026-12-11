@extends('layouts.account')
@section('title', 'Booking Saya')
@section('account')
<div class="flex flex-wrap items-center justify-between gap-3"><h1 class="text-2xl font-extrabold">Riwayat Booking</h1>
    <form method="get"><select name="status" onchange="this.form.submit()" class="input w-auto py-2 pr-8"><option value="">Semua status</option>@foreach (\App\Models\Booking::LABELS as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select></form></div>
<div class="table-wrap mt-5"><table class="data-table"><thead><tr><th>Kode</th><th>Periode</th><th>Total</th><th>Pembayaran</th><th>Status</th><th></th></tr></thead><tbody>
@forelse ($bookings as $b)
    <tr><td class="font-semibold">{{ $b->code }}</td><td class="whitespace-nowrap text-xs">{{ $b->pickup_at->format('d M Y H:i') }}<br>{{ $b->return_at->format('d M Y H:i') }}</td><td>{{ rp($b->grandTotal()) }}</td><td><x-status :status="$b->payment_status" type="payment" /></td><td><x-status :status="$b->status" /></td><td class="whitespace-nowrap text-right"><a href="{{ route('track', ['kode' => $b->code]) }}" class="btn-ghost btn-sm">Lacak</a> <a href="{{ route('account.bookings.show', $b) }}" class="btn-outline btn-sm">Detail</a></td></tr>
@empty<tr><td colspan="6" class="py-10 text-center text-ink/55">Belum ada booking.</td></tr>@endforelse
</tbody></table></div>
<div class="mt-4">{{ $bookings->links() }}</div>
@endsection
