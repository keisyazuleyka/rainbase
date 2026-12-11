@props(['class' => 'h-72'])
@php($lat = setting('map_lat')) @php($lng = setting('map_lng'))
<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-lg border border-black/10 bg-mist '.$class]) }}>
    <iframe title="Lokasi Rainbase Outdoor" class="size-full" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
        src="https://maps.google.com/maps?q={{ $lat }},{{ $lng }}&z=15&output=embed"></iframe>
</div>
