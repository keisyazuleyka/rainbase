@extends('layouts.panel')
@section('title', 'Produk')
@section('heading', 'Manajemen Produk')
@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <form method="get" class="flex flex-wrap gap-2">
        <input name="q" value="{{ request('q') }}" placeholder="Cari produk…" class="input max-w-xs">
        <select name="category_id" class="input w-auto pr-8"><option value="">Semua kategori</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>@endforeach</select>
        <button class="btn-outline">Filter</button>
    </form>
    <a href="{{ route('admin.products.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Tambah Produk</a>
</div>

<div class="table-wrap"><table class="data-table"><thead><tr><th>Produk</th><th>Kategori</th><th>Harga/Hari</th><th>Deposit</th><th>Unit</th><th>Tampil</th><th></th></tr></thead><tbody>
@forelse ($products as $p)
    <tr>
        <td class="flex items-center gap-3"><img src="{{ $p->mainImage() }}" alt="" class="size-10 rounded bg-mist object-cover"><span class="font-semibold">{{ $p->name }}</span></td>
        <td>{{ $p->category->name }}</td>
        <td class="font-semibold text-forest">{{ rp($p->price_per_day) }}</td>
        <td>{{ rp($p->deposit) }}</td>
        <td><a href="{{ route('admin.inventory', ['product_id' => $p->id]) }}" class="font-semibold text-forest hover:underline">{{ $p->units_count }} unit</a></td>
        <td><span class="badge {{ $p->is_visible ? 'bg-mist text-forest ring-forest/15' : 'bg-black/5 text-ink/50 ring-black/10' }}">{{ $p->is_visible ? 'Ya' : 'Tersembunyi' }}</span></td>
        <td class="text-right whitespace-nowrap">
            <a href="{{ route('admin.products.edit', $p) }}" class="btn-outline btn-sm">Edit</a>
            <form method="post" action="{{ route('admin.products.destroy', $p) }}" class="inline" onsubmit="return confirm('Hapus produk ini?')">@csrf @method('DELETE')<button class="btn-danger btn-sm">Hapus</button></form>
        </td>
    </tr>
@empty<tr><td colspan="7" class="py-10 text-center text-ink/55">Belum ada produk.</td></tr>@endforelse
</tbody></table></div>
<div class="mt-4">{{ $products->links() }}</div>
@endsection
