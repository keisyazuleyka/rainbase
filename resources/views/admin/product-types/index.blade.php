@extends('layouts.panel')
@section('title', 'Jenis Produk')
@section('heading', 'Manajemen Jenis Produk')
@section('content')
<div class="grid gap-6 lg:grid-cols-[1fr_340px]">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Nama Jenis</th>
                    <th>Urutan</th>
                    <th>Produk</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($types as $t)
                    <tr>
                        <td>
                            <form id="pt-{{ $t->id }}" method="post" action="{{ route('admin.product-types.update', $t) }}">
                                @csrf @method('PUT')
                            </form>
                            <select form="pt-{{ $t->id }}" name="category_id" class="input py-1.5 text-xs">
                                @foreach ($categories as $c)
                                    <option value="{{ $c->id }}" @selected($t->category_id === $c->id)>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td><input form="pt-{{ $t->id }}" name="name" value="{{ $t->name }}" class="input py-1.5 text-sm font-medium" required></td>
                        <td><input form="pt-{{ $t->id }}" type="number" name="sort_order" value="{{ $t->sort_order }}" min="0" class="input w-16 py-1.5 text-xs"></td>
                        <td class="text-xs font-medium">{{ $t->products_count }}</td>
                        <td>
                            <label class="inline-flex items-center gap-1.5 text-xs font-medium">
                                <input form="pt-{{ $t->id }}" type="checkbox" name="is_active" value="1" @checked($t->is_active) class="rounded border-black/30 text-forest">
                                <span>{{ $t->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </label>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <button form="pt-{{ $t->id }}" class="btn-outline btn-sm">Simpan</button>
                            <form method="post" action="{{ route('admin.product-types.destroy', $t) }}" class="inline" onsubmit="return confirm('Hapus jenis {{ $t->name }}?')">
                                @csrf @method('DELETE')
                                <button class="btn-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-ink/55">Belum ada jenis produk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <form method="post" action="{{ route('admin.product-types.store') }}" class="card h-fit space-y-3.5 p-5">
        @csrf
        <h2 class="font-bold">Tambah Jenis Produk</h2>
        <div>
            <label class="label">Kategori</label>
            <select name="category_id" class="input" required>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Nama Jenis Produk</label>
            <input name="name" class="input" placeholder="Mis. Sepatu Trail Running" required>
        </div>
        <div>
            <label class="label">Urutan</label>
            <input type="number" name="sort_order" value="0" min="0" class="input">
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_active" value="1" checked class="rounded border-black/30 text-forest"> Aktif
        </label>
        <button class="btn-primary btn-block">Tambah Jenis</button>
    </form>
</div>
@endsection
