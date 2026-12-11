@extends('layouts.auth')
@section('title', 'Daftar')
@section('content')
<h1 class="text-2xl font-extrabold">Buat Akun</h1>
<p class="mt-1 text-sm text-ink/60">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-forest hover:underline">Masuk</a></p>
<form method="post" class="mt-7 space-y-4">
    @csrf
    <div><label class="label" for="name">Nama lengkap</label><input id="name" name="name" value="{{ old('name') }}" class="input" required autocomplete="name">@error('name')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div><label class="label" for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" class="input" required autocomplete="email">@error('email')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div>
        <label class="label" for="phone">Nomor WhatsApp</label>
        <input id="phone" name="phone" value="{{ old('phone') }}" class="input" placeholder="081234567890" inputmode="tel" required>
        <p class="mt-1 text-[11px] text-ink/55">Digunakan untuk notifikasi jadwal &amp; pengingat pengembalian via WhatsApp.</p>
        @error('phone')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div x-data="{ show: false }">
            <label class="label" for="password">Kata sandi</label>
            <div class="relative">
                <input id="password" :type="show ? 'text' : 'password'" name="password" class="input pr-10" required autocomplete="new-password">
                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 grid w-10 place-items-center text-ink/50 hover:text-forest" :aria-label="show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'">
                    <x-icon name="eye" x-show="!show" class="size-4" />
                    <x-icon name="eye-off" x-show="show" x-cloak class="size-4" />
                </button>
            </div>
            @error('password')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div x-data="{ show: false }">
            <label class="label" for="pc">Ulangi kata sandi</label>
            <div class="relative">
                <input id="pc" :type="show ? 'text' : 'password'" name="password_confirmation" class="input pr-10" required autocomplete="new-password">
                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 grid w-10 place-items-center text-ink/50 hover:text-forest" :aria-label="show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'">
                    <x-icon name="eye" x-show="!show" class="size-4" />
                    <x-icon name="eye-off" x-show="show" x-cloak class="size-4" />
                </button>
            </div>
        </div>
    </div>
    <button class="btn-primary btn-block">Daftar</button>
</form>
@endsection
