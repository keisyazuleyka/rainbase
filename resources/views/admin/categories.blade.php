@extends('layouts.panel')
@section('title', 'Kategori')
@section('heading', 'Manajemen Kategori')
@section('content')
<div class="grid gap-6 lg:grid-cols-[1fr_320px]">
    <div class="table-wrap"><table class="data-table"><thead><tr><th>Kategori</th><th>Urutan</th><th>Produk</th><th></th></tr></thead><tbody>
    @foreach ($categories as $c)
        <tr>
            <td><form method="post" action="{{ route('admin.categories.update', $c) }}" class="flex items-center gap-2">@csrf @method('PUT')
                <img src="{{ $c->imageUrl() }}" alt="" class="size-9 rounded bg-mist object-cover">
                <input name="name" value="{{ $c->name }}" class="input py-1.5 text-sm" required></td>
            <td class="w-24"><input type="number" name="sort_order" value="{{ $c->sort_order }}" class="input py-1.5 text-sm"></td>
            <td class="text-xs text-ink/60">{{ $c->products_count }}</td>
            <td class="text-right whitespace-nowrap"><button class="btn-outline btn-sm">Simpan</button></form>
                <form method="post" action="{{ route('admin.categories.destroy', $c) }}" class="inline" onsubmit="return confirm('Hapus kategori?')">@csrf @method('DELETE')<button class="btn-danger btn-sm">Hapus</button></form>
            </td>
        </tr>
    @endforeach
    </tbody></table></div>

    <form method="post" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data" class="card h-fit space-y-4 p-5">
        @csrf
        <h2 class="font-bold">Tambah Kategori</h2>
        <div><label class="label">Nama Kategori</label><input name="name" class="input" required></div>
        <div><label class="label">Urutan</label><input type="number" name="sort_order" value="0" class="input"></div>
        <div><label class="label">Gambar</label><input type="file" name="image_file" accept="image/*" class="input"></div>
        <button class="btn-primary btn-block">Tambah</button>
    </form>
</div>
@endsection
