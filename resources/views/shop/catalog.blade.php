@extends('layouts.app')
@section('title', $current ? $current->name : 'Katalog Perlengkapan')
@section('content')
@php
    $catIcons = [
        'tenda' => 'home',
        'carrier' => 'box',
        'sleeping-gear' => 'shield',
        'cooking-gear' => 'tag',
        'lighting' => 'bell',
        'furniture' => 'clipboard',
        'safety-gear' => 'shield',
        'accessories' => 'gift',
    ];
@endphp
<div class="container-page py-8" x-data="{ filters: false }">
    <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">{{ $current ? $current->name : 'Katalog Perlengkapan' }}</h1>
    <nav class="mb-6 mt-1 text-xs text-ink/55" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-forest">Beranda</a> <span class="mx-1">›</span>
        <a href="{{ route('catalog') }}" class="hover:text-forest">Kategori</a>
        @if($current) <span class="mx-1">›</span> <span class="font-medium text-ink">{{ $current->name }}</span>@endif
    </nav>

    <form method="get" class="grid gap-6 lg:grid-cols-[240px_1fr]">
        <aside class="space-y-4 lg:block" :class="filters ? 'block' : 'hidden'">
            <div class="card p-3.5">
                <h2 class="mb-2.5 px-2 text-sm font-bold">Kategori</h2>
                <ul class="space-y-0.5 text-sm">
                    <li>
                        <a href="{{ route('catalog', request()->except('kategori')) }}"
                           class="flex items-center gap-2.5 rounded-md px-2.5 py-2 transition {{ ! $current && ! request('kategori') ? 'bg-mist font-semibold text-forest' : 'text-ink/75 hover:bg-mist-50 hover:text-forest' }}">
                            <x-icon name="box" class="size-4 shrink-0 opacity-75" />
                            <span>Semua</span>
                        </a>
                    </li>
                    @foreach ($categories as $c)
                        <li>
                            <a href="{{ route('category', [$c] + request()->only('q', 'sort')) }}"
                               class="flex items-center justify-between gap-2 rounded-md px-2.5 py-2 transition {{ $current?->id === $c->id ? 'bg-mist font-semibold text-forest' : 'text-ink/75 hover:bg-mist-50 hover:text-forest' }}">
                                <span class="flex items-center gap-2.5 truncate">
                                    <x-icon :name="$catIcons[$c->slug] ?? 'tag'" class="size-4 shrink-0 opacity-75" />
                                    <span class="truncate">{{ $c->name }}</span>
                                </span>
                                <span class="text-xs opacity-55">{{ $c->products_count }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            @if ($brands->count())
            <div class="card space-y-2.5 p-4">
                <h2 class="text-sm font-bold">Brand</h2>
                <div class="max-h-48 space-y-1.5 overflow-y-auto pr-1 text-xs">
                    @foreach ($brands as $b)
                        <label class="flex cursor-pointer items-center justify-between gap-2 rounded px-1 py-1 hover:bg-mist-50">
                            <span class="flex items-center gap-2 truncate">
                                <input type="checkbox" name="brand[]" value="{{ $b->slug }}" @checked(in_array($b->slug, $selectedBrands)) class="rounded border-black/30 text-forest focus:ring-forest">
                                <span class="truncate font-medium text-ink/85">{{ $b->name }}</span>
                            </span>
                            <span class="text-[11px] text-ink/45">{{ $b->products_count }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            @endif

            @if ($productTypes->count())
            <div class="card space-y-2.5 p-4">
                <h2 class="text-sm font-bold">Jenis Produk</h2>
                <div class="max-h-48 space-y-1.5 overflow-y-auto pr-1 text-xs">
                    @foreach ($productTypes as $pt)
                        <label class="flex cursor-pointer items-center justify-between gap-2 rounded px-1 py-1 hover:bg-mist-50">
                            <span class="flex items-center gap-2 truncate">
                                <input type="checkbox" name="jenis[]" value="{{ $pt->slug }}" @checked(in_array($pt->slug, $selectedTypes)) class="rounded border-black/30 text-forest focus:ring-forest">
                                <span class="truncate font-medium text-ink/85">{{ $pt->name }}</span>
                            </span>
                            <span class="text-[11px] text-ink/45">{{ $pt->products_count }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            @endif

            <div class="card space-y-3.5 p-4">
                <h2 class="text-sm font-bold">Filter Lanjutan</h2>
                @if ($availableSizes->count())
                <div>
                    <label class="label" for="ukuran">Ukuran / Variasi</label>
                    <select id="ukuran" name="ukuran" class="input py-2 text-xs">
                        <option value="">Semua ukuran</option>
                        @foreach ($availableSizes as $sz)
                            <option value="{{ $sz }}" @selected($selectedSize === $sz)>{{ $sz }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="label" for="min">Harga min</label><input id="min" name="min" type="number" step="5000" min="0" value="{{ request('min') }}" class="input py-2 text-xs" placeholder="0"></div>
                    <div><label class="label" for="max">Harga maks</label><input id="max" name="max" type="number" step="5000" min="0" value="{{ request('max') }}" class="input py-2 text-xs" placeholder="150000"></div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="label" for="pu">Ambil</label><input id="pu" type="datetime-local" name="pickup" value="{{ request('pickup') }}" class="input px-2 py-2 text-xs"></div>
                    <div><label class="label" for="rt2">Kembali</label><input id="rt2" type="datetime-local" name="return" value="{{ request('return') }}" class="input px-2 py-2 text-xs"></div>
                </div>
                <label class="flex items-center gap-2 text-xs font-medium"><input type="checkbox" name="tersedia" value="1" @checked(request('tersedia')) class="rounded border-black/30 text-forest focus:ring-forest"> Hanya yang tersedia</label>
                <input type="hidden" name="sort" value="{{ request('sort') }}">
                <button class="btn-primary btn-sm btn-block">Terapkan Filter</button>
                @if (request()->query())<a href="{{ $current ? route('category', $current) : route('catalog') }}" class="block text-center text-xs text-ink/55 hover:text-forest">Reset filter</a>@endif
            </div>
        </aside>

        <section>
            <div class="mb-5 flex flex-wrap items-center gap-3">
                <button type="button" class="btn-outline btn-sm lg:hidden" @click="filters = !filters">Filter &amp; Kategori</button>
                <div class="relative flex-1 min-w-[200px]">
                    <x-icon name="search" class="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink/45" />
                    <input name="q" value="{{ request('q') }}" placeholder="Cari perlengkapan…" class="input bg-white pl-9 pr-3">
                </div>
                <select name="sort" onchange="this.form.querySelector('[name=sort][type=hidden]').value=this.value;this.form.submit()" class="input w-auto pr-8">
                    @foreach (['' => 'Urutkan', 'populer' => 'Terpopuler', 'termurah' => 'Harga terendah', 'termahal' => 'Harga tertinggi'] as $k => $l)
                        <option value="{{ $k }}" @selected(request('sort') === $k)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>

            <p class="mb-4 text-xs text-ink/55">{{ $products->count() }} produk @if($hasPeriod)· stok untuk {{ $period[0]->format('d M H:i') }} – {{ $period[1]->format('d M H:i') }}@endif</p>

            @forelse ($products as $p)
                @if ($loop->first)<div class="grid grid-cols-2 gap-3.5 sm:gap-4 xl:grid-cols-3">@endif
                <x-product-card :product="$p" />
                @if ($loop->last)</div>@endif
            @empty
                <div class="panel py-14 text-center"><x-icon name="search" class="mx-auto size-8 text-moss" /><p class="mt-3 font-semibold">Perlengkapan tidak ditemukan</p><p class="mt-1 text-sm text-ink/60">Coba ubah kata kunci atau filter.</p></div>
            @endforelse
        </section>
    </form>
</div>
@endsection
