<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>@yield('title', 'Rainbase Outdoor') | Rental Perlengkapan Outdoor Bogor</title>
    <meta name="description" content="@yield('description', 'Sewa tenda, carrier, dan perlengkapan camping di Bogor dan Jabodetabek. Booking online, ambil di lokasi atau diantar.')">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-screen flex-col bg-white text-ink" x-data="{ nav: false, searchOpen: false, scrolled: false }" @scroll.window="scrolled = window.scrollY > 12">
@php($cartCount = app(\App\Services\CartService::class)->count())
@php($links = [['Beranda', route('home'), 'home'], ['Kategori', route('categories'), 'kategori*'], ['Paket Camping', route('packages'), 'paket-camping*'], ['Lokasi', route('location'), 'lokasi']])

<header class="sticky top-0 z-40 border-b border-black/8 bg-white/95 backdrop-blur-sm transition-shadow duration-200" :class="scrolled ? 'shadow-sm' : ''">
    <div class="container-page flex h-16 items-center gap-4 lg:gap-8">
        <a href="{{ route('home') }}" aria-label="Rainbase Outdoor"><x-logo :light="false" /></a>

        <nav class="hidden items-center gap-7 lg:flex" aria-label="Navigasi utama">
            @foreach ($links as [$label, $url, $match])
                <a href="{{ $url }}" class="nav-link {{ request()->routeIs('home') && $match === 'home' ? 'active' : (($match !== 'home' && request()->is($match)) ? 'active' : '') }}">{{ $label }}</a>
            @endforeach
        </nav>

        <div class="ml-auto flex items-center gap-1.5">
            <button type="button" @click="searchOpen = !searchOpen" class="grid size-9 place-items-center rounded-md text-ink/75 transition hover:bg-mist hover:text-forest" aria-label="Cari perlengkapan">
                <x-icon name="search" class="size-5" />
            </button>

            <a href="{{ route('cart') }}" class="relative grid size-9 place-items-center rounded-md text-ink/75 transition hover:bg-mist hover:text-forest" aria-label="Keranjang">
                <x-icon name="cart" class="size-5" />
                @if ($cartCount)<span class="absolute right-0.5 top-0.5 grid size-4 place-items-center rounded-full bg-forest text-[10px] font-bold text-white">{{ $cartCount }}</span>@endif
            </a>

            @auth
                <div class="relative" x-data="{ o: false }" @click.outside="o = false">
                    <button @click="o = !o" class="flex items-center gap-2 rounded-md p-2 text-ink/80 hover:bg-mist hover:text-forest" aria-label="Akun">
                        <x-icon name="user" /><span class="hidden text-sm font-medium sm:block">{{ \Illuminate\Support\Str::words(auth()->user()->name, 1, '') }}</span>
                    </button>
                    <div x-show="o" x-cloak x-transition.opacity class="absolute right-0 mt-2 w-52 rounded-lg border border-black/10 bg-white py-1.5 text-sm shadow-lg">
                        <a class="block px-4 py-2 hover:bg-mist-50" href="{{ auth()->user()->homeRoute() }}">{{ auth()->user()->isCustomer() ? 'Dashboard Saya' : 'Panel '.ucfirst(auth()->user()->role) }}</a>
                        @if(auth()->user()->isCustomer())
                            <a class="block px-4 py-2 hover:bg-mist-50" href="{{ route('account.bookings') }}">Riwayat Booking</a>
                            <a class="block px-4 py-2 hover:bg-mist-50" href="{{ route('track') }}">Lacak Pesanan</a>
                            <a class="block px-4 py-2 hover:bg-mist-50" href="{{ route('account.profile') }}">Profil</a>
                        @endif
                        <form method="post" action="{{ route('logout') }}">@csrf<button class="block w-full px-4 py-2 text-left text-red-700 hover:bg-red-50">Keluar</button></form>
                    </div>
                </div>
            @else
                <button type="button" @click="$dispatch('open-auth', { tab: 'login' })" class="rounded-md p-2 text-ink/75 hover:bg-mist hover:text-forest sm:hidden" aria-label="Masuk"><x-icon name="user" /></button>
                <button type="button" @click="$dispatch('open-auth', { tab: 'login' })" class="ml-1 hidden rounded-md border border-forest/25 bg-white px-3.5 py-1.5 text-sm font-semibold text-forest transition hover:bg-mist sm:block">Masuk</button>
            @endauth
            <button class="rounded-md p-2 text-ink lg:hidden" @click="nav = true" aria-label="Menu"><x-icon name="menu" /></button>
        </div>
    </div>

    <div x-show="searchOpen" x-cloak x-transition class="border-t border-black/8 bg-mist-50 py-3">
        <form action="{{ route('catalog') }}" method="get" class="container-page flex gap-2">
            <input name="q" value="{{ request('q') }}" placeholder="Cari tenda, carrier, sleeping bag…" class="input bg-white" autofocus>
            <button class="btn-primary">Cari</button>
        </form>
    </div>
</header>

<div x-show="nav" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-black/50" @click="nav = false" x-transition.opacity></div>
    <aside class="absolute right-0 top-0 flex h-full w-72 flex-col bg-forest p-5 text-white" x-transition:enter="transition duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0">
        <div class="mb-6 flex items-center justify-between"><x-logo size="h-8" /><button @click="nav = false" aria-label="Tutup"><x-icon name="x" /></button></div>
        <form action="{{ route('catalog') }}" class="mb-4"><input name="q" placeholder="Cari perlengkapan…" class="w-full rounded-md border border-white/20 bg-white/10 px-3 py-2.5 text-sm placeholder:text-white/55"></form>
        <nav class="flex flex-col gap-1">
            @foreach ($links as [$label, $url])<a href="{{ $url }}" class="rounded-md px-3 py-3 text-sm font-medium hover:bg-white/10">{{ $label }}</a>@endforeach
            <a href="{{ route('catalog') }}" class="rounded-md px-3 py-3 text-sm font-medium hover:bg-white/10">Katalog Lengkap</a>
        </nav>
        <div class="mt-auto space-y-2">
            @guest
                <button type="button" @click="nav = false; $dispatch('open-auth', { tab: 'login' })" class="btn-block btn bg-white text-forest">Masuk</button>
                <button type="button" @click="nav = false; $dispatch('open-auth', { tab: 'register' })" class="btn-block btn border border-white/30 text-white">Daftar</button>
            @endguest
            <a href="{{ wa_link() }}" target="_blank" rel="noopener" class="btn-block btn bg-moss text-white"><x-icon name="chat" class="size-4" /> Konsultasi WhatsApp</a>
        </div>
    </aside>
</div>

@include('partials.flash')

<main class="flex-1">@yield('content')</main>

<footer class="mt-20 bg-forest text-white/80">
    <div class="container-page grid gap-10 py-12 md:grid-cols-4">
        <div class="md:col-span-1">
            <x-logo size="h-10" />
            <p class="mt-4 text-sm leading-relaxed text-white/65">Rental perlengkapan outdoor di Bogor. Melayani Bogor dan Jabodetabek.</p>
        </div>
        <div>
            <h3 class="mb-3 text-sm font-semibold text-white">Navigasi</h3>
            <ul class="space-y-2 text-sm">
                @foreach ($links as [$label, $url])<li><a class="hover:text-white" href="{{ $url }}">{{ $label }}</a></li>@endforeach
                <li><a class="hover:text-white" href="{{ route('catalog') }}">Katalog</a></li>
                <li><a class="hover:text-white" href="{{ route('track') }}">Lacak Pesanan</a></li>
            </ul>
        </div>
        <div>
            <h3 class="mb-3 text-sm font-semibold text-white">Bantuan</h3>
            <ul class="space-y-2 text-sm">
                <li><a class="hover:text-white" href="{{ route('home') }}#cara-sewa">Cara Menyewa</a></li>
                <li><a class="hover:text-white" href="{{ route('location') }}#kebijakan">Syarat &amp; Ketentuan</a></li>
                <li><a class="hover:text-white" href="{{ route('location') }}#kebijakan">Denda Keterlambatan</a></li>
                <li><a class="hover:text-white" href="{{ wa_link() }}" target="_blank" rel="noopener">Konsultasi WhatsApp</a></li>
            </ul>
        </div>
        <div>
            <h3 class="mb-3 text-sm font-semibold text-white">Kontak</h3>
            <ul class="space-y-2.5 text-sm">
                <li class="flex gap-2"><x-icon name="pin" class="mt-0.5 size-4 shrink-0 text-moss" />{{ setting('address') }}</li>
                <li class="flex gap-2"><x-icon name="phone" class="size-4 shrink-0 text-moss" />{{ setting('business_phone') }}</li>
                <li class="flex gap-2"><x-icon name="clock" class="mt-0.5 size-4 shrink-0 text-moss" /><span class="whitespace-pre-line">{{ setting('operating_hours') }}</span></li>
            </ul>
        </div>
    </div>
    <div class="border-t border-white/10 py-4 text-center text-xs text-white/50">© {{ date('Y') }} Rainbase Outdoor. Konsultasi via WhatsApp saja - pemesanan hanya melalui website.</div>
</footer>
<x-auth-modal />
@stack('scripts')
</body>
</html>
