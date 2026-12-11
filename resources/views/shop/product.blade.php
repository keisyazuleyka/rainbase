@extends('layouts.app')
@section('title', $product->name)
@section('content')
@php
    $thumbs = $product->imageUrls();
    $cap = $product->specifications['Kapasitas'] ?? ($product->specifications['Tipe'] ?? $product->category->name);
    $waterproof = $product->specifications['Waterproof'] ?? ($product->specifications['Material'] ?? $product->condition);
@endphp
<div class="container-page py-8" x-data="{ img: '{{ $product->mainImage() }}', tab: 'spec' }">
    <nav class="mb-5 text-xs text-ink/55" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-forest">Beranda</a> <span class="mx-1">›</span>
        <a href="{{ route('category', $product->category) }}" class="hover:text-forest">{{ $product->category->name }}</a> <span class="mx-1">›</span>
        <span class="font-medium text-ink">{{ $product->name }}</span>
    </nav>

    <div class="grid gap-8 lg:grid-cols-[1.1fr_1fr]">
        <div>
            <div class="relative aspect-[4/3] overflow-hidden rounded-lg border border-black/8 bg-mist-50">
                <img :src="img" alt="{{ $product->name }}" onerror="this.onerror=null;this.src='{{ asset('images/placeholder.svg') }}'" class="size-full object-cover">
                <span class="absolute right-3 top-3 grid size-8 place-items-center rounded-full bg-white/90 text-ink/50 shadow-xs"><x-icon name="heart" class="size-4" /></span>
            </div>
            @if (count($thumbs) > 1)
                <div class="mt-3 grid grid-cols-4 gap-2.5">
                    @foreach ($thumbs as $u)
                        <button type="button" @click="img = '{{ $u }}'" class="aspect-[4/3] overflow-hidden rounded-md border-2 bg-mist-50 transition" :class="img === '{{ $u }}' ? 'border-forest' : 'border-transparent opacity-75 hover:opacity-100'">
                            <img src="{{ $u }}" alt="" class="size-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div>
            @if ($product->brand || $product->productType)
                <div class="mb-2 flex flex-wrap items-center gap-2.5">
                    @if ($product->brand)
                        <a href="{{ route('catalog', ['brand' => [$product->brand->slug]]) }}" class="inline-flex items-center gap-2 rounded-md border border-black/10 bg-white px-2.5 py-1 text-xs font-semibold text-ink transition hover:border-forest/40">
                            @if ($product->brand->logoUrl())
                                <img src="{{ $product->brand->logoUrl() }}" alt="{{ $product->brand->name }}" class="h-4 w-auto max-w-[68px] object-contain">
                            @endif
                            <span>{{ $product->brand->name }}</span>
                        </a>
                    @endif
                    @if ($product->productType)
                        <span class="badge bg-mist text-forest">{{ $product->productType->name }}</span>
                    @endif
                </div>
            @endif
            <h1 class="text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">{{ $product->name }}</h1>
            <p class="mt-2 tabular-nums text-2xl font-extrabold text-forest">{{ rp($product->price_per_day) }} <span class="text-sm font-medium text-ink/55">/ hari</span></p>

            {{-- Quick highlight specs row matching reference --}}
            <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 border-y border-black/8 py-3 text-sm font-medium text-ink/80">
                <span class="inline-flex items-center gap-1.5"><x-icon name="users" class="size-4 text-forest" /> {{ $cap }}</span>
                @if($product->weight_kg)<span class="inline-flex items-center gap-1.5"><x-icon name="box" class="size-4 text-forest" /> {{ number_format($product->weight_kg, 2) + 0 }} kg</span>@endif
                <span class="inline-flex items-center gap-1.5"><x-icon name="shield" class="size-4 text-forest" /> {{ $waterproof }}</span>
                <span class="inline-flex items-center gap-1.5 text-xs {{ $stockNow > 0 ? 'text-moss-700' : 'text-red-600' }}">
                    <span class="size-2 rounded-full {{ $stockNow > 0 ? 'bg-moss' : 'bg-red-500' }}"></span>
                    {{ $stockNow > 0 ? "Tersedia $stockNow unit hari ini" : 'Stok hari ini habis' }}
                </span>
            </div>

            <div class="mt-4">
                <h2 class="text-sm font-bold text-ink">Deskripsi</h2>
                <p class="mt-1.5 text-sm leading-relaxed text-ink/75">{{ $product->description }}</p>
                @if ($product->included_items)
                    <p class="mt-2.5 rounded-md bg-mist-50 px-3.5 py-2.5 text-xs text-ink/75">
                        <span class="font-bold text-forest">Kelengkapan:</span> {{ $product->included_items }}
                    </p>
                @endif
            </div>

            <div class="card mt-5 p-5">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-sm font-bold">Pilih Tanggal Sewa</h2>
                    <span class="text-xs text-ink/55">Deposit {{ rp($product->deposit) }}/unit</span>
                </div>
                <x-rental-form kind="product" :model="$product" :period="$period" :size-stocks="$sizeStocks" />
            </div>
        </div>
    </div>

    <div class="mt-10 card">
        <div class="flex gap-1 border-b border-black/8 px-3">
            @foreach (['spec' => 'Spesifikasi', 'terms' => 'Syarat & Ketentuan', 'deposit' => 'Deposit'] as $k => $l)
                <button type="button" @click="tab = '{{ $k }}'" class="relative px-4 py-3.5 text-sm font-semibold transition" :class="tab === '{{ $k }}' ? 'text-forest after:absolute after:inset-x-3 after:bottom-0 after:h-0.5 after:bg-forest' : 'text-ink/55 hover:text-ink'">{{ $l }}</button>
            @endforeach
        </div>
        <div class="p-5 text-sm">
            <dl x-show="tab === 'spec'" class="grid gap-x-10 gap-y-2.5 sm:grid-cols-2">
                @if ($product->brand)<div class="flex justify-between border-b border-black/5 pb-2"><dt class="text-ink/60">Brand</dt><dd class="font-semibold">{{ $product->brand->name }}</dd></div>@endif
                @if ($product->productType)<div class="flex justify-between border-b border-black/5 pb-2"><dt class="text-ink/60">Jenis Produk</dt><dd class="font-semibold">{{ $product->productType->name }}</dd></div>@endif
                @foreach ($product->specifications ?? [] as $k => $v)<div class="flex justify-between border-b border-black/5 pb-2"><dt class="text-ink/60">{{ $k }}</dt><dd class="font-semibold">{{ $v }}</dd></div>@endforeach
                @if ($product->weight_kg)<div class="flex justify-between border-b border-black/5 pb-2"><dt class="text-ink/60">Berat</dt><dd class="font-semibold">{{ number_format($product->weight_kg, 2) + 0 }} kg</dd></div>@endif
                @if ($product->dimensions)<div class="flex justify-between border-b border-black/5 pb-2"><dt class="text-ink/60">Dimensi</dt><dd class="font-semibold">{{ $product->dimensions }}</dd></div>@endif
                <div class="flex justify-between border-b border-black/5 pb-2"><dt class="text-ink/60">Kondisi</dt><dd class="font-semibold">{{ $product->condition }}</dd></div>
            </dl>
            <div x-show="tab === 'terms'" x-cloak class="space-y-2 text-ink/75">
                <p>{{ $product->terms }}</p>
                <ul class="list-disc space-y-1 pl-5">@foreach (explode("\n", setting('rental_policies')) as $l)<li>{{ $l }}</li>@endforeach</ul>
            </div>
            <div x-show="tab === 'deposit'" x-cloak class="max-w-xl space-y-2 text-ink/75">
                <p>Deposit <b>{{ rp($product->deposit) }}</b> per unit dibayar bersama sewa dan ditampilkan terpisah dari biaya sewa.</p>
                <p>Deposit dikembalikan penuh setelah peralatan diperiksa. Dapat dipotong untuk denda keterlambatan ({{ rp(setting('late_fee_per_hour')) }}/jam) atau kerusakan yang terverifikasi.</p>
            </div>
        </div>
    </div>

    <section class="mt-12">
        <h2 class="section-title mb-5">Produk Terkait</h2>
        <div class="grid grid-cols-2 gap-3.5 sm:gap-4 lg:grid-cols-4">@foreach ($related as $p)<x-product-card :product="$p" />@endforeach</div>
    </section>
</div>
@endsection
