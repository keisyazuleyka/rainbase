@extends('layouts.app')
@section('title', 'Lacak Pesanan')
@section('content')
<div class="container-page py-8">
    <div class="mx-auto max-w-3xl">
        <h1 class="text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">Lacak Pesanan</h1>
        <p class="mt-1 text-sm text-ink/65">Pantau status booking, persiapan peralatan, dan pengiriman Rainbase secara real-time.</p>

        <form method="get" action="{{ route('track') }}" class="card mt-5 grid gap-3 p-5 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <div>
                <label class="label" for="kode">Kode Booking</label>
                <input id="kode" name="kode" value="{{ $code }}" placeholder="Contoh: RB-20261210-001" class="input uppercase" required>
            </div>
            <div>
                <label class="label" for="kontak">Email atau No. WhatsApp @auth<span class="font-normal text-ink/45">(opsional jika milik Anda)</span>@endauth</label>
                <input id="kontak" name="kontak" value="{{ $contact }}" placeholder="nama@email.com / 0812…" class="input" @guest required @endguest>
            </div>
            <button class="btn-primary">Lacak</button>
        </form>

        @if ($error)
            <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">{{ $error }}</div>
        @endif

        @if ($booking)
            @php
                $steps = ['waiting_payment' => 'Menunggu Pembayaran', 'confirmed' => 'Dikonfirmasi', 'ready_for_pickup' => 'Siap Diambil', 'rented' => 'Disewa', 'returned' => 'Dikembalikan', 'completed' => 'Selesai'];
                $stepKeys = array_keys($steps);
                $cur = array_search($booking->status === 'pending' ? 'waiting_payment' : $booking->status, $stepKeys);
                $delSteps = ['pending' => 'Menunggu diproses', 'preparing' => 'Barang disiapkan', 'waiting_dispatch' => 'Menunggu pengantaran', 'on_the_way' => 'Dalam perjalanan', 'delivered' => 'Berhasil diantarkan'];
                $delKeys = array_keys($delSteps);
            @endphp

            <div class="card mt-6 space-y-6 p-6">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-black/8 pb-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-ink/50">Kode Booking</p>
                        <h2 class="mt-0.5 text-xl font-extrabold text-forest">{{ $booking->code }}</h2>
                        <p class="mt-1 text-xs text-ink/60">
                            {{ $booking->pickup_at->format('d M Y H:i') }} → {{ $booking->return_at->format('d M Y H:i') }}
                            · {{ $booking->fulfillmentLabel() }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <x-status :status="$booking->status" />
                        <x-status :status="$booking->payment_status" type="payment" />
                    </div>
                </div>

                @if ($cur !== false)
                    <div>
                        <p class="mb-3 text-xs font-bold uppercase tracking-wider text-ink/50">Progres Pesanan</p>
                        <ol class="grid grid-cols-3 gap-2 sm:grid-cols-6">
                            @foreach ($steps as $k => $l)
                                <li class="border-t-4 pt-2 text-[11px] font-semibold {{ $loop->index <= $cur ? 'border-forest text-forest' : 'border-black/10 text-ink/40' }}">{{ $l }}</li>
                            @endforeach
                        </ol>
                    </div>
                @endif

                @if ($booking->deliveries->count())
                    <div class="space-y-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-ink/50">Pelacakan Pengantaran &amp; Penjemputan</p>
                        @foreach ($booking->deliveries as $del)
                            @php($dCur = array_search($del->status, $delKeys))
                            <div class="rounded-lg border border-black/8 bg-mist-50 p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span class="text-sm font-bold text-ink">{{ $del->typeLabel() }}</span>
                                        <span class="ml-2 text-xs text-ink/60">Jadwal: {{ $del->scheduled_at->format('d M Y, H:i') }}</span>
                                    </div>
                                    <x-status :status="$del->status" type="delivery" />
                                </div>

                                @if ($dCur !== false)
                                    <ol class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-5">
                                        @foreach ($delSteps as $dk => $dl)
                                            <li class="border-t-4 pt-1.5 text-[11px] font-semibold {{ $loop->index <= $dCur ? 'border-forest text-forest' : 'border-black/10 text-ink/40' }}">{{ $dl }}</li>
                                        @endforeach
                                    </ol>
                                @endif

                                <p class="mt-3 text-xs text-ink/70">
                                    Alamat: <b>{{ $del->address }}</b> · Jarak {{ number_format($del->distance_km, 1) }} km
                                    @if ($del->staff) · Kurir: <b>{{ $del->staff->name }}</b>@endif
                                </p>

                                @if ($del->histories->count())
                                    <ul class="mt-3 space-y-1.5 border-t border-black/8 pt-2.5 text-xs">
                                        @foreach ($del->histories as $dh)
                                            <li class="flex flex-wrap justify-between gap-2 text-ink/75">
                                                <span>
                                                    <span class="font-semibold text-forest">{{ \App\Models\Delivery::LABELS[$dh->to_status] ?? $dh->to_status }}</span>
                                                    @if ($dh->note) - {{ $dh->note }}@endif
                                                </span>
                                                <span class="text-ink/50">{{ $dh->created_at->format('d M Y H:i') }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="grid gap-4 border-t border-black/8 pt-4 sm:grid-cols-2">
                    <div>
                        <p class="mb-2 text-xs font-bold uppercase tracking-wider text-ink/50">Perlengkapan ({{ $booking->items->sum('quantity') }} unit)</p>
                        <ul class="space-y-1 text-sm text-ink/80">
                            @foreach ($booking->items as $it)
                                <li>{{ $it->quantity }}× {{ $it->name }} @if($it->size)<span class="text-xs text-ink/55">({{ $it->size }})</span>@endif</li>
                            @endforeach
                        </ul>
                    </div>
                    <div>
                        <p class="mb-2 text-xs font-bold uppercase tracking-wider text-ink/50">Riwayat Status</p>
                        <ul class="space-y-1.5 text-xs">
                            @foreach ($booking->histories as $h)
                                <li class="flex justify-between gap-2">
                                    <span><b>{{ \App\Models\Booking::LABELS[$h->to_status] ?? $h->to_status }}</b>@if($h->note) · {{ $h->note }}@endif</span>
                                    <span class="shrink-0 text-ink/50">{{ $h->created_at->format('d M H:i') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                @auth
                    @if ($booking->user_id === auth()->id())
                        <div class="flex justify-end border-t border-black/8 pt-3">
                            <a href="{{ route('account.bookings.show', $booking) }}" class="btn-outline btn-sm">Buka Detail Lengkap →</a>
                        </div>
                    @endif
                @endauth
            </div>
        @endif
    </div>
</div>
@endsection
