@extends('layouts.app')
@section('title', 'Beranda')
@section('content')
{{-- Hero --}}
<section class="relative isolate overflow-hidden bg-forest">
    <img src="{{ asset('images/hero.jpg') }}" alt="Tenda camping di hutan pinus Bogor" class="absolute inset-0 -z-10 size-full object-cover object-center opacity-80">
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-[#1c2f26]/92 via-forest/65 to-forest/15"></div>
    <div class="container-page py-16 sm:py-24 lg:py-28">
        <div class="max-w-xl">
            <h1 class="text-3xl font-extrabold leading-[1.08] tracking-tight text-white sm:text-5xl">Rainbase Outdoor</h1>
            <p class="mt-3 flex items-center gap-1.5 text-sm font-medium text-white/90">
                <x-icon name="pin" class="size-4 shrink-0 text-mist" /> Bogor · Melayani area Jabodetabek
            </p>
            <form action="{{ route('catalog') }}" class="mt-6 flex items-center overflow-hidden rounded-md bg-white p-1 shadow-lg ring-1 ring-black/5">
                <label class="flex flex-1 items-center gap-2 px-3">
                    <span class="sr-only">Cari perlengkapan</span>
                    <input name="q" placeholder="Cari tenda, carrier, sleeping bag…" class="w-full border-0 bg-transparent py-2 text-sm text-ink placeholder:text-ink/45 focus:outline-none focus:ring-0">
                </label>
                <button class="grid size-10 shrink-0 place-items-center rounded bg-forest text-white transition hover:bg-forest-600" aria-label="Cari">
                    <x-icon name="search" class="size-5" />
                </button>
            </form>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <a href="{{ route('catalog') }}" class="inline-flex items-center gap-1.5 rounded-md bg-white/95 px-3.5 py-2 text-xs font-bold text-forest transition hover:bg-white">Jelajahi Katalog <x-icon name="arrow-right" class="size-3.5" /></a>
                <a href="{{ wa_link() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-md border border-white/35 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white backdrop-blur-sm transition hover:bg-white/20"><x-icon name="chat" class="size-4" /> Konsultasi WhatsApp</a>
            </div>
        </div>
    </div>
</section>

{{-- 1. Brand Pilihan (Marquee Seamless) --}}
@if ($marqueeBrands->count())
<section class="border-b border-black/6 bg-white py-6">
    <div class="container-page">
        <div class="mb-3.5 flex items-center justify-between gap-4">
            <h2 class="text-[18px] font-semibold tracking-tight text-ink sm:text-[19px]">Brand Pilihan</h2>
            <a href="{{ route('catalog') }}" class="text-xs font-semibold text-forest transition hover:underline">Semua Brand →</a>
        </div>

        <div class="rb-marquee-wrap relative overflow-hidden py-1.5">
            <div class="rb-marquee-track items-center gap-8 pr-8 sm:gap-12 sm:pr-12">
                @foreach ($marqueeBrands as $b)
                    @php $darkBg = in_array($b->slug, ['eiger', 'consina']); @endphp
                    <a href="{{ route('catalog', ['brand' => [$b->slug]]) }}" title="Lihat produk {{ $b->name }}"
                       class="flex shrink-0 items-center opacity-80 transition duration-200 hover:opacity-100 {{ $darkBg ? 'rounded bg-forest px-2 py-0.5' : '' }}">
                        @if ($b->logoUrl())
                            <img src="{{ $b->logoUrl() }}" alt="{{ $b->name }}" class="h-[22px] w-auto max-w-[105px] object-contain sm:h-7">
                        @else
                            <span class="text-xs font-semibold {{ $darkBg ? 'text-white' : 'text-ink' }}">{{ $b->name }}</span>
                        @endif
                    </a>
                @endforeach
                {{-- Seamless duplicate track for infinite marquee --}}
                @foreach ($marqueeBrands as $b)
                    @php $darkBg = in_array($b->slug, ['eiger', 'consina']); @endphp
                    <a href="{{ route('catalog', ['brand' => [$b->slug]]) }}" aria-hidden="true" tabindex="-1"
                       class="rb-marquee-dup flex shrink-0 items-center opacity-80 transition duration-200 hover:opacity-100 {{ $darkBg ? 'rounded bg-forest px-2 py-0.5' : '' }}">
                        @if ($b->logoUrl())
                            <img src="{{ $b->logoUrl() }}" alt="" class="h-[22px] w-auto max-w-[105px] object-contain sm:h-7">
                        @else
                            <span class="text-xs font-semibold {{ $darkBg ? 'text-white' : 'text-ink' }}">{{ $b->name }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</section>
@endif

{{-- 2. Categories (8 Kategori Utama) --}}
<section class="container-page mt-10">
    <div class="mb-5 flex items-end justify-between">
        <div>
            <h2 class="section-title">Kategori Produk</h2>
            <p class="mt-0.5 text-sm text-ink/60">8 kategori perlengkapan untuk camping, pendakian, dan tektok.</p>
        </div>
        <a href="{{ route('categories') }}" class="text-sm font-semibold text-forest transition hover:underline">Semua Kategori →</a>
    </div>
    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4 sm:gap-3 lg:grid-cols-8">
        @foreach ($categories as $c)
            <a href="{{ route('category', $c) }}" class="group flex flex-col items-center gap-2 rounded-lg border border-black/8 bg-white p-2.5 text-center shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-forest/35 hover:shadow-md">
                <span class="block aspect-[4/3] w-full overflow-hidden rounded-md bg-mist p-1.5">
                    <img src="{{ $c->imageUrl() }}" alt="{{ $c->name }}" onerror="this.onerror=null;this.src='{{ asset('images/placeholder.svg') }}'" class="size-full object-contain transition duration-300 group-hover:scale-[1.05]">
                </span>
                <span class="text-xs font-bold leading-tight text-ink transition-colors group-hover:text-forest">{{ $c->name }}</span>
                <span class="-mt-1 text-[11px] text-ink/50">{{ $c->products_count }} produk</span>
            </a>
        @endforeach
    </div>
</section>

{{-- 3. Recommended --}}
<section class="container-page mt-14">
    <div class="mb-5 flex items-end justify-between">
        <div>
            <h2 class="section-title">Produk Rekomendasi</h2>
            <p class="mt-0.5 text-sm text-ink/60">Pilihan teruji untuk camp ground dan pendakian.</p>
        </div>
        <a href="{{ route('catalog', ['sort' => 'populer']) }}" class="text-sm font-semibold text-forest transition hover:underline">Lihat Semua →</a>
    </div>
    <div class="grid grid-cols-2 gap-3.5 sm:gap-4 lg:grid-cols-4">@foreach ($recommended as $p)<x-product-card :product="$p" />@endforeach</div>
</section>

{{-- 4. Newest --}}
<section class="container-page mt-14">
    <div class="mb-5 flex items-end justify-between">
        <div>
            <h2 class="section-title">Produk Terbaru</h2>
            <p class="mt-0.5 text-sm text-ink/60">Perlengkapan terbaru yang siap disewa di Rainbase Outdoor.</p>
        </div>
        <a href="{{ route('catalog') }}" class="text-sm font-semibold text-forest transition hover:underline">Semua Produk →</a>
    </div>
    <div class="grid grid-cols-2 gap-3.5 sm:gap-4 lg:grid-cols-4">@foreach ($newest as $p)<x-product-card :product="$p" />@endforeach</div>
</section>

{{-- 5. Packages (Camping & Tektok) --}}
<section class="container-page mt-14">
    <div class="relative overflow-hidden rounded-xl bg-forest p-6 sm:p-8">
        <img src="{{ asset('images/hero.jpg') }}" alt="" class="absolute inset-y-0 right-0 h-full w-2/3 object-cover opacity-30">
        <div class="absolute inset-0 bg-gradient-to-r from-forest via-forest/95 to-forest/45"></div>
        <div class="relative flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-extrabold text-white sm:text-2xl">Paket Camping &amp; Tektok</h2>
                <p class="mt-1 text-sm text-white/75">Paket siap pakai sesuai jumlah pendaki dan durasi perjalanan.</p>
            </div>
            <a href="{{ route('packages') }}" class="btn bg-white text-forest hover:bg-mist">Lihat Paket <x-icon name="arrow-right" class="size-4" /></a>
        </div>
        <div class="relative mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($packages as $pk)
                <a href="{{ route('package', $pk) }}" class="group rounded-lg border border-white/15 bg-white/10 p-4 backdrop-blur-sm transition duration-200 hover:-translate-y-0.5 hover:bg-white/15">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-white">{{ $pk->name }}</h3>
                        <span class="rounded bg-white/15 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-white">{{ ($pk->category ?? 'camping') === 'tektok' ? 'Tektok' : 'Camping' }}</span>
                    </div>
                    <p class="mt-1 text-xs text-white/70">{{ $pk->items->count() }} jenis perlengkapan</p>
                    <p class="mt-3 tabular-nums text-sm font-extrabold text-white">{{ rp($pk->price_per_day) }} <span class="text-xs font-normal text-white/65">/ hari</span></p>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- Promo --}}
@if ($vouchers->count())
<section class="container-page mt-14">
    <div class="mb-5">
        <h2 class="section-title">Promo &amp; Voucher</h2>
    </div>
    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($vouchers as $v)
            <div class="flex items-center justify-between gap-4 rounded-lg border border-forest/15 bg-mist p-5 transition hover:border-forest/30">
                <div class="flex items-start gap-3.5">
                    <span class="grid size-10 shrink-0 place-items-center rounded-md bg-forest text-white"><x-icon name="tag" /></span>
                    <div><h3 class="text-sm font-bold text-ink">{{ $v->title }}</h3><p class="mt-0.5 text-xs leading-relaxed text-ink/65">{{ $v->description }}</p></div>
                </div>
                <div class="shrink-0 rounded border border-dashed border-forest/40 bg-white px-3 py-1.5 text-center"><p class="text-[10px] font-medium uppercase text-ink/50">Kode</p><p class="text-sm font-extrabold tracking-wider text-forest">{{ $v->code }}</p></div>
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- How to rent --}}
<section id="cara-sewa" class="mt-14 border-y border-black/5 bg-mist-50 py-14">
    <div class="container-page">
        <h2 class="section-title mb-8">Cara Menyewa</h2>
        <ol class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['Pilih perlengkapan', 'Telusuri katalog, pilih tanggal dan jam sewa, lalu masukkan ke keranjang.'],
                ['Checkout & bayar', 'Pilih Ambil Sendiri atau Delivery Rainbase, lalu bayar DP 50% atau lunas.'],
                ['Ambil atau diantar', 'Ambil di lokasi Bogor atau tunggu pengantaran kurir Rainbase sesuai jadwal.'],
                ['Kembalikan', 'Return Mandiri atau Pickup oleh Rainbase. Deposit dikembalikan setelah pemeriksaan.']
            ] as $i => [$t, $d])
                <li class="relative border-l-2 border-moss/40 pl-5">
                    <span class="absolute -left-3 top-0 grid size-6 place-items-center rounded-full bg-forest text-xs font-bold text-white">{{ $i + 1 }}</span>
                    <h3 class="text-sm font-bold text-ink">{{ $t }}</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-ink/65">{{ $d }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- Location --}}
<section class="container-page mt-14">
    <div class="mb-5">
        <h2 class="section-title">Lokasi Rainbase Outdoor</h2>
        <p class="mt-0.5 text-sm text-ink/60">Melayani pengambilan di Bogor dan pengiriman area Bogor &amp; Jabodetabek.</p>
    </div>
    <div class="grid gap-4 lg:grid-cols-5">
        <x-map class="h-72 lg:col-span-3 lg:h-auto lg:min-h-80" />
        <div class="rounded-lg border border-forest/10 bg-mist p-6 lg:col-span-2">
            <h3 class="text-lg font-bold text-ink">Rainbase Outdoor</h3>
            <p class="mt-0.5 text-sm text-ink/70">Bogor, Jawa Barat</p>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex gap-2.5"><x-icon name="pin" class="mt-0.5 size-4 shrink-0 text-forest" /><dd>{{ setting('address') }} @if(setting('address_is_temporary') === '1')<span class="badge ml-1 bg-amber-50 text-amber-800 ring-amber-200">Alamat sementara</span>@endif</dd></div>
                <div class="flex gap-2.5"><x-icon name="truck" class="mt-0.5 size-4 shrink-0 text-forest" /><dd>Layanan: {{ setting('service_coverage') }}</dd></div>
                <div class="flex gap-2.5"><x-icon name="clock" class="mt-0.5 size-4 shrink-0 text-forest" /><dd class="whitespace-pre-line">{{ setting('operating_hours') }}</dd></div>
            </dl>
            <div class="mt-5 flex flex-wrap gap-2">
                <a class="btn-primary btn-sm" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination={{ setting('map_lat') }},{{ setting('map_lng') }}">Petunjuk Arah</a>
                <a class="btn-sm btn border border-forest/20 bg-white text-forest hover:bg-mist-50" target="_blank" rel="noopener" href="{{ wa_link() }}"><x-icon name="chat" class="size-4" /> Tanya via WhatsApp</a>
            </div>
        </div>
    </div>
</section>
@endsection
