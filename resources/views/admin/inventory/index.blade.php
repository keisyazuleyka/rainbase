@extends('layouts.panel')
@section('title', 'Inventori Unit')
@section('heading', 'Manajemen Inventori Unit Fisik')
@section('content')
<div class="mb-5 grid gap-5 lg:grid-cols-[1fr_320px]">
    <div>
        <form method="get" class="mb-4 flex flex-wrap gap-2">
            <input name="q" value="{{ request('q') }}" placeholder="Cari kode unit…" class="input max-w-[180px]">
            <select name="product_id" class="input w-auto max-w-[200px] pr-8"><option value="">Semua produk</option>@foreach ($products as $p)<option value="{{ $p->id }}" @selected(request('product_id') == $p->id)>{{ $p->name }}</option>@endforeach</select>
            <select name="status" class="input w-auto pr-8"><option value="">Semua status</option>@foreach (\App\Models\ProductUnit::STATUSES as $st)<option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>@endforeach</select>
            <button class="btn-outline">Filter</button>
        </form>

        <div class="table-wrap"><table class="data-table"><thead><tr><th>Kode Unit</th><th>Produk</th><th>Ukuran</th><th>Kondisi</th><th>Status</th><th></th></tr></thead><tbody>
        @forelse ($units as $u)
            <tr>
                <td class="font-mono text-xs font-bold"><a href="{{ route('admin.inventory.show', $u) }}" class="text-forest hover:underline">{{ $u->code }}</a></td>
                <td>{{ $u->product->name }}</td>
                <td><input form="unit-{{ $u->id }}" name="size" value="{{ $u->size }}" placeholder="-" class="input w-16 py-1 text-xs uppercase"></td>
                <td><form id="unit-{{ $u->id }}" method="post" action="{{ route('admin.inventory.update', $u) }}">@csrf @method('PUT')</form>
                    <input form="unit-{{ $u->id }}" name="condition" value="{{ $u->condition }}" class="input w-28 py-1 text-xs"></td>
                <td><select form="unit-{{ $u->id }}" name="status" class="input w-auto py-1 pr-7 text-xs">@foreach (\App\Models\ProductUnit::STATUSES as $st)<option value="{{ $st }}" @selected($u->status === $st)>{{ ucfirst($st) }}</option>@endforeach</select></td>
                <td class="text-right whitespace-nowrap"><button form="unit-{{ $u->id }}" class="btn-outline btn-sm">Simpan</button>
                    <a href="{{ route('admin.inventory.show', $u) }}" class="btn-ghost btn-sm">Riwayat</a>
                </td>
            </tr>
        @empty<tr><td colspan="6" class="py-10 text-center text-ink/55">Tidak ada unit ditemukan.</td></tr>@endforelse
        </tbody></table></div>
        <div class="mt-4">{{ $units->links() }}</div>
    </div>

    <form method="post" action="{{ route('admin.inventory.store') }}" class="card h-fit space-y-3 p-5">
        @csrf
        <h2 class="font-bold">Tambah Unit Fisik</h2>
        <div><label class="label">Produk</label><select name="product_id" class="input" required>@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
        <div><label class="label">Kode Unit Unik</label><input name="code" class="input uppercase" placeholder="TEND-02-007" required></div>
        <div><label class="label">Ukuran (opsional)</label><input name="size" class="input uppercase" placeholder="S/M/L/XL atau 38-44"></div>
        <div><label class="label">Kondisi</label><input name="condition" value="Baik" class="input" required></div>
        <div><label class="label">Catatan</label><input name="notes" class="input" placeholder="Opsional"></div>
        <button class="btn-primary btn-block">Tambah Unit</button>
    </form>
</div>
@endsection
