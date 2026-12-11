@props(['light' => true, 'size' => 'h-9', 'variant' => 'horizontal', 'mono' => false])
@php
    $primary = $mono ? 'currentColor' : ($light ? '#FFFFFF' : '#253D32');
    $accent = $mono ? 'currentColor' : ($light ? '#A5B29E' : '#75836C');
    $ridge = $mono ? 'currentColor' : ($light ? 'rgba(255,255,255,0.45)' : 'rgba(37,61,50,0.28)');
@endphp
<span {{ $attributes->merge(['class' => $variant === 'stacked' ? 'inline-flex flex-col items-center gap-2 text-center' : 'inline-flex items-center gap-2.5']) }}>
    <svg class="{{ $size }} w-auto shrink-0" viewBox="0 0 44 38" fill="none" aria-hidden="true">
        <!-- Dew / raindrop above canopy -->
        <path d="M22 3.5c0 0-3.4 4-3.4 6.2a3.4 3.4 0 0 0 6.8 0c0-2.2-3.4-6.2-3.4-6.2Z" fill="{{ $accent }}" @if($mono) opacity=".6" @endif/>
        <!-- Organic arched shelter canopy -->
        <path d="M5.5 29.5C9.2 19.5 15 14 22 14s12.8 5.5 16.5 15.5" stroke="{{ $primary }}" stroke-width="3.2" stroke-linecap="round"/>
        <!-- Inner basecamp entrance -->
        <path d="M13 29.5c2.2-5.4 5.2-8.5 9-8.5s6.8 3.1 9 8.5H13Z" fill="{{ $accent }}" @if($mono) opacity=".4" @endif/>
        <!-- Ground contour -->
        <path d="M3.5 33.5c5.8-1.8 12-2.6 18.5-2.6s12.7.8 18.5 2.6" stroke="{{ $ridge }}" stroke-width="2" stroke-linecap="round"/>
    </svg>
    <span class="flex flex-col leading-none">
        <span class="text-[16px] font-extrabold tracking-[-0.02em] {{ $mono ? '' : ($light ? 'text-white' : 'text-forest') }}">Rainbase</span>
        <span class="mt-0.5 text-[9.5px] font-bold uppercase tracking-[0.26em] {{ $mono ? 'opacity-70' : ($light ? 'text-white/70' : 'text-moss-700') }}">Outdoor</span>
    </span>
</span>
