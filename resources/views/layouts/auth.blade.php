<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') â€” Rainbase Outdoor</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
<div class="grid min-h-screen lg:grid-cols-2">
    <div class="relative hidden bg-forest lg:block">
        <img src="{{ asset('images/hero.jpg') }}" alt="" class="absolute inset-0 size-full object-cover opacity-60">
        <div class="relative flex h-full flex-col justify-between bg-forest/50 p-10">
            <a href="{{ route('home') }}"><x-logo size="h-10" /></a>
            <p class="max-w-sm text-sm text-white/80">Booking perlengkapan camping dari Bogor untuk Jabodetabek.</p>
        </div>
    </div>
    <div class="flex items-center justify-center bg-white px-5 py-10">
        <div class="w-full max-w-md">
            <a href="{{ route('home') }}" class="mb-8 inline-block lg:hidden"><x-logo :light="false" /></a>
            @yield('content')
        </div>
    </div>
</div>
</body>
</html>
