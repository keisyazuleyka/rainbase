<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>@yield('title', 'Dashboard') - Rainbase Outdoor</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-mist-50 text-ink antialiased"
      x-data="{
          side: false,
          collapsed: localStorage.getItem('rb_side_collapsed') === '1',
          toggleCollapse() {
              this.collapsed = !this.collapsed;
              localStorage.setItem('rb_side_collapsed', this.collapsed ? '1' : '0');
          }
      }">
@php
    $u = auth()->user();
    $isAdmin = $u->isAdmin();
    $unreadCount = \App\Models\AppNotification::where('audience', 'admin')->whereNull('read_at')->count();
    $recentNotifs = \App\Models\AppNotification::where('audience', 'admin')->latest('id')->limit(5)->get();
@endphp

<div class="flex min-h-screen">
    {{-- Mobile backdrop --}}
    <div x-show="side" x-cloak @click="side = false" class="fixed inset-0 z-40 bg-ink/45 backdrop-blur-[1px] lg:hidden"></div>

    {{-- Sneat-inspired Light Sidebar (White surface, Forest Green #253D32 active state) --}}
    <aside :class="[
            side ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
            collapsed ? 'lg:w-[76px]' : 'lg:w-64'
        ]"
        class="fixed inset-y-0 left-0 z-50 flex w-64 shrink-0 flex-col border-r border-black/8 bg-white transition-all duration-200 lg:sticky lg:top-0 lg:h-screen">

        {{-- Brand header --}}
        <div class="flex h-16 items-center justify-between border-b border-black/8 px-4">
            <a href="{{ $isAdmin ? route('admin.dashboard') : route('staff.dashboard') }}" class="flex items-center overflow-hidden">
                <span x-show="!collapsed"><x-logo :light="false" size="h-8" /></span>
                <span x-show="collapsed" x-cloak class="mx-auto"><img src="{{ asset('favicon.svg') }}" alt="Rainbase" class="size-8"></span>
            </a>
            <button type="button" @click="toggleCollapse()" class="hidden rounded-md p-1.5 text-ink/50 hover:bg-mist hover:text-forest lg:block" aria-label="Ciutkan sidebar">
                <x-icon name="menu" class="size-4" />
            </button>
            <button type="button" @click="side = false" class="rounded-md p-1.5 text-ink/60 lg:hidden" aria-label="Tutup menu">
                <x-icon name="x" class="size-5" />
            </button>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 py-4 text-[13.5px]" aria-label="Navigasi Panel">
            @php
                $navCls = fn (bool $active) => 'group flex items-center gap-3 rounded-md px-3 py-2.5 font-medium transition duration-150 ' .
                    ($active ? 'bg-forest text-white shadow-xs' : 'text-ink/75 hover:bg-mist hover:text-forest');
                $icoCls = fn (bool $active) => 'size-[18px] shrink-0 ' . ($active ? 'text-white' : 'text-moss-700 group-hover:text-forest');
            @endphp

            @if ($isAdmin)
                <p x-show="!collapsed" class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-ink/40">Overview</p>
                <a href="{{ route('admin.dashboard') }}" class="{{ $navCls(request()->routeIs('admin.dashboard')) }}" title="Dashboard">
                    <x-icon name="home" class="{{ $icoCls(request()->routeIs('admin.dashboard')) }}" /><span x-show="!collapsed" class="truncate">Dashboard</span>
                </a>

                <p x-show="!collapsed" class="px-3 pb-1 pt-4 text-[10px] font-bold uppercase tracking-wider text-ink/40">Rental Management</p>
                <a href="{{ route('staff.bookings') }}" class="{{ $navCls(request()->routeIs('staff.bookings*')) }}" title="Booking">
                    <x-icon name="calendar" class="{{ $icoCls(request()->routeIs('staff.bookings*')) }}" /><span x-show="!collapsed" class="truncate">Booking</span>
                </a>
                <a href="{{ route('admin.customers') }}" class="{{ $navCls(request()->routeIs('admin.customers*') || request()->routeIs('staff.customers*')) }}" title="Pelanggan">
                    <x-icon name="users" class="{{ $icoCls(request()->routeIs('admin.customers*') || request()->routeIs('staff.customers*')) }}" /><span x-show="!collapsed" class="truncate">Pelanggan</span>
                </a>
                <a href="{{ route('admin.deposits') }}" class="{{ $navCls(request()->routeIs('admin.deposits')) }}" title="Deposit">
                    <x-icon name="banknotes" class="{{ $icoCls(request()->routeIs('admin.deposits')) }}" /><span x-show="!collapsed" class="truncate">Deposit</span>
                </a>

                <p x-show="!collapsed" class="px-3 pb-1 pt-4 text-[10px] font-bold uppercase tracking-wider text-ink/40">Inventory</p>
                <a href="{{ route('admin.products.index') }}" class="{{ $navCls(request()->routeIs('admin.products*')) }}" title="Produk">
                    <x-icon name="box" class="{{ $icoCls(request()->routeIs('admin.products*')) }}" /><span x-show="!collapsed" class="truncate">Produk</span>
                </a>
                <a href="{{ route('admin.categories.index') }}" class="{{ $navCls(request()->routeIs('admin.categories*')) }}" title="Kategori">
                    <x-icon name="tag" class="{{ $icoCls(request()->routeIs('admin.categories*')) }}" /><span x-show="!collapsed" class="truncate">Kategori</span>
                </a>
                <a href="{{ route('admin.brands.index') }}" class="{{ $navCls(request()->routeIs('admin.brands*')) }}" title="Brand">
                    <x-icon name="tag" class="{{ $icoCls(request()->routeIs('admin.brands*')) }}" /><span x-show="!collapsed" class="truncate">Brand Outdoor</span>
                </a>
                <a href="{{ route('admin.product-types.index') }}" class="{{ $navCls(request()->routeIs('admin.product-types*')) }}" title="Jenis Produk">
                    <x-icon name="clipboard" class="{{ $icoCls(request()->routeIs('admin.product-types*')) }}" /><span x-show="!collapsed" class="truncate">Jenis Produk</span>
                </a>
                <a href="{{ route('admin.inventory') }}" class="{{ $navCls(request()->routeIs('admin.inventory*')) }}" title="Unit Barang">
                    <x-icon name="shield" class="{{ $icoCls(request()->routeIs('admin.inventory*')) }}" /><span x-show="!collapsed" class="truncate">Unit Barang &amp; Stok</span>
                </a>
                <a href="{{ route('admin.maintenance') }}" class="{{ $navCls(request()->routeIs('admin.maintenance*')) }}" title="Maintenance">
                    <x-icon name="wrench" class="{{ $icoCls(request()->routeIs('admin.maintenance*')) }}" /><span x-show="!collapsed" class="truncate">Maintenance</span>
                </a>
                <a href="{{ route('admin.damages') }}" class="{{ $navCls(request()->routeIs('admin.damages*')) }}" title="Kerusakan & Hilang">
                    <x-icon name="alert" class="{{ $icoCls(request()->routeIs('admin.damages*')) }}" /><span x-show="!collapsed" class="truncate">Kerusakan &amp; Hilang</span>
                </a>

                <p x-show="!collapsed" class="px-3 pb-1 pt-4 text-[10px] font-bold uppercase tracking-wider text-ink/40">Delivery &amp; Return</p>
                <a href="{{ route('staff.deliveries') }}" class="{{ $navCls(request()->routeIs('staff.deliveries*')) }}" title="Pengelolaan Delivery">
                    <x-icon name="truck" class="{{ $icoCls(request()->routeIs('staff.deliveries*')) }}" /><span x-show="!collapsed" class="truncate">Pengelolaan Delivery</span>
                </a>
                <a href="{{ route('staff.returns') }}" class="{{ $navCls(request()->routeIs('staff.returns')) }}" title="Pengembalian Barang">
                    <x-icon name="return" class="{{ $icoCls(request()->routeIs('staff.returns')) }}" /><span x-show="!collapsed" class="truncate">Pengembalian Barang</span>
                </a>
                <a href="{{ route('admin.settings') }}#zona-delivery" class="{{ $navCls(false) }}" title="Tarif Delivery">
                    <x-icon name="pin" class="{{ $icoCls(false) }}" /><span x-show="!collapsed" class="truncate">Tarif Delivery</span>
                </a>

                <p x-show="!collapsed" class="px-3 pb-1 pt-4 text-[10px] font-bold uppercase tracking-wider text-ink/40">Marketing</p>
                <a href="{{ route('admin.packages.index') }}" class="{{ $navCls(request()->routeIs('admin.packages*')) }}" title="Paket Camping">
                    <x-icon name="gift" class="{{ $icoCls(request()->routeIs('admin.packages*')) }}" /><span x-show="!collapsed" class="truncate">Paket Camping</span>
                </a>
                <a href="{{ route('admin.vouchers.index') }}" class="{{ $navCls(request()->routeIs('admin.vouchers*')) }}" title="Promo & Voucher">
                    <x-icon name="tag" class="{{ $icoCls(request()->routeIs('admin.vouchers*')) }}" /><span x-show="!collapsed" class="truncate">Promo &amp; Voucher</span>
                </a>

                <p x-show="!collapsed" class="px-3 pb-1 pt-4 text-[10px] font-bold uppercase tracking-wider text-ink/40">Management</p>
                <a href="{{ route('admin.staff.index') }}" class="{{ $navCls(request()->routeIs('admin.staff*')) }}" title="Staff">
                    <x-icon name="user" class="{{ $icoCls(request()->routeIs('admin.staff*')) }}" /><span x-show="!collapsed" class="truncate">Staff</span>
                </a>
                <a href="{{ route('staff.payments') }}" class="{{ $navCls(request()->routeIs('staff.payments*')) }}" title="Riwayat Transaksi">
                    <x-icon name="card" class="{{ $icoCls(request()->routeIs('staff.payments*')) }}" /><span x-show="!collapsed" class="truncate">Riwayat Transaksi</span>
                </a>
                <a href="{{ route('admin.reports') }}" class="{{ $navCls(request()->routeIs('admin.reports*')) }}" title="Laporan">
                    <x-icon name="clipboard" class="{{ $icoCls(request()->routeIs('admin.reports*')) }}" /><span x-show="!collapsed" class="truncate">Laporan</span>
                </a>
                <a href="{{ route('admin.analytics') }}" class="{{ $navCls(request()->routeIs('admin.analytics')) }}" title="Analytics">
                    <x-icon name="chart" class="{{ $icoCls(request()->routeIs('admin.analytics')) }}" /><span x-show="!collapsed" class="truncate">Analytics</span>
                </a>
                <a href="{{ route('admin.settings') }}" class="{{ $navCls(request()->routeIs('admin.settings')) }}" title="Business Settings">
                    <x-icon name="cog" class="{{ $icoCls(request()->routeIs('admin.settings')) }}" /><span x-show="!collapsed" class="truncate">Business Settings</span>
                </a>
            @else
                <p x-show="!collapsed" class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-ink/40">Overview</p>
                <a href="{{ route('staff.dashboard') }}" class="{{ $navCls(request()->routeIs('staff.dashboard')) }}">
                    <x-icon name="home" class="{{ $icoCls(request()->routeIs('staff.dashboard')) }}" /><span x-show="!collapsed" class="truncate">Dashboard</span>
                </a>

                <p x-show="!collapsed" class="px-3 pb-1 pt-4 text-[10px] font-bold uppercase tracking-wider text-ink/40">Rental Operations</p>
                <a href="{{ route('staff.bookings') }}" class="{{ $navCls(request()->routeIs('staff.bookings*') && request('status') !== 'confirmed') }}">
                    <x-icon name="calendar" class="{{ $icoCls(request()->routeIs('staff.bookings*') && request('status') !== 'confirmed') }}" /><span x-show="!collapsed" class="truncate">Booking Masuk</span>
                </a>
                <a href="{{ route('staff.bookings', ['status' => 'confirmed']) }}" class="{{ $navCls(request()->routeIs('staff.bookings') && request('status') === 'confirmed') }}">
                    <x-icon name="box" class="{{ $icoCls(request()->routeIs('staff.bookings') && request('status') === 'confirmed') }}" /><span x-show="!collapsed" class="truncate">Persiapan Barang</span>
                </a>
                <a href="{{ route('staff.pickups') }}" class="{{ $navCls(request()->routeIs('staff.pickups')) }}">
                    <x-icon name="clipboard" class="{{ $icoCls(request()->routeIs('staff.pickups')) }}" /><span x-show="!collapsed" class="truncate">Pickup</span>
                </a>
                <a href="{{ route('staff.returns') }}" class="{{ $navCls(request()->routeIs('staff.returns')) }}">
                    <x-icon name="return" class="{{ $icoCls(request()->routeIs('staff.returns')) }}" /><span x-show="!collapsed" class="truncate">Pengembalian</span>
                </a>

                <p x-show="!collapsed" class="px-3 pb-1 pt-4 text-[10px] font-bold uppercase tracking-wider text-ink/40">Delivery</p>
                <a href="{{ route('staff.deliveries') }}" class="{{ $navCls(request()->routeIs('staff.deliveries*')) }}">
                    <x-icon name="truck" class="{{ $icoCls(request()->routeIs('staff.deliveries*')) }}" /><span x-show="!collapsed" class="truncate">Pengelolaan Delivery</span>
                </a>

                <p x-show="!collapsed" class="px-3 pb-1 pt-4 text-[10px] font-bold uppercase tracking-wider text-ink/40">Transactions</p>
                <a href="{{ route('staff.payments') }}" class="{{ $navCls(request()->routeIs('staff.payments*')) }}">
                    <x-icon name="card" class="{{ $icoCls(request()->routeIs('staff.payments*')) }}" /><span x-show="!collapsed" class="truncate">Riwayat Transaksi</span>
                </a>
            @endif
        </nav>

        <div class="border-t border-black/8 p-3 text-[13px]">
            <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium text-ink/70 hover:bg-mist hover:text-forest">
                <x-icon name="external" class="size-[18px] shrink-0 text-moss-700" /><span x-show="!collapsed" class="truncate">Lihat Website</span>
            </a>
            <form method="post" action="{{ route('logout') }}">@csrf
                <button class="flex w-full items-center gap-3 rounded-md px-3 py-2 text-left font-medium text-red-700 hover:bg-red-50">
                    <x-icon name="logout" class="size-[18px] shrink-0" /><span x-show="!collapsed" class="truncate">Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="flex min-w-0 flex-1 flex-col">
        {{-- Sneat Topbar --}}
        <header class="sticky top-0 z-30 px-4 pt-3 sm:px-6">
            <div class="flex h-14 items-center justify-between gap-3 rounded-lg border border-black/8 bg-white/95 px-4 shadow-xs backdrop-blur-sm">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" class="rounded-md p-1.5 text-ink/70 hover:bg-mist lg:hidden" @click="side = true" aria-label="Buka menu">
                        <x-icon name="menu" />
                    </button>
                    <div class="min-w-0">
                        <h1 class="truncate text-sm font-bold text-ink sm:text-base">@yield('heading', 'Dashboard')</h1>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <form action="{{ route('staff.bookings') }}" method="get" class="hidden md:block">
                        <label class="relative block">
                            <x-icon name="search" class="absolute left-2.5 top-1/2 size-3.5 -translate-y-1/2 text-ink/40" />
                            <input name="q" placeholder="Cari kode booking…" class="w-48 rounded-md border border-black/10 bg-mist-50 py-1.5 pl-8 pr-3 text-xs focus:border-forest focus:bg-white focus:outline-none">
                        </label>
                    </form>

                    {{-- Notifications Dropdown --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = !open" class="relative rounded-md p-2 text-ink/70 hover:bg-mist hover:text-forest" aria-label="Notifikasi">
                            <x-icon name="bell" class="size-5" />
                            @if ($unreadCount)<span class="absolute right-1.5 top-1.5 size-2 rounded-full bg-red-600"></span>@endif
                        </button>
                        <div x-show="open" x-cloak x-transition class="absolute right-0 mt-2 w-80 rounded-lg border border-black/10 bg-white shadow-lg">
                            <div class="flex items-center justify-between border-b border-black/8 px-4 py-2.5">
                                <span class="text-xs font-bold">Notifikasi ({{ $unreadCount }} baru)</span>
                                <a href="{{ route('staff.notifications') }}" class="text-xs font-semibold text-forest hover:underline">Lihat semua</a>
                            </div>
                            <div class="max-h-72 divide-y divide-black/5 overflow-y-auto">
                                @forelse ($recentNotifs as $n)
                                    <a href="{{ $n->url ?? route('staff.notifications') }}" class="block px-4 py-2.5 text-xs hover:bg-mist-50 {{ $n->read_at ? '' : 'bg-mist-50/80' }}">
                                        <p class="font-semibold text-ink">{{ $n->title }}</p>
                                        <p class="mt-0.5 text-ink/60 line-clamp-2">{{ $n->body }}</p>
                                    </a>
                                @empty
                                    <p class="p-4 text-center text-xs text-ink/50">Belum ada notifikasi.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- Profile Dropdown --}}
                    <div class="relative" x-data="{ prof: false }" @click.outside="prof = false">
                        <button type="button" @click="prof = !prof" class="flex items-center gap-2 rounded-md border-l border-black/10 pl-3 text-left text-xs hover:opacity-85">
                            <span class="grid size-8 place-items-center rounded-full bg-forest text-xs font-bold text-white">{{ strtoupper(substr($u->name, 0, 1)) }}</span>
                            <span class="hidden sm:block leading-tight">
                                <span class="block font-bold text-ink">{{ $u->name }}</span>
                                <span class="block text-[10px] font-semibold uppercase tracking-wider text-moss-700">{{ $u->role }}</span>
                            </span>
                        </button>
                        <div x-show="prof" x-cloak x-transition class="absolute right-0 mt-2 w-48 rounded-lg border border-black/10 bg-white py-1.5 text-xs shadow-lg">
                            <a href="{{ route('home') }}" target="_blank" class="block px-4 py-2 hover:bg-mist-50">Lihat Website</a>
                            @if($isAdmin)<a href="{{ route('admin.settings') }}" class="block px-4 py-2 hover:bg-mist-50">Business Settings</a>@endif
                            <form method="post" action="{{ route('logout') }}">@csrf
                                <button class="block w-full px-4 py-2 text-left text-red-700 hover:bg-red-50">Keluar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        @include('partials.flash')

        <main class="flex-1 p-4 sm:p-6">
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
