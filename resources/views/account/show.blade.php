@extends('layouts.account')
@section('title', 'Booking '.$booking->code)
@section('account')
@php($steps = ['waiting_payment' => 'Menunggu Pembayaran', 'confirmed' => 'Dikonfirmasi', 'ready_for_pickup' => 'Siap Diambil', 'rented' => 'Disewa', 'returned' => 'Dikembalikan', 'completed' => 'Selesai'])
@php($stepKeys = array_keys($steps)) @php($cur = array_search($booking->status === 'pending' ? 'waiting_payment' : $booking->status, $stepKeys))
<div class="flex flex-wrap items-start justify-between gap-3">
    <div><a href="{{ route('account.bookings') }}" class="text-xs text-ink/55 hover:text-forest">← Riwayat booking</a><h1 class="mt-1 text-2xl font-extrabold">{{ $booking->code }}</h1></div>
    <div class="flex gap-2"><x-status :status="$booking->status" /><x-status :status="$booking->payment_status" /></div>
</div>

@if ($cur !== false)
<ol class="mt-5 grid grid-cols-3 gap-2 sm:grid-cols-6">@foreach ($steps as $k => $l)<li class="border-t-4 pt-2 text-[11px] font-semibold {{ $loop->index <= $cur ? 'border-forest text-forest' : 'border-black/10 text-ink/40' }}">{{ $l }}</li>@endforeach</ol>
@endif

@if ($booking->isLate())
    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-md border border-red-300 bg-red-50 p-4 text-sm text-red-900">
        <div>
            <b>Peringatan Terlambat Pengembalian!</b>
            <p class="mt-0.5 text-xs">Jadwal pengembalian ({{ $booking->return_at->format('d M Y H:i') }}) telah terlewat {{ (int) ceil($booking->lateMinutesNow() / 60) }} jam. Estimasi denda saat ini <b>{{ rp($booking->estimatedLatePenalty()) }}</b> ({{ rp(setting('late_fee_per_hour')) }}/jam). Pengingat juga ditujukan ke nomor WhatsApp Anda (<b>{{ $booking->customer_phone }}</b>).</p>
        </div>
        <a href="{{ wa_link('Keterlambatan pengembalian '.$booking->code) }}" target="_blank" rel="noopener" class="btn bg-red-700 text-white hover:bg-red-800 btn-sm shrink-0">Konfirmasi via WhatsApp</a>
    </div>
@endif

@if ($booking->fulfillment === 'undecided' && $booking->isOpen())
    <div class="mt-5 rounded-md border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
        <b>Perhatian:</b> Anda belum menentukan metode pengambilan barang (<b>Tentukan Nanti</b>). Silakan ubah metode menjadi <b>Ambil Sendiri</b> atau <b>Delivery Rainbase</b> di bawah sebelum pesanan diproses.
    </div>
@endif

@if (in_array($booking->status, ['pending', 'waiting_payment']))
    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        <p>@if($booking->payment_method === 'cash') Bayar tunai di lokasi @else Selesaikan pembayaran {{ rp(max(0, $booking->requiredToConfirm() - $booking->paidTotal())) }} @endif sebelum <b>{{ $booking->expires_at?->format('d M Y H:i') }}</b>, atau booking kedaluwarsa.</p>
        @if ($booking->payment_method !== 'cash')<form method="post" action="{{ route('account.bookings.pay', $booking) }}">@csrf<button class="btn-primary btn-sm">Bayar Sekarang</button></form>@endif
    </div>
@elseif ($booking->outstanding() > 0 && $booking->isOpen())
    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"><p>Sisa tagihan {{ rp($booking->outstanding()) }} dilunasi saat pengambilan atau lewat pembayaran online.</p>
        @if ($booking->payment_method !== 'cash')<form method="post" action="{{ route('account.bookings.pay', $booking) }}">@csrf<button class="btn-primary btn-sm">Lunasi Online</button></form>@endif</div>
@endif

<div class="mt-6 grid gap-5 xl:grid-cols-[1fr_320px]">
    <div class="space-y-5">
        <section class="card p-5" x-data="{ editMethod: false, method: '{{ $booking->fulfillment }}' }">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-bold">Jadwal &amp; Pengambilan</h2>
                @if ($booking->canChangeFulfillment())
                    <button type="button" @click="editMethod = !editMethod" class="btn-outline btn-sm">Ubah Metode Pengambilan</button>
                @endif
            </div>
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-ink/55">Ambil</dt><dd class="font-semibold">{{ $booking->pickup_at->translatedFormat('l, d M Y · H:i') }}</dd></div>
                <div><dt class="text-xs text-ink/55">Kembali</dt><dd class="font-semibold">{{ $booking->return_at->translatedFormat('l, d M Y · H:i') }}</dd></div>
                <div><dt class="text-xs text-ink/55">Metode Pengambilan &amp; Return</dt><dd><span class="font-semibold text-forest">{{ $booking->fulfillmentLabel() }}</span> · {{ $booking->return_method === 'rainbase_pickup' ? 'Pickup oleh Rainbase' : 'Return Mandiri' }}</dd></div>
                <div><dt class="text-xs text-ink/55">Pembayaran</dt><dd>{{ \App\Models\Booking::METHODS[$booking->payment_method] ?? $booking->payment_method }} ({{ $booking->payment_option === 'dp' ? 'DP 50%' : 'Lunas' }})</dd></div>
                @if ($booking->fulfillment === 'delivery' || $booking->customer_address)
                    <div><dt class="text-xs text-ink/55">Penerima</dt><dd>{{ $booking->recipient_name ?? $booking->customer_name }} ({{ $booking->recipient_phone ?? $booking->customer_phone }})</dd></div>
                    <div><dt class="text-xs text-ink/55">Alamat &amp; Patokan</dt><dd>{{ $booking->customer_address }} @if($booking->delivery_landmark)<span class="block text-xs text-ink/55">Patokan: {{ $booking->delivery_landmark }}</span>@endif @if($booking->delivery_distance_km)<span class="text-xs text-ink/55">(Estimasi {{ number_format($booking->delivery_distance_km, 1) }} km · Ongkir {{ rp($booking->delivery_fee) }})</span>@endif</dd></div>
                @endif
            </dl>
            @if ($booking->actual_return_at)<p class="mt-3 rounded bg-mist px-3 py-2 text-sm">Dikembalikan {{ $booking->actual_return_at->format('d M Y H:i') }} @if($booking->returnRecord?->late_minutes)· terlambat {{ $booking->returnRecord->late_minutes }} menit, denda {{ rp($booking->penalty_amount) }} @endif</p>@endif

            {{-- Change Fulfillment Form --}}
            @if ($booking->canChangeFulfillment())
            <form x-show="editMethod" x-cloak x-transition method="post" action="{{ route('account.bookings.fulfillment', $booking) }}"
                  onsubmit="return confirm('Simpan perubahan metode pengambilan? Total biaya & jadwal akan dihitung ulang.')"
                  class="mt-4 space-y-3 rounded-lg border border-forest/15 bg-mist-50 p-4 text-sm">
                @csrf
                <h3 class="font-bold text-forest">Pilih Metode Pengambilan Baru</h3>
                <div class="grid gap-2 sm:grid-cols-3">
                    <label class="flex cursor-pointer items-center gap-2 rounded border bg-white p-2.5"><input type="radio" name="fulfillment" value="pickup" x-model="method" class="text-forest"> Ambil Sendiri (Gratis)</label>
                    <label class="flex cursor-pointer items-center gap-2 rounded border bg-white p-2.5"><input type="radio" name="fulfillment" value="delivery" x-model="method" class="text-forest"> Delivery Rainbase</label>
                    <label class="flex cursor-pointer items-center gap-2 rounded border bg-white p-2.5"><input type="radio" name="fulfillment" value="undecided" x-model="method" class="text-forest"> Tentukan Nanti</label>
                </div>

                <div x-show="method === 'delivery'" x-cloak class="grid gap-3 sm:grid-cols-2">
                    <div><label class="label">Nama penerima</label><input name="recipient_name" value="{{ $booking->recipient_name ?? $booking->customer_name }}" class="input bg-white"></div>
                    <div><label class="label">WhatsApp penerima</label><input name="recipient_phone" value="{{ $booking->recipient_phone ?? $booking->customer_phone }}" class="input bg-white"></div>
                    <div class="sm:col-span-2"><label class="label">Alamat lengkap</label><textarea name="customer_address" rows="2" class="input bg-white" :required="method === 'delivery'">{{ $booking->customer_address }}</textarea></div>
                    <div><label class="label">Patokan</label><input name="delivery_landmark" value="{{ $booking->delivery_landmark }}" class="input bg-white"></div>
                    <div><label class="label">Jadwal pengantaran</label><input type="datetime-local" name="delivery_scheduled_at" value="{{ ($booking->delivery_schedule ?? $booking->pickup_at)->format('Y-m-d\TH:i') }}" class="input bg-white text-xs"></div>
                    <input type="hidden" name="delivery_lat" value="{{ $booking->delivery_lat ?? setting('map_lat') }}">
                    <input type="hidden" name="delivery_lng" value="{{ $booking->delivery_lng ?? setting('map_lng') }}">
                </div>

                <div x-show="method === 'pickup'" x-cloak>
                    <label class="label">Jadwal pickup di Rainbase Bogor</label>
                    <input type="datetime-local" name="pickup_at" value="{{ $booking->pickup_at->format('Y-m-d\TH:i') }}" class="input bg-white text-xs sm:max-w-xs">
                </div>

                <div><label class="label">Alasan perubahan (opsional)</label><input name="reason" class="input bg-white" placeholder="Contoh: Ingin diantar ke rumah"></div>
                <div class="flex gap-2"><button class="btn-primary btn-sm">Simpan Perubahan</button><button type="button" @click="editMethod = false" class="btn-outline btn-sm">Batal</button></div>
            </form>
            @endif
        </section>

        @if ($booking->fulfillmentHistories->count())
        <section class="card p-5"><h2 class="mb-3 text-sm font-bold">Riwayat Perubahan Metode Pengambilan</h2>
            <ul class="space-y-2 text-xs">
                @foreach ($booking->fulfillmentHistories as $fh)
                    <li class="flex flex-wrap justify-between gap-2 border-t border-black/5 pt-2">
                        <span>{{ $fh->from_method ? (\App\Models\Booking::FULFILLMENT_LABELS[$fh->from_method] ?? $fh->from_method).' → ' : 'Awal: ' }}<b>{{ \App\Models\Booking::FULFILLMENT_LABELS[$fh->to_method] ?? $fh->to_method }}</b> @if($fh->reason)· {{ $fh->reason }}@endif</span>
                        <span class="text-ink/50">{{ $fh->created_at->format('d M Y H:i') }} ({{ $fh->user?->name ?? 'Sistem' }})</span>
                    </li>
                @endforeach
            </ul>
        </section>
        @endif
        @if ($booking->deliveries->count())
        @php($delSteps = ['pending' => 'Menunggu diproses', 'preparing' => 'Barang disiapkan', 'waiting_dispatch' => 'Menunggu pengantaran', 'on_the_way' => 'Dalam perjalanan', 'delivered' => 'Berhasil diantarkan'])
        @php($delKeys = array_keys($delSteps))
        <section class="card p-5"><h2 class="mb-3 font-bold">Status Delivery &amp; Pickup</h2>
            <div class="space-y-3">
            @foreach ($booking->deliveries as $del)
                @php($dCur = array_search($del->status, $delKeys))
                <div class="rounded-md border border-black/8 bg-mist-50 p-3.5 text-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold">{{ $del->typeLabel() }}</span>
                        <x-status :status="$del->status" type="delivery" />
                    </div>
                    @if ($dCur !== false)
                        <ol class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-5">
                            @foreach ($delSteps as $dk => $dl)
                                <li class="border-t-4 pt-1.5 text-[11px] font-semibold {{ $loop->index <= $dCur ? 'border-forest text-forest' : 'border-black/10 text-ink/40' }}">{{ $dl }}</li>
                            @endforeach
                        </ol>
                    @endif
                    <p class="mt-2.5 text-xs text-ink/65">Jadwal: {{ $del->scheduled_at->format('d M Y H:i') }} · Jarak {{ number_format($del->distance_km, 1) }} km · Tarif {{ rp($del->fee) }} @if($del->staff)· Kurir: <b>{{ $del->staff->name }}</b>@endif</p>
                    @if($del->notes)<p class="mt-1 text-xs text-ink/60">Catatan: {{ $del->notes }}</p>@endif
                    @if ($del->histories->count())
                        <ul class="mt-2.5 space-y-1 border-t border-black/8 pt-2 text-xs text-ink/70">
                            @foreach ($del->histories as $dh)
                                <li class="flex justify-between gap-2">
                                    <span><b>{{ \App\Models\Delivery::LABELS[$dh->to_status] ?? $dh->to_status }}</b>@if($dh->note) - {{ $dh->note }}@endif</span>
                                    <span class="shrink-0 text-ink/50">{{ $dh->created_at->format('d M H:i') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach
            </div>
        </section>
        @endif
        <section><h2 class="mb-3 font-bold">Perlengkapan</h2><x-booking-items :booking="$booking" /></section>
        <section><h2 class="mb-3 font-bold">Riwayat Pembayaran</h2>
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Referensi</th><th>Metode</th><th>Nominal</th><th>Status</th><th>Waktu</th></tr></thead><tbody>
            @forelse ($booking->payments as $p)<tr><td class="text-xs">{{ $p->reference }}</td><td>{{ \App\Models\Booking::METHODS[$p->method] ?? $p->method }}</td><td class="font-semibold">{{ rp($p->amount) }}</td><td><x-status :status="$p->status" /></td><td class="text-xs">{{ ($p->paid_at ?? $p->created_at)->format('d M H:i') }}</td></tr>
            @empty<tr><td colspan="5" class="py-6 text-center text-ink/55">Belum ada pembayaran.</td></tr>@endforelse</tbody></table></div></section>
    </div>
    <aside class="space-y-4">
        <div class="card p-5"><h2 class="mb-3 font-bold">Rincian Biaya</h2><x-booking-money :booking="$booking" />
            @if ($booking->deposit && $booking->deposit->received)<p class="mt-3 text-xs text-ink/55">Deposit: dipegang {{ rp($booking->deposit->held()) }} · dikembalikan {{ rp($booking->deposit->refunded) }}@if($booking->deposit->deducted) · dipotong {{ rp($booking->deposit->deducted) }}@endif</p>@endif</div>
        <a href="{{ route('account.bookings.invoice', $booking) }}" class="btn-outline btn-block"><x-icon name="download" class="size-4" /> Lihat Invoice</a>
        <a href="{{ wa_link('Booking '.$booking->code) }}" target="_blank" rel="noopener" class="btn-block btn border border-moss/40 text-moss-700 hover:bg-mist-50"><x-icon name="chat" class="size-4" /> Tanya via WhatsApp</a>
        @if ($booking->isLate())
    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-md border border-red-300 bg-red-50 p-4 text-sm text-red-900">
        <div>
            <b>Peringatan Terlambat Pengembalian!</b>
            <p class="mt-0.5 text-xs">Jadwal pengembalian ({{ $booking->return_at->format('d M Y H:i') }}) telah terlewat {{ (int) ceil($booking->lateMinutesNow() / 60) }} jam. Estimasi denda saat ini <b>{{ rp($booking->estimatedLatePenalty()) }}</b> ({{ rp(setting('late_fee_per_hour')) }}/jam). Pengingat juga ditujukan ke nomor WhatsApp Anda (<b>{{ $booking->customer_phone }}</b>).</p>
        </div>
        <a href="{{ wa_link('Keterlambatan pengembalian '.$booking->code) }}" target="_blank" rel="noopener" class="btn bg-red-700 text-white hover:bg-red-800 btn-sm shrink-0">Konfirmasi via WhatsApp</a>
    </div>
@endif

@if ($booking->fulfillment === 'undecided' && $booking->isOpen())
    <div class="mt-5 rounded-md border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
        <b>Perhatian:</b> Anda belum menentukan metode pengambilan barang (<b>Tentukan Nanti</b>). Silakan ubah metode menjadi <b>Ambil Sendiri</b> atau <b>Delivery Rainbase</b> di bawah sebelum pesanan diproses.
    </div>
@endif

@if (in_array($booking->status, ['pending', 'waiting_payment']))
            <form method="post" action="{{ route('account.bookings.cancel', $booking) }}" onsubmit="return confirm('Batalkan booking ini?')">@csrf<button class="btn-danger btn-block">Batalkan Booking</button></form>
        @endif
        <div class="card p-4"><h3 class="mb-2 text-xs font-bold uppercase tracking-wide text-ink/50">Status</h3><ul class="space-y-2 text-xs">@foreach ($booking->histories as $h)<li class="flex justify-between gap-2"><span>{{ \App\Models\Booking::LABELS[$h->to_status] ?? $h->to_status }}</span><span class="text-ink/50">{{ $h->created_at->format('d M H:i') }}</span></li>@endforeach</ul></div>
    </aside>
</div>
@endsection
