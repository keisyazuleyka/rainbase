@extends('layouts.auth')
@section('title', 'Masuk')
@section('content')
<h1 class="text-2xl font-extrabold">Masuk</h1>
<p class="mt-1 text-sm text-ink/60">Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-forest hover:underline">Daftar</a></p>
<form method="post" class="mt-7 space-y-4">
    @csrf
    <div><label class="label" for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" class="input" required autofocus autocomplete="email">@error('email')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div x-data="{ show: false }">
        <label class="label" for="password">Kata sandi</label>
        <div class="relative">
            <input id="password" :type="show ? 'text' : 'password'" name="password" class="input pr-10" required autocomplete="current-password">
            <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 grid w-10 place-items-center text-ink/50 hover:text-forest" :aria-label="show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'">
                <x-icon name="eye" x-show="!show" class="size-4" />
                <x-icon name="eye-off" x-show="show" x-cloak class="size-4" />
            </button>
        </div>
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="rounded border-black/30 text-forest focus:ring-forest"> Ingat saya</label>
    <button class="btn-primary btn-block">Masuk</button>
</form>
@endsection
