@extends('layouts.panel')
@section('title', $package->exists ? 'Edit Paket' : 'Tambah Paket')
@section('heading', $package->exists ? 'Edit '.$package->name : 'Buat Paket Camping')
@section('content')
@php($rows = $package->exists ? $package->items->map(fn ($i) => ['id' => $i->product_id, 'qty' => $i->quantity])->values() : collect([['id' => '', 'qty' => 1]]))
<form method="post" action="{{ $package->exists ? route('admin.packages.update', $package) : route('admin.packages.store') }}" enctype="multipart/form-data" class="max-w-3xl space-y-5" x-data="{ items: {{ $rows->toJson() }} }">
    @csrf @if($package->exists) @method('PUT') @endif
    <div class="card space-y-4 p-5">
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Nama Paket</label><input name="name" value="{{ old('name', $package->name) }}" class="input" required></div>
            <div><label class="label">Kategori Paket</label><select name="category" class="input"><option value="camping" @selected(old('category', $package->category ?? 'camping') === 'camping')>Paket Camping</option><option value="tektok" @selected(old('category', $package->category) === 'tektok')>Paket Tektok &amp; Pendakian</option></select></div>
            <div><label class="label">Harga Sewa / Hari (Rp)</label><input type="number" name="price_per_day" value="{{ old('price_per_day', $package->price_per_day) }}" min="1000" class="input" required></div>
            <div><label class="label">Deposit (Rp)</label><input type="number" name="deposit" value="{{ old('deposit', $package->deposit ?? 200000) }}" min="0" class="input" required></div>
        </div>
        <div><label class="label">Deskripsi</label><textarea name="description" rows="2" class="input">{{ old('description', $package->description) }}</textarea></div>
        <div><label class="label">Foto Paket</label><input type="file" name="image_file" accept="image/*" class="input"></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_visible" value="1" @checked(old('is_visible', $package->is_visible)) class="rounded border-black/30 text-forest"> Tampilkan di website</label>
    </div>

    <div class="card p-5">
        <div class="mb-3 flex items-center justify-between"><h2 class="text-sm font-bold">Perlengkapan dalam Paket</h2><button type="button" @click="items.push({id:'', qty:1})" class="btn-outline btn-sm">+ Item</button></div>
        <div class="space-y-2">
            <template x-for="(it, idx) in items" :key="idx">
                <div class="flex gap-2">
                    <select name="product_ids[]" x-model="it.id" class="input" required><option value="">Pilih produk</option>@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ rp($p->price_per_day) }})</option>@endforeach</select>
                    <input type="number" name="quantities[]" x-model="it.qty" min="1" class="input w-24" required>
                    <button type="button" @click="if(items.length > 1) items.splice(idx, 1)" class="btn-danger btn-sm">×</button>
                </div>
            </template>
        </div>
    </div>

    <div class="flex gap-3"><button class="btn-primary">Simpan Paket</button><a href="{{ route('admin.packages.index') }}" class="btn-outline">Batal</a></div>
</form>
@endsection
