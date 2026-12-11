@extends('layouts.app')
@section('title', 'Checkout')
@push('head')
@if (!$googleMapsKey)
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endif
@endpush
@section('content')
@php
    $rental = $summary['subtotal'] - $summary['discount'];
    $presets = [
        ['Bogor Tengah (Sekitar Kebun Raya)', -6.5971, 106.8060],
        ['Bogor Utara / Sentul', -6.5570, 106.8630],
        ['Cibinong', -6.4816, 106.8427],
        ['Depok (Margonda)', -6.3728, 106.8323],
        ['Jakarta Selatan (Kemang - >30 km)', -6.2615, 106.8106],
    ];
@endphp
<div class="container-page py-8"
    x-data="checkoutForm({
        rental: {{ $rental }},
        deposit: {{ $summary['deposit'] }},
        originLat: {{ $origin['lat'] }},
        originLng: {{ $origin['lng'] }},
        maxKm: {{ $maxKm }},
        quoteUrl: '{{ route('delivery.quote') }}',
        hasGoogleMaps: {{ $googleMapsKey ? 'true' : 'false' }},
        isGuest: {{ $user ? 'false' : 'true' }},
        fulfillment: '{{ old('fulfillment', 'pickup') }}',
        returnMethod: '{{ old('return_method', 'self_return') }}',
        payMethod: '{{ old('payment_method', 'qris') }}',
        opt: '{{ old('payment_option', 'full') }}',
        lat: '{{ old('delivery_lat', $origin['lat']) }}',
        lng: '{{ old('delivery_lng', $origin['lng']) }}'
    })" x-init="init()">
    <h1 class="mb-6 text-2xl font-extrabold sm:text-3xl">Checkout</h1>
    @if ($errors->any() && ! $errors->has('general'))<div class="mb-4 rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-800">Periksa kembali data yang ditandai.</div>@endif

    @guest
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-forest/20 bg-mist p-4 text-sm">
            <span>Masuk atau daftar akun untuk melanjutkan pesanan. Keranjang, tanggal sewa, dan pilihan Anda tetap tersimpan.</span>
            <button type="button" @click="saveDraft(); $dispatch('open-auth', { tab: 'login', redirect: '{{ route('checkout') }}' })" class="btn-primary btn-sm">Masuk / Daftar</button>
        </div>
    @endguest

    <form method="post" action="{{ route('checkout.store') }}" @submit="handleSubmit($event)" class="grid gap-6 lg:grid-cols-[1fr_390px]">
        @csrf
        <input type="hidden" name="delivery_lat" x-model="lat">
        <input type="hidden" name="delivery_lng" x-model="lng">

        <div class="space-y-5">
            <section class="card p-5">
                <h2 class="mb-4 font-bold">Informasi Penyewa</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2"><label class="label" for="n">Nama lengkap</label><input id="n" name="customer_name" x-model="draft.name" class="input" required>@error('customer_name')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="p">Nomor WhatsApp</label><input id="p" name="customer_phone" x-model="draft.phone" class="input" placeholder="081234567890" inputmode="tel" required>@error('customer_phone')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="e">Email</label><input id="e" type="email" name="customer_email" x-model="draft.email" class="input" required>@error('customer_email')<p class="field-error">{{ $message }}</p>@enderror</div>
                </div>
            </section>

            {{-- 3 Fulfillment Methods & Return Method --}}
            <section class="card space-y-5 p-5">
                <div>
                    <h2 class="mb-1 font-bold">Metode Pengambilan Barang</h2>
                    <p class="mb-3 text-xs text-ink/55">Periode sewa: {{ $summary['period'][0]->format('d M Y, H:i') }} → {{ $summary['period'][1]->format('d M Y, H:i') }} ({{ $summary['days'] }} hari)</p>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-md border p-3.5 transition" :class="fulfillment === 'pickup' ? 'border-forest bg-mist-50' : 'border-black/12'">
                            <input type="radio" name="fulfillment" value="pickup" x-model="fulfillment" @change="syncPayRule()" class="mt-1 text-forest focus:ring-forest">
                            <span><b class="text-sm">Ambil Sendiri</b><span class="block text-xs text-ink/55">Gratis · Lokasi Rainbase Bogor</span></span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-md border p-3.5 transition {{ $deliveryEnabled ? '' : 'opacity-50 pointer-events-none' }}" :class="fulfillment === 'delivery' ? 'border-forest bg-mist-50' : 'border-black/12'">
                            <input type="radio" name="fulfillment" value="delivery" x-model="fulfillment" @change="syncPayRule(); fetchQuote()" class="mt-1 text-forest focus:ring-forest" {{ $deliveryEnabled ? '' : 'disabled' }}>
                            <span><b class="text-sm">Delivery Rainbase</b><span class="block text-xs text-ink/55">Diantar Staff (maks {{ $maxKm }} km)</span></span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-md border p-3.5 transition" :class="fulfillment === 'undecided' ? 'border-forest bg-mist-50' : 'border-black/12'">
                            <input type="radio" name="fulfillment" value="undecided" x-model="fulfillment" @change="syncPayRule()" class="mt-1 text-forest focus:ring-forest">
                            <span><b class="text-sm">Tentukan Nanti</b><span class="block text-xs text-ink/55">Atur dari Detail Booking</span></span>
                        </label>
                    </div>
                    <p x-show="fulfillment === 'undecided'" x-cloak class="mt-2.5 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                        Metode pengambilan harus ditetapkan sebelum peralatan disiapkan oleh Staff. Pembayaran tunai di lokasi belum tersedia sebelum memilih Ambil Sendiri.
                    </p>
                </div>

                <div>
                    <h2 class="mb-2 font-bold">Metode Pengembalian Barang</h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-start gap-3 rounded-md border p-3.5 transition" :class="returnMethod === 'self_return' ? 'border-forest bg-mist-50' : 'border-black/12'">
                            <input type="radio" name="return_method" value="self_return" x-model="returnMethod" class="mt-1 text-forest focus:ring-forest">
                            <span><b class="text-sm">Return Mandiri</b><span class="block text-xs text-ink/55">Gratis · Kembalikan ke lokasi Rainbase</span></span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-3 rounded-md border p-3.5 transition {{ $deliveryEnabled ? '' : 'opacity-50 pointer-events-none' }}" :class="returnMethod === 'rainbase_pickup' ? 'border-forest bg-mist-50' : 'border-black/12'">
                            <input type="radio" name="return_method" value="rainbase_pickup" x-model="returnMethod" @change="fetchQuote()" class="mt-1 text-forest focus:ring-forest" {{ $deliveryEnabled ? '' : 'disabled' }}>
                            <span><b class="text-sm">Pickup oleh Rainbase</b><span class="block text-xs text-ink/55">Dijemput Staff Rainbase (biaya terpisah)</span></span>
                        </label>
                    </div>
                </div>

                {{-- Natural Delivery / Pickup Address Section (NO raw lat/lng fields shown to customer) --}}
                <div x-show="needsMap" x-cloak x-transition class="space-y-4 rounded-lg border border-forest/15 bg-mist-50 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-forest">Alamat Pengantaran / Penjemputan</h3>
                            <p class="text-xs text-ink/60">
                                @if ($googleMapsKey)
                                    Cari alamat melalui Google Maps atau sesuaikan pin pada peta.
                                @else
                                    Cari area atau sesuaikan pin peta (Google Maps API belum aktif - jarak dihitung sebagai estimasi demo).
                                @endif
                            </p>
                        </div>
                        @if (!$googleMapsKey)
                        <select @change="applyPreset($event.target.value)" class="input w-auto bg-white py-1.5 pr-8 text-xs">
                            <option value="">Pilih area sekitar Bogor…</option>
                            @foreach ($presets as [$label, $plat, $plng])
                                <option value="{{ $plat }},{{ $plng }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @endif
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div><label class="label">Nama penerima</label><input name="recipient_name" x-model="draft.recipient_name" class="input bg-white" placeholder="Nama penerima di lokasi"></div>
                        <div><label class="label">Nomor WhatsApp penerima</label><input name="recipient_phone" x-model="draft.recipient_phone" class="input bg-white" placeholder="081234567890" inputmode="tel"></div>
                    </div>

                    <div>
                        <label class="label" for="place-search">Cari alamat atau nama tempat</label>
                        <input id="place-search" type="text" x-model="searchQuery" @keydown.enter.prevent="searchAddress()"
                            class="input bg-white" placeholder="Masukkan nama jalan, perumahan, gedung, atau lokasi tujuan…">
                    </div>

                    <div id="checkout-map" class="h-56 w-full rounded-md border border-black/10 bg-mist"></div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2"><label class="label" for="a">Alamat lengkap</label><textarea id="a" name="customer_address" x-model="draft.address" rows="2" class="input bg-white" :required="needsMap" placeholder="Jalan, nomor rumah, RT/RW, kelurahan, kecamatan…"></textarea>@error('customer_address')<p class="field-error">{{ $message }}</p>@enderror</div>
                        <div class="sm:col-span-2"><label class="label">Detail lokasi / patokan rumah</label><input name="delivery_landmark" x-model="draft.landmark" class="input bg-white" placeholder="Contoh: Rumah pagar hijau sebelah minimarket"></div>
                        <div x-show="fulfillment === 'delivery'"><label class="label">Jadwal pengantaran</label><input type="datetime-local" name="delivery_scheduled_at" value="{{ old('delivery_scheduled_at', $summary['period'][0]->format('Y-m-d\TH:i')) }}" class="input bg-white text-xs"></div>
                        <div x-show="returnMethod === 'rainbase_pickup'"><label class="label">Jadwal penjemputan pengembalian</label><input type="datetime-local" name="return_scheduled_at" value="{{ old('return_scheduled_at', $summary['period'][1]->format('Y-m-d\TH:i')) }}" class="input bg-white text-xs"></div>
                    </div>

                    <div class="rounded-md p-3 text-sm" :class="quote.available ? 'bg-white border border-forest/20 text-ink' : 'bg-red-50 border border-red-200 text-red-800'">
                        <template x-if="loadingQuote"><span>Menghitung estimasi jarak &amp; ongkir…</span></template>
                        <template x-if="!loadingQuote && quote.available">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span>
                                    <span x-text="quote.verified ? 'Jarak dari Rainbase: ' : 'Estimasi jarak demo (belum terverifikasi Google Maps): '"></span>
                                    <b x-text="quote.distance_km + ' km'"></b>
                                    <span class="text-xs text-ink/55">(Zona <span x-text="quote.zone"></span>)</span>
                                </span>
                                <span class="font-bold text-forest" x-text="'Tarif per trip: ' + rp(quote.fee)"></span>
                            </div>
                        </template>
                        <template x-if="!loadingQuote && !quote.available">
                            <span x-text="quote.reason"></span>
                        </template>
                    </div>
                </div>

                <div><label class="label" for="no">Catatan tambahan (opsional)</label><input id="no" name="notes" x-model="draft.notes" class="input" placeholder="Permintaan khusus atau instruksi tambahan"></div>
            </section>

            {{-- Payment Method & Compatibility Rules --}}
            <section class="card p-5">
                <h2 class="mb-2 font-bold">Metode Pembayaran</h2>
                <p x-show="fulfillment !== 'pickup'" x-cloak class="mb-3 text-xs text-ink/60">Pembayaran tunai di lokasi hanya berlaku untuk metode <b>Ambil Sendiri</b>.</p>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
                    @foreach ([
                        'qris' => ['QRIS Online', 'card', setting('deadline_qris_minutes', 15).' mnt'],
                        'virtual_account' => ['Virtual Account', 'banknotes', setting('deadline_va_minutes', 60).' mnt'],
                        'bank_transfer' => ['Transfer Manual', 'banknotes', setting('deadline_bank_transfer_minutes', 30).' mnt'],
                        'debit' => ['Kartu Debit', 'card', setting('deadline_debit_minutes', 15).' mnt'],
                        'cash' => ['Tunai di Lokasi', 'banknotes', setting('deadline_cash_minutes', 120).' mnt'],
                    ] as $k => [$l, $ic, $dl])
                        <label class="{{ $k === 'cash' ? '' : 'cursor-pointer' }}" :class="('{{ $k }}' === 'cash' && fulfillment !== 'pickup') ? 'opacity-40 cursor-not-allowed' : 'cursor-pointer'">
                            <input type="radio" name="payment_method" value="{{ $k }}" x-model="payMethod"
                                :disabled="'{{ $k }}' === 'cash' && fulfillment !== 'pickup'" class="peer sr-only">
                            <span class="flex h-full flex-col items-center gap-1.5 rounded-md border border-black/12 p-3 text-center text-xs font-semibold transition peer-checked:border-forest peer-checked:bg-mist-50 peer-focus-visible:ring-2 peer-focus-visible:ring-moss">
                                <x-icon name="{{ $ic }}" class="size-5 text-forest" />
                                <span>{{ $l }}</span>
                                <span class="text-[10px] font-normal text-ink/50">Batas {{ $dl }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>

                <h3 class="mb-3 mt-6 text-sm font-semibold">Opsi Pembayaran</h3>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="flex cursor-pointer items-start gap-3 rounded-md border p-4" :class="opt === 'dp' ? 'border-forest bg-mist-50' : 'border-black/12'"><input type="radio" name="payment_option" value="dp" x-model="opt" class="mt-1 text-forest focus:ring-forest"><span><b class="text-sm">DP 50%</b><span class="block text-xs text-ink/55">Bayar sekarang <b x-text="rp(Math.ceil(total / 2))"></b>, sisanya saat serah terima.</span></span></label>
                    <label class="flex cursor-pointer items-start gap-3 rounded-md border p-4" :class="opt === 'full' ? 'border-forest bg-mist-50' : 'border-black/12'"><input type="radio" name="payment_option" value="full" x-model="opt" class="mt-1 text-forest focus:ring-forest"><span><b class="text-sm">Bayar Lunas</b><span class="block text-xs text-ink/55">Bayar <b x-text="rp(total)"></b> sekarang.</span></span></label>
                </div>
            </section>
        </div>

        <aside class="lg:sticky lg:top-24 lg:self-start">
            <div class="card p-5">
                <h2 class="mb-4 font-bold">Ringkasan Pesanan</h2>
                <ul class="mb-4 space-y-3 border-b border-black/8 pb-4">
                    @foreach ($summary['lines'] as $l)<li class="flex justify-between gap-3 text-sm"><span>{{ $l['model']->name }} @if($l['size'])<span class="text-xs text-forest">({{ $l['size'] }})</span>@endif <span class="text-ink/50">×{{ $l['qty'] }}</span></span><span class="font-semibold">{{ rp($l['subtotal']) }}</span></li>@endforeach
                </ul>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-ink/65">Biaya sewa ({{ $summary['days'] }} hari)</dt><dd class="font-semibold">{{ rp($summary['subtotal']) }}</dd></div>
                    @if ($summary['discount'])<div class="flex justify-between text-moss-700"><dt>Diskon {{ $summary['voucher']?->code }}</dt><dd class="font-semibold">−{{ rp($summary['discount']) }}</dd></div>@endif
                    <div class="flex justify-between"><dt class="text-ink/65">Deposit <span class="text-xs">(dikembalikan)</span></dt><dd class="font-semibold">{{ rp($summary['deposit']) }}</dd></div>
                    <div class="flex justify-between" x-show="fulfillment === 'delivery'" x-cloak><dt class="text-ink/65">Ongkir delivery</dt><dd class="font-semibold" x-text="quote.available ? rp(deliveryFee) : '-'"></dd></div>
                    <div class="flex justify-between" x-show="returnMethod === 'rainbase_pickup'" x-cloak><dt class="text-ink/65">Biaya pickup pengembalian</dt><dd class="font-semibold" x-text="quote.available ? rp(returnPickupFee) : '-'"></dd></div>
                    <div class="flex justify-between border-t border-black/10 pt-3 text-base"><dt class="font-bold">Total</dt><dd class="font-extrabold text-forest" x-text="rp(total)"></dd></div>
                    <div class="flex justify-between rounded-md bg-mist px-3 py-2 text-sm"><dt class="font-semibold">Dibayar sekarang</dt><dd class="font-extrabold text-forest" x-text="rp(due)"></dd></div>
                </dl>
                <button class="btn-primary btn-block mt-5" :disabled="needsMap && !quote.available">Konfirmasi Pesanan <x-icon name="arrow-right" class="size-4" /></button>
            </div>
        </aside>
    </form>
</div>
@push('scripts')
@if ($googleMapsKey)
<script src="https://maps.googleapis.com/maps/api/js?key={{ $googleMapsKey }}&libraries=places"></script>
@else
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
@endif
<script>
const rp = n => 'Rp' + Math.round(n || 0).toLocaleString('id-ID');
function checkoutForm(cfg) {
    return {
        ...cfg,
        loadingQuote: false,
        searchQuery: '',
        quote: { available: true, verified: cfg.hasGoogleMaps, distance_km: 0, fee: 0, zone: '0–5 km', reason: '' },
        map: null, pin: null,
        draft: {
            name: @json(old('customer_name', $user?->name ?? '')),
            phone: @json(old('customer_phone', $user?->phone ?? '')),
            email: @json(old('customer_email', $user?->email ?? '')),
            address: @json(old('customer_address', $user?->address ?? '')),
            recipient_name: @json(old('recipient_name', $user?->name ?? '')),
            recipient_phone: @json(old('recipient_phone', $user?->phone ?? '')),
            landmark: @json(old('delivery_landmark', '')),
            notes: @json(old('notes', '')),
        },
        get needsMap() { return this.fulfillment === 'delivery' || this.returnMethod === 'rainbase_pickup'; },
        get deliveryFee() { return (this.fulfillment === 'delivery' && this.quote.available) ? this.quote.fee : 0; },
        get returnPickupFee() { return (this.returnMethod === 'rainbase_pickup' && this.quote.available) ? this.quote.fee : 0; },
        get total() { return this.rental + this.deposit + this.deliveryFee + this.returnPickupFee; },
        get due() { return this.opt === 'dp' ? Math.ceil(this.total / 2) : this.total; },
        syncPayRule() {
            if (this.fulfillment !== 'pickup' && this.payMethod === 'cash') {
                this.payMethod = 'qris';
            }
        },
        init() {
            try {
                const saved = JSON.parse(sessionStorage.getItem('rb_checkout_draft') || 'null');
                if (saved) {
                    ['name','phone','email','address','recipient_name','recipient_phone','landmark','notes'].forEach(k => {
                        if (!this.draft[k] && saved[k]) this.draft[k] = saved[k];
                    });
                    if (saved.fulfillment) this.fulfillment = saved.fulfillment;
                    if (saved.returnMethod) this.returnMethod = saved.returnMethod;
                    if (saved.payMethod) this.payMethod = saved.payMethod;
                    if (saved.lat && saved.lng) { this.lat = saved.lat; this.lng = saved.lng; }
                    sessionStorage.removeItem('rb_checkout_draft');
                }
            } catch (e) {}
            this.syncPayRule();
            this.$watch('needsMap', val => { if (val) this.$nextTick(() => this.initMap()); });
            if (this.needsMap) this.$nextTick(() => this.initMap());
            this.fetchQuote();
            if (this.isGuest) {
                this.$nextTick(() => {
                    this.saveDraft();
                    this.$dispatch('open-auth', { tab: 'login', redirect: '{{ route('checkout') }}' });
                });
            }
        },
        initMap() {
            if (this.hasGoogleMaps && window.google?.maps) {
                if (this.map) return;
                const center = { lat: parseFloat(this.lat), lng: parseFloat(this.lng) };
                this.map = new google.maps.Map(document.getElementById('checkout-map'), { center, zoom: 13 });
                this.pin = new google.maps.Marker({ position: center, map: this.map, draggable: true });
                this.pin.addListener('dragend', () => {
                    const p = this.pin.getPosition();
                    this.lat = p.lat().toFixed(6); this.lng = p.lng().toFixed(6); this.fetchQuote();
                });
                const ac = new google.maps.places.Autocomplete(document.getElementById('place-search'), { componentRestrictions: { country: 'id' } });
                ac.addListener('place_changed', () => {
                    const place = ac.getPlace();
                    if (!place.geometry?.location) return;
                    this.lat = place.geometry.location.lat().toFixed(6);
                    this.lng = place.geometry.location.lng().toFixed(6);
                    this.draft.address = place.formatted_address || place.name;
                    this.pin.setPosition(place.geometry.location);
                    this.map.panTo(place.geometry.location);
                    this.fetchQuote();
                });
                return;
            }
            if (this.map || !window.L) { if (this.map) setTimeout(() => this.map.invalidateSize(), 150); return; }
            this.map = L.map('checkout-map').setView([this.lat, this.lng], 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(this.map);
            L.circle([this.originLat, this.originLng], { radius: this.maxKm * 1000, color: '#253D32', fillColor: '#75836C', fillOpacity: 0.08, weight: 1 }).addTo(this.map);
            this.pin = L.marker([this.lat, this.lng], { draggable: true }).addTo(this.map);
            this.pin.on('dragend', () => { const p = this.pin.getLatLng(); this.lat = p.lat.toFixed(6); this.lng = p.lng.toFixed(6); this.fetchQuote(); });
            this.map.on('click', e => { this.lat = e.latlng.lat.toFixed(6); this.lng = e.latlng.lng.toFixed(6); this.movePin(); this.fetchQuote(); });
        },
        movePin() {
            if (!this.pin) return;
            if (this.hasGoogleMaps && window.google?.maps) {
                const pos = { lat: parseFloat(this.lat), lng: parseFloat(this.lng) };
                this.pin.setPosition(pos); this.map.panTo(pos);
            } else {
                this.pin.setLatLng([this.lat, this.lng]); this.map.panTo([this.lat, this.lng]);
            }
        },
        applyPreset(v) {
            if (!v) return;
            const [la, ln] = v.split(',');
            this.lat = la; this.lng = ln;
            this.movePin(); this.fetchQuote();
        },
        searchAddress() {
            if (!this.searchQuery) return;
            if (!this.draft.address) this.draft.address = this.searchQuery;
        },
        async fetchQuote() {
            if (!this.needsMap) return;
            this.loadingQuote = true;
            try {
                const r = await fetch(`${this.quoteUrl}?lat=${this.lat}&lng=${this.lng}`, { headers: { Accept: 'application/json' } });
                this.quote = await r.json();
            } catch (e) { this.quote = { available: false, reason: 'Gagal menghitung jarak.', fee: 0, distance_km: 0 }; }
            this.loadingQuote = false;
        },
        saveDraft() {
            try { sessionStorage.setItem('rb_checkout_draft', JSON.stringify({ ...this.draft, fulfillment: this.fulfillment, returnMethod: this.returnMethod, payMethod: this.payMethod, lat: this.lat, lng: this.lng })); } catch (e) {}
        },
        handleSubmit(e) {
            if (this.isGuest) {
                e.preventDefault();
                this.saveDraft();
                this.$dispatch('open-auth', { tab: 'login', redirect: '{{ route('checkout') }}' });
            }
        }
    };
}
</script>
@endpush
@endsection
