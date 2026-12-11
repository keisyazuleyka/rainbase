@extends('layouts.panel')
@section('title', 'Brand Outdoor')
@section('heading', 'Manajemen Brand Outdoor')
@section('content')
<div class="grid gap-6 lg:grid-cols-[1fr_340px]">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Logo</th>
                    <th>Nama Brand</th>
                    <th>Unggulan (Maks 4)</th>
                    <th>Marquee</th>
                    <th>Urutan</th>
                    <th>Produk</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($brands as $b)
                    @php $darkBg = in_array($b->slug, ['eiger', 'consina']); @endphp
                    <tr>
                        <td>
                            <div class="flex h-10 w-24 items-center justify-center rounded border border-black/8 p-1.5 {{ $darkBg ? 'bg-forest' : 'bg-white' }}">
                                @if ($b->logoUrl())
                                    <img src="{{ $b->logoUrl() }}" alt="{{ $b->name }}" class="max-h-7 w-auto object-contain">
                                @else
                                    <span class="text-[11px] {{ $darkBg ? 'text-white/70' : 'text-ink/40' }}">Tanpa logo</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <form id="brand-{{ $b->id }}" method="post" action="{{ route('admin.brands.update', $b) }}" enctype="multipart/form-data">
                                @csrf @method('PUT')
                            </form>
                            <input form="brand-{{ $b->id }}" name="name" value="{{ $b->name }}" class="input py-1.5 text-sm font-semibold" required>
                            <input form="brand-{{ $b->id }}" type="file" name="logo" accept=".svg,.png,.jpg,.jpeg,.webp" class="mt-1.5 block w-full text-[11px] text-ink/60">
                        </td>
                        <td>
                            <div class="flex items-center gap-1.5">
                                <input form="brand-{{ $b->id }}" type="checkbox" name="is_featured" value="1" @checked($b->is_featured) class="rounded border-black/30 text-forest" title="Tampilkan di 4 Brand Pilihan">
                                <input form="brand-{{ $b->id }}" type="number" name="featured_order" value="{{ $b->featured_order }}" min="0" class="input w-14 py-1 text-xs" title="Urutan Unggulan">
                            </div>
                        </td>
                        <td>
                            <input form="brand-{{ $b->id }}" type="checkbox" name="show_in_marquee" value="1" @checked($b->show_in_marquee) class="rounded border-black/30 text-forest" title="Tampilkan di Marquee">
                        </td>
                        <td><input form="brand-{{ $b->id }}" type="number" name="sort_order" value="{{ $b->sort_order }}" min="0" class="input w-14 py-1.5 text-xs"></td>
                        <td class="text-xs font-medium">{{ $b->products_count }}</td>
                        <td>
                            <label class="inline-flex items-center gap-1.5 text-xs font-medium">
                                <input form="brand-{{ $b->id }}" type="checkbox" name="is_active" value="1" @checked($b->is_active) class="rounded border-black/30 text-forest">
                                <span>{{ $b->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </label>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <button form="brand-{{ $b->id }}" class="btn-outline btn-sm">Simpan</button>
                            <form method="post" action="{{ route('admin.brands.destroy', $b) }}" class="inline" onsubmit="return confirm('Hapus brand {{ $b->name }}?')">
                                @csrf @method('DELETE')
                                <button class="btn-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-10 text-center text-ink/55">Belum ada brand.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <form method="post" action="{{ route('admin.brands.store') }}" enctype="multipart/form-data" class="card h-fit space-y-3.5 p-5">
        @csrf
        <h2 class="font-bold">Tambah Brand Baru</h2>
        <div>
            <label class="label">Nama Brand</label>
            <input name="name" class="input" placeholder="Mis. Osprey" required>
        </div>
        <div>
            <label class="label">Logo Resmi (SVG / PNG transparan)</label>
            <input type="file" name="logo" accept=".svg,.png,.jpg,.jpeg,.webp" class="input text-xs">
        </div>
        <div>
            <label class="label">Urutan Tampil</label>
            <input type="number" name="sort_order" value="0" min="0" class="input">
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_active" value="1" checked class="rounded border-black/30 text-forest"> Aktifkan di katalog &amp; beranda
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="show_in_marquee" value="1" checked class="rounded border-black/30 text-forest"> Tampilkan di marquee
        </label>
        <div class="flex items-center justify-between gap-2">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_featured" value="1" class="rounded border-black/30 text-forest"> Brand Pilihan (maks 4)
            </label>
            <input type="number" name="featured_order" value="0" min="0" class="input w-16 py-1 text-xs" placeholder="Urut">
        </div>
        <button class="btn-primary btn-block">Tambah Brand</button>
    </form>
</div>
@endsection
