@extends('layouts.app')
@section('title', 'Keranjang')
@section('content')
@php($times = [])
@php($open = (int) setting('open_hour')) @php($close = (int) setting('close_hour'))
@php(collect(range($open, $close))->each(function ($h) use (&$times, $close) { foreach ([0, 30] as $m) { if ($h === $close && $m) continue; $times[] = sprintf('%02d:%02d', $h, $m); } }))
<div class="container-page py-8">
    <h1 class="mb-6 text-2xl font-extrabold sm:text-3xl">Keranjang <span class="text-base font-medium text-ink/50">({{ $summary['lines']->count() }})</span></h1>

    @if ($summary['lines']->isEmpty())
        <div class="panel py-16 text-center"><x-icon name="cart" class="mx-auto size-9 text-moss" /><p class="mt-3 font-semibold">Keranjang masih kosong</p><a href="{{ route('catalog') }}" class="btn-primary mt-5">Jelajahi Katalog</a></div>
    @else
    <div class="grid gap-6 lg:grid-cols-[1fr_380px]">
        <div class="space-y-4">
            @if ($summary['issues'])<div class="rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"><p class="font-semibold">Perlu penyesuaian</p><ul class="mt-1 list-disc pl-5">@foreach ($summary['issues'] as $i)<li>{{ $i }}</li>@endforeach</ul></div>@endif

            <div class="table-wrap divide-y divide-black/5">
                @foreach ($summary['lines'] as $l)
                    <div class="flex gap-4 p-4">
                        <img src="{{ $l['kind'] === 'package' ? $l['model']->imageUrl() : $l['model']->mainImage() }}" alt="" class="size-20 shrink-0 rounded-md bg-mist object-cover sm:size-24">
                        <div class="flex min-w-0 flex-1 flex-col">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0"><h2 class="truncate text-sm font-bold">{{ $l['model']->name }} @if($l['size'])<span class="badge ml-1 bg-mist text-forest ring-forest/15">Ukuran {{ $l['size'] }}</span>@endif</h2>
                                    <p class="text-xs text-ink/55">{{ rp($l['price']) }} / hari @if ($l['kind'] === 'package')· Paket @endif</p></div>
                                <form method="post" action="{{ route('cart.remove', $l['key']) }}">@csrf @method('DELETE')<button class="rounded p-1.5 text-ink/40 hover:bg-red-50 hover:text-red-600" aria-label="Hapus"><x-icon name="trash" class="size-4" /></button></form>
                            </div>
                            <div class="mt-auto flex items-end justify-between pt-2">
                                <form method="post" action="{{ route('cart.update', $l['key']) }}" class="inline-flex items-center rounded-md border border-black/15">
                                    @csrf @method('PATCH')
                                    <button name="qty" value="{{ $l['qty'] - 1 }}" class="px-2.5 py-1.5 hover:bg-mist" aria-label="Kurangi">−</button>
                                    <span class="w-9 text-center text-sm font-semibold">{{ $l['qty'] }}</span>
                                    <button name="qty" value="{{ $l['qty'] + 1 }}" class="px-2.5 py-1.5 hover:bg-mist" aria-label="Tambah">+</button>
                                </form>
                                <div class="text-right"><p class="text-sm font-bold">{{ rp($l['subtotal']) }}</p>@if($l['deposit_total'])<p class="text-[11px] text-ink/50">+ deposit {{ rp($l['deposit_total']) }}</p>@endif</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <form method="post" action="{{ route('cart.period') }}" class="card p-5">
                @csrf
                <h2 class="mb-3 text-sm font-bold">Periode Sewa</h2>
                @php($p = $summary['period'][0] ?? now()->addDay()->setTime(9, 0)) @php($rt = $summary['period'][1] ?? now()->addDays(2)->setTime(9, 0))
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div><label class="label">Tanggal ambil</label><input type="date" name="pickup_date" value="{{ old('pickup_date', $p->format('Y-m-d')) }}" min="{{ now()->toDateString() }}" class="input" required></div>
                    <div><label class="label">Jam ambil</label><select name="pickup_time" class="input">@foreach ($times as $t)<option @selected($t === $p->format('H:i'))>{{ $t }}</option>@endforeach</select></div>
                    <div><label class="label">Tanggal kembali</label><input type="date" name="return_date" value="{{ old('return_date', $rt->format('Y-m-d')) }}" class="input" required></div>
                    <div><label class="label">Jam kembali</label><select name="return_time" class="input">@foreach ($times as $t)<option @selected($t === $rt->format('H:i'))>{{ $t }}</option>@endforeach</select></div>
                </div>
                <div class="mt-3 flex items-center justify-between"><p class="text-xs text-ink/55">@if($summary['period'])Durasi {{ $summary['days'] }} hari @else Periode belum dipilih @endif</p><button class="btn-outline btn-sm">Perbarui</button></div>
            </form>
        </div>

        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            <form method="post" action="{{ route('cart.voucher') }}" class="card p-5">
                @csrf <label class="label" for="vc">Kode voucher</label>
                <div class="flex gap-2"><input id="vc" name="code" value="{{ session('rb_cart.voucher') }}" class="input uppercase" placeholder="RAINBASE10"><button class="btn-moss">Pakai</button></div>
                @if ($summary['voucher'])<p class="mt-2 text-xs text-moss-700">✓ {{ $summary['voucher']->title }} diterapkan.</p>@endif
                @if ($summary['voucher_error'])<p class="field-error">{{ $summary['voucher_error'] }}</p>@endif
            </form>
            <div class="card p-5"><h2 class="mb-4 text-sm font-bold">Ringkasan Pesanan</h2>
                <x-order-summary :summary="$summary" />
                @auth
                    <a href="{{ route('checkout') }}" class="btn-primary btn-block mt-5 {{ $summary['issues'] || ! $summary['period'] ? 'pointer-events-none opacity-50' : '' }}">Checkout <x-icon name="arrow-right" class="size-4" /></a>
                @else
                    <button type="button" @click="$dispatch('open-auth', { tab: 'login', redirect: '{{ route('checkout') }}' })"
                        class="btn-primary btn-block mt-5" {{ $summary['issues'] || ! $summary['period'] ? 'disabled' : '' }}>Checkout <x-icon name="arrow-right" class="size-4" /></button>
                @endauth
                <p class="mt-3 text-center text-[11px] text-ink/50">Ongkir antar dihitung di halaman checkout.</p>
            </div>
        </aside>
    </div>
    @endif
</div>
@endsection
