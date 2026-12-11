@extends('layouts.account')
@section('title', 'Riwayat Pembayaran')
@section('account')
<h1 class="text-2xl font-extrabold">Riwayat Pembayaran</h1>
<div class="table-wrap mt-5"><table class="data-table"><thead><tr><th>Referensi</th><th>Booking</th><th>Metode</th><th>Nominal</th><th>Status</th><th>Tanggal</th></tr></thead><tbody>
@forelse ($payments as $p)<tr><td class="text-xs">{{ $p->reference }}</td><td><a class="font-semibold text-forest hover:underline" href="{{ route('account.bookings.show', $p->booking) }}">{{ $p->booking->code }}</a></td><td>{{ \App\Models\Booking::METHODS[$p->method] ?? $p->method }}</td><td class="font-semibold">{{ rp($p->amount) }}</td><td><x-status :status="$p->status" /></td><td class="text-xs">{{ ($p->paid_at ?? $p->created_at)->format('d M Y H:i') }}</td></tr>
@empty<tr><td colspan="6" class="py-10 text-center text-ink/55">Belum ada pembayaran.</td></tr>@endforelse</tbody></table></div>
<div class="mt-4">{{ $payments->links() }}</div>
@endsection
