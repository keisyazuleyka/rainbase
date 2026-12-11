@extends('layouts.app')
@section('content')
<div class="container-page py-8">
    <div class="grid gap-6 lg:grid-cols-[220px_1fr]">
        <aside>
            <div class="mb-4 hidden lg:block"><p class="text-xs text-ink/50">Halo,</p><p class="font-bold">{{ auth()->user()->name }}</p></div>
            <nav class="flex gap-1 overflow-x-auto rounded-lg border border-black/8 bg-white p-1.5 lg:flex-col lg:overflow-visible" aria-label="Akun">
                @foreach ([['Dashboard', 'account.dashboard', 'home'], ['Booking Saya', 'account.bookings*', 'calendar'], ['Pembayaran', 'account.payments*', 'card'], ['Notifikasi', 'account.notifications', 'bell'], ['Profil', 'account.profile', 'user']] as [$l, $r, $ic])
                    <a href="{{ route(str_replace('*', '', $r)) }}" class="flex shrink-0 items-center gap-2.5 whitespace-nowrap rounded-md px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs($r) && ! ($r === 'account.bookings*' && request()->routeIs('account.bookings.invoice')) ? 'bg-forest text-white' : 'text-ink/75 hover:bg-mist' }}"><x-icon :name="$ic" class="size-4" />{{ $l }}</a>
                @endforeach
                <a href="{{ route('track') }}" class="flex shrink-0 items-center gap-2.5 whitespace-nowrap rounded-md px-3 py-2.5 text-sm font-medium text-ink/75 transition hover:bg-mist"><x-icon name="truck" class="size-4" />Lacak Pesanan</a>
            </nav>
        </aside>
        <div class="min-w-0">@yield('account')</div>
    </div>
</div>
@endsection
