@extends('layouts.app')
@section('title', 'Lokasi')
@section('content')
<div class="container-page py-10">
    <h1 class="mb-6 text-2xl font-extrabold sm:text-3xl">Lokasi &amp; Kontak</h1>
    <div class="grid gap-5 lg:grid-cols-5">
        <x-map class="h-80 lg:col-span-3 lg:h-[26rem]" />
        <div class="space-y-4 lg:col-span-2">
            <div class="panel">
                <h2 class="font-bold">Rainbase Outdoor</h2><p class="text-sm text-ink/65">Bogor, Jawa Barat</p>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex gap-2"><x-icon name="pin" class="mt-0.5 size-4 shrink-0 text-moss" /><dd>{{ setting('address') }}</dd></div>
                    @if (setting('address_is_temporary') === '1')<div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">Alamat dan titik peta ini bersifat sementara sampai lokasi resmi diumumkan.</div>@endif
                    <div class="flex gap-2"><x-icon name="truck" class="mt-0.5 size-4 shrink-0 text-moss" /><dd><b>Jangkauan:</b> {{ setting('service_coverage') }}</dd></div>
                    <div class="flex gap-2"><x-icon name="clock" class="mt-0.5 size-4 shrink-0 text-moss" /><dd class="whitespace-pre-line">{{ setting('operating_hours') }}</dd></div>
                    <div class="flex gap-2"><x-icon name="phone" class="mt-0.5 size-4 shrink-0 text-moss" /><dd>{{ setting('business_phone') }} · {{ setting('business_email') }}</dd></div>
                </dl>
                <div class="mt-5 grid gap-2 sm:grid-cols-2">
                    <a class="btn-primary" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination={{ setting('map_lat') }},{{ setting('map_lng') }}"><x-icon name="pin" class="size-4" /> Petunjuk Arah</a>
                    <a class="btn-moss" target="_blank" rel="noopener" href="{{ wa_link() }}"><x-icon name="chat" class="size-4" /> Konsultasi WhatsApp</a>
                </div>
                <p class="mt-3 text-[11px] text-ink/50">WhatsApp untuk konsultasi produk dan kebutuhan camping. Booking hanya lewat website.</p>
            </div>
        </div>
    </div>

    <section id="kebijakan" class="mt-12 grid gap-5 md:grid-cols-2">
        <div class="card p-5"><h2 class="mb-3 font-bold">Syarat &amp; Kebijakan Sewa</h2><ul class="list-disc space-y-1.5 pl-5 text-sm text-ink/75">@foreach (explode("\n", setting('rental_policies')) as $l)<li>{{ $l }}</li>@endforeach</ul></div>
        <div class="card p-5"><h2 class="mb-3 font-bold">Denda Keterlambatan</h2><p class="text-sm text-ink/75">{{ rp(setting('late_fee_per_hour')) }} per jam. Setiap jam yang sudah berjalan maupun sebagian dibulatkan ke atas.</p>
            <table class="data-table mt-3 text-xs"><thead><tr><th>Terlambat</th><th class="text-right">Denda</th></tr></thead><tbody>@foreach ([['30 menit', 1], ['1 jam', 1], ['1 jam 15 menit', 2], ['3 jam', 3], ['5 jam', 5]] as [$l, $h])<tr><td>{{ $l }}</td><td class="text-right font-semibold">{{ rp($h * (int) setting('late_fee_per_hour')) }}</td></tr>@endforeach</tbody></table></div>
    </section>
</div>
@endsection
