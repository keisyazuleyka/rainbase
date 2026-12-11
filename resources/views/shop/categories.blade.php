@extends('layouts.app')
@section('title', 'Kategori')
@section('content')
<div class="container-page py-10">
    <h1 class="mb-1 text-2xl font-extrabold tracking-tight sm:text-3xl">Kategori Perlengkapan</h1>
    <p class="mb-7 text-sm text-ink/60">Pilih kategori perlengkapan camping dan pendakian sesuai kebutuhan perjalanan Anda.</p>
    <div class="grid grid-cols-2 gap-3.5 sm:gap-5 md:grid-cols-4">
        @foreach ($categories as $c)
            <a href="{{ route('category', $c) }}" class="group card overflow-hidden transition duration-200 hover:-translate-y-0.5 hover:border-forest/35 hover:shadow-md">
                <div class="aspect-[4/3] overflow-hidden bg-mist p-2.5">
                    <img src="{{ $c->imageUrl() }}" alt="{{ $c->name }}" onerror="this.onerror=null;this.src='{{ asset('images/placeholder.svg') }}'" class="size-full object-contain transition duration-500 group-hover:scale-[1.04]">
                </div>
                <div class="flex items-center justify-between px-4 py-3.5">
                    <h2 class="text-sm font-bold text-ink transition-colors group-hover:text-forest">{{ $c->name }}</h2>
                    <span class="text-xs font-medium text-ink/50">{{ $c->products_count }} produk</span>
                </div>
            </a>
        @endforeach
    </div>
</div>
@endsection
