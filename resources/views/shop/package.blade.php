@extends('layouts.app')
@section('title', $package->name)
@section('content')
<div class="container-page py-8">
    <nav class="mb-5 text-xs text-ink/55"><a href="{{ route('packages') }}" class="hover:text-forest">Paket Camping</a> / <span class="text-ink">{{ $package->name }}</span></nav>
    <div class="grid gap-8 lg:grid-cols-[1.15fr_1fr]">
        <div>
            <div class="aspect-[16/10] overflow-hidden rounded-lg bg-mist"><img src="{{ $package->imageUrl() }}" alt="{{ $package->name }}" class="size-full object-cover"></div>
            <h2 class="mb-3 mt-8 text-lg font-bold">Isi Paket</h2>
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Perlengkapan</th><th class="text-right">Jumlah</th><th class="text-right">Stok saat ini</th></tr></thead><tbody>
                @foreach ($package->items as $i)@php($s = app(\App\Services\AvailabilityService::class)->forProduct($i->product_id, ...$period))
                    <tr><td><a href="{{ route('product', $i->product) }}" class="font-medium hover:text-forest">{{ $i->product->name }}</a></td><td class="text-right">{{ $i->quantity }}</td><td class="text-right {{ $s >= $i->quantity ? 'text-moss-700' : 'text-red-600' }}">{{ $s }}</td></tr>
                @endforeach</tbody></table></div>
        </div>
        <div>
            <h1 class="text-2xl font-extrabold sm:text-3xl">{{ $package->name }}</h1>
            <p class="mt-2 text-2xl font-extrabold text-forest">{{ rp($package->price_per_day) }} <span class="text-sm font-medium text-ink/55">/ hari</span></p>
            @if ($unitTotal > $package->price_per_day)<p class="mt-1 text-sm text-moss-700">Hemat {{ rp($unitTotal - $package->price_per_day) }} dibanding sewa satuan ({{ rp($unitTotal) }})</p>@endif
            <p class="mt-3 text-sm text-ink/70">{{ $package->description }}</p>
            <div class="card mt-6 p-5"><h2 class="mb-4 text-sm font-bold">Pilih Tanggal Sewa</h2><x-rental-form kind="package" :model="$package" :period="$period" /></div>
        </div>
    </div>
</div>
@endsection
