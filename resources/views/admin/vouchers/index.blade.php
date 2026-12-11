@extends('layouts.panel')
@section('title', 'Promo & Voucher')
@section('heading', 'Manajemen Promo & Voucher')
@section('content')
<div class="mb-4 flex justify-end"><a href="{{ route('admin.vouchers.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Tambah Voucher</a></div>
<div class="table-wrap"><table class="data-table"><thead><tr><th>Kode</th><th>Judul</th><th>Diskon</th><th>Min. Transaksi</th><th>Terpakai</th><th>Berlaku</th><th>Status</th><th></th></tr></thead><tbody>
@forelse ($vouchers as $v)
    <tr>
        <td class="font-mono font-bold text-forest">{{ $v->code }}</td>
        <td>{{ $v->title }}</td>
        <td>{{ $v->type === 'percent' ? $v->value.'%' : rp($v->value) }} @if($v->max_discount)<span class="text-xs text-ink/50">(maks {{ rp($v->max_discount) }})</span>@endif</td>
        <td>{{ rp($v->min_transaction) }}</td>
        <td>{{ $v->used_count }} / {{ $v->usage_limit ?? '∞' }}</td>
        <td class="text-xs">{{ $v->starts_at?->format('d M Y') ?? '-' }} s/d {{ $v->ends_at?->format('d M Y') ?? '-' }}</td>
        <td><span class="badge {{ $v->is_active ? 'bg-mist text-forest ring-forest/15' : 'bg-black/5 text-ink/50 ring-black/10' }}">{{ $v->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
        <td class="text-right whitespace-nowrap"><a href="{{ route('admin.vouchers.edit', $v) }}" class="btn-outline btn-sm">Edit</a>
            <form method="post" action="{{ route('admin.vouchers.destroy', $v) }}" class="inline" onsubmit="return confirm('Hapus voucher?')">@csrf @method('DELETE')<button class="btn-danger btn-sm">Hapus</button></form></td>
    </tr>
@empty<tr><td colspan="8" class="py-10 text-center text-ink/55">Belum ada voucher.</td></tr>@endforelse
</tbody></table></div>
@endsection
