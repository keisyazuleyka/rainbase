@props(['kind' => 'product', 'model', 'period' => null, 'sizeStocks' => []])
@php
    $open = (int) setting('open_hour', 7); $close = (int) setting('close_hour', 21);
    $times = [];
    for ($h = $open; $h <= $close; $h++) { foreach ([0, 30] as $m) { if ($h === $close && $m) continue; $times[] = sprintf('%02d:%02d', $h, $m); } }
    $p = $period[0] ?? now()->addDay()->setTime(9, 0);
    $r = $period[1] ?? now()->addDays(2)->setTime(9, 0);
    $name = $model->name;
    $hasSizes = $kind === 'product' && ($model->has_sizes ?? false);
@endphp
<form method="post" action="{{ route('cart.add') }}" class="space-y-4"
    x-data="rentalForm({ kind: '{{ $kind }}', id: {{ $model->id }}, price: {{ $model->price_per_day }}, deposit: {{ $model->deposit }}, url: '{{ route('availability') }}',
        hasSizes: {{ $hasSizes ? 'true' : 'false' }}, sizes: @js($sizeStocks),
        pickupDate: '{{ $p->format('Y-m-d') }}', pickupTime: '{{ $p->format('H:i') }}', returnDate: '{{ $r->format('Y-m-d') }}', returnTime: '{{ $r->format('H:i') }}' })" x-init="check()">
    @csrf
    <input type="hidden" name="kind" value="{{ $kind }}"><input type="hidden" name="id" value="{{ $model->id }}">
    <input type="hidden" name="size" :value="size">

    <div class="grid grid-cols-2 gap-3">
        <div><label class="label" for="pd">Tanggal ambil</label><input id="pd" type="date" name="pickup_date" x-model="pickupDate" @change="fixReturn(); check()" min="{{ now()->toDateString() }}" class="input" required></div>
        <div><label class="label" for="pt">Jam ambil</label><select id="pt" name="pickup_time" x-model="pickupTime" @change="check()" class="input">@foreach ($times as $t)<option>{{ $t }}</option>@endforeach</select></div>
        <div><label class="label" for="rd">Tanggal kembali</label><input id="rd" type="date" name="return_date" x-model="returnDate" @change="check()" :min="pickupDate" class="input" required></div>
        <div><label class="label" for="rt">Jam kembali</label><select id="rt" name="return_time" x-model="returnTime" @change="check()" class="input">@foreach ($times as $t)<option>{{ $t }}</option>@endforeach</select></div>
    </div>

    @if ($hasSizes)
    <div>
        <div class="mb-1.5 flex items-center justify-between">
            <span class="label mb-0">Pilih Ukuran <span class="text-red-600">*</span></span>
            <span class="text-[11px] text-ink/55" x-show="size" x-text="'Dipilih: ' + size"></span>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach ($model->sizeOptions() as $sz)
                <button type="button"
                    @click="size = '{{ $sz }}'; check()"
                    :disabled="(sizes['{{ $sz }}'] ?? 0) <= 0"
                    class="rounded-md border px-3 py-1.5 text-xs font-bold transition disabled:cursor-not-allowed disabled:opacity-40"
                    :class="size === '{{ $sz }}' ? 'border-forest bg-forest text-white' : 'border-black/15 bg-white text-ink hover:border-forest'">
                    {{ $sz }} <span class="font-normal opacity-75" x-text="'(' + (sizes['{{ $sz }}'] ?? 0) + ')'"></span>
                </button>
            @endforeach
        </div>
        <p x-show="hasSizes && !size" class="mt-1.5 text-xs text-amber-800">Pilih ukuran terlebih dahulu.</p>
    </div>
    @endif

    <div class="flex items-center justify-between gap-4">
        <div>
            <span class="label">Jumlah</span>
            <div class="inline-flex items-center rounded-md border border-black/15">
                <button type="button" class="px-3 py-2 text-lg leading-none hover:bg-mist" @click="qty = Math.max(1, qty - 1); check()" aria-label="Kurangi">−</button>
                <input name="qty" x-model.number="qty" @change="check()" type="number" min="1" class="w-12 border-0 text-center text-sm font-semibold focus:ring-0" aria-label="Jumlah">
                <button type="button" class="px-3 py-2 text-lg leading-none hover:bg-mist" @click="qty++; check()" aria-label="Tambah">+</button>
            </div>
        </div>
        <p class="text-right text-xs" :class="loading ? 'text-ink/50' : (q.ok ? 'text-moss-700' : 'text-red-600')">
            <span x-show="loading">Memeriksa ketersediaan…</span>
            <span x-show="!loading && hasSizes && !size" x-cloak>Pilih ukuran untuk cek stok</span>
            <span x-show="!loading && (!hasSizes || size) && q.ok" x-cloak>Tersedia <b x-text="q.stock"></b> untuk periode ini</span>
            <span x-show="!loading && (!hasSizes || size) && !q.ok && q.stock !== null" x-cloak>Hanya tersedia <b x-text="q.stock"></b> untuk periode ini</span>
            <span x-show="error" x-text="error" x-cloak></span>
        </p>
    </div>

    <dl class="space-y-1.5 rounded-md bg-mist-50 p-4 text-sm">
        <div class="flex justify-between"><dt class="text-ink/65">Durasi</dt><dd class="font-semibold" x-text="(q.days || 1) + ' hari'"></dd></div>
        <div class="flex justify-between"><dt class="text-ink/65">Harga sewa</dt><dd class="font-semibold" x-text="rp(q.rental)"></dd></div>
        <div class="flex justify-between"><dt class="text-ink/65">Deposit <span class="text-xs">(dikembalikan)</span></dt><dd class="font-semibold" x-text="rp(q.deposit)"></dd></div>
        <div class="flex justify-between border-t border-black/10 pt-2 text-base"><dt class="font-bold">Total</dt><dd class="font-extrabold text-forest" x-text="rp(q.total)"></dd></div>
    </dl>

    <div class="grid gap-2 sm:grid-cols-2">
        <button class="btn-outline" :disabled="!q.ok || loading || (hasSizes && !size)"><x-icon name="cart" class="size-4" /> Tambah ke Keranjang</button>
        <button name="buy_now" value="1" class="btn-primary" :disabled="!q.ok || loading || (hasSizes && !size)">Booking Sekarang</button>
    </div>
    <a href="{{ wa_link($name) }}" target="_blank" rel="noopener" class="btn-block btn border border-moss/40 text-moss-700 hover:bg-mist-50"><x-icon name="chat" class="size-4" /> Tanya via WhatsApp</a>
    <p class="text-center text-[11px] text-ink/50">WhatsApp hanya untuk konsultasi. Pemesanan dilakukan melalui website.</p>
</form>

@once
@push('scripts')
<script>
    const rp = n => 'Rp' + Math.round(n || 0).toLocaleString('id-ID');
    function rentalForm(c) {
        return {
            ...c, qty: 1, size: '', loading: false, error: '',
            q: { stock: null, days: 1, rental: c.price, deposit: c.deposit, total: c.price + c.deposit, ok: !c.hasSizes },
            fixReturn() { if (this.returnDate < this.pickupDate) this.returnDate = this.pickupDate; },
            async check() {
                this.error = '';
                const pickup = `${this.pickupDate} ${this.pickupTime}`, ret = `${this.returnDate} ${this.returnTime}`;
                if (new Date(ret.replace(' ', 'T')) <= new Date(pickup.replace(' ', 'T'))) { this.error = 'Waktu kembali harus setelah waktu ambil.'; this.q.ok = false; return; }
                this.loading = true;
                try {
                    const u = new URL(this.url);
                    Object.entries({ kind: this.kind, id: this.id, pickup, return: ret, qty: this.qty, size: this.size }).forEach(([k, v]) => { if (v !== '') u.searchParams.set(k, v); });
                    const r = await fetch(u, { headers: { Accept: 'application/json' } });
                    if (!r.ok) throw new Error();
                    const res = await r.json();
                    this.q = res;
                    if (res.sizes && Object.keys(res.sizes).length) this.sizes = res.sizes;
                } catch (e) { this.error = 'Gagal memeriksa ketersediaan.'; this.q.ok = false; }
                this.loading = false;
            },
        };
    }
</script>
@endpush
@endonce
