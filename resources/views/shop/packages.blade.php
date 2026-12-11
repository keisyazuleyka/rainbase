@extends('layouts.app')
@section('title', 'Paket Camping & Tektok')
@section('content')
<div class="container-page py-10">
    <h1 class="mb-1 text-2xl font-extrabold sm:text-3xl">Paket Camping</h1>
    <p class="mb-7 text-sm text-ink/60">Paket lengkap siap pakai. Ketersediaan paket mengikuti stok setiap perlengkapan di dalamnya pada tanggal sewa yang dipilih.</p>

    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($campingPackages as $pk)
            <article class="card flex flex-col overflow-hidden sm:flex-row">
                <div class="h-44 shrink-0 bg-mist sm:h-auto sm:w-56"><img src="{{ $pk->imageUrl() }}" alt="{{ $pk->name }}" class="size-full object-cover"></div>
                <div class="flex flex-1 flex-col p-5">
                    <h2 class="text-lg font-bold">{{ $pk->name }}</h2>
                    <p class="mt-1 text-sm text-ink/65">{{ $pk->description }}</p>
                    <ul class="mt-3 space-y-1 text-xs text-ink/70">@foreach ($pk->items as $i)<li class="flex gap-2"><x-icon name="check" class="size-3.5 text-moss" />{{ $i->quantity }}× {{ $i->product->name }} @if($i->size)({{ $i->size }})@endif</li>@endforeach</ul>
                    <div class="mt-auto flex items-end justify-between gap-3 pt-5">
                        <div><p class="font-extrabold text-forest">{{ rp($pk->price_per_day) }}<span class="text-xs font-normal text-ink/55"> / hari</span></p><p class="text-xs {{ $pk->stock > 0 ? 'text-moss-700' : 'text-red-600' }}">{{ $pk->stock > 0 ? "Tersedia $pk->stock paket" : 'Tidak tersedia' }}</p></div>
                        <a href="{{ route('package', $pk) }}" class="btn-primary btn-sm">Pilih Paket</a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <div class="mt-14">
        <h2 class="text-2xl font-extrabold sm:text-3xl">Paket Tektok &amp; Pendakian</h2>
        <p class="mb-7 mt-1 text-sm text-ink/60">Khusus aktivitas pendakian harian tanpa menginap (tanpa tenda, kantong tidur, maupun matras).</p>
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($tektokPackages as $pk)
                <article class="card flex flex-col overflow-hidden sm:flex-row">
                    <div class="h-44 shrink-0 bg-mist sm:h-auto sm:w-56"><img src="{{ $pk->imageUrl() }}" alt="{{ $pk->name }}" class="size-full object-cover"></div>
                    <div class="flex flex-1 flex-col p-5">
                        <h3 class="text-lg font-bold">{{ $pk->name }}</h3>
                        <p class="mt-1 text-sm text-ink/65">{{ $pk->description }}</p>
                        <ul class="mt-3 space-y-1 text-xs text-ink/70">@foreach ($pk->items as $i)<li class="flex gap-2"><x-icon name="check" class="size-3.5 text-moss" />{{ $i->quantity }}× {{ $i->product->name }} @if($i->size)({{ $i->size }})@endif</li>@endforeach</ul>
                        <div class="mt-auto flex items-end justify-between gap-3 pt-5">
                            <div><p class="font-extrabold text-forest">{{ rp($pk->price_per_day) }}<span class="text-xs font-normal text-ink/55"> / hari</span></p><p class="text-xs {{ $pk->stock > 0 ? 'text-moss-700' : 'text-red-600' }}">{{ $pk->stock > 0 ? "Tersedia $pk->stock paket" : 'Tidak tersedia' }}</p></div>
                            <a href="{{ route('package', $pk) }}" class="btn-primary btn-sm">Pilih Paket</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</div>
@endsection
