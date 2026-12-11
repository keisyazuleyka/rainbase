@extends('layouts.panel')
@section('title', 'Booking '.$booking->code)
@section('heading', 'Booking '.$booking->code)
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('staff.bookings') }}" class="text-sm text-ink/60 hover:text-forest">← Daftar booking</a>
    <div class="flex flex-wrap gap-2">
        <x-status :status="$booking->status" />
        <x-status :status="$booking->payment_status" />
        <a href="{{ route('account.bookings.invoice', $booking) }}" class="btn-outline btn-sm" target="_blank"><x-icon name="download" class="size-4" /> Invoice</a>
    </div>
</div>

<div class="grid gap-5 xl:grid-cols-[1fr_340px]">
    <div class="space-y-5">
        {{-- Operational Action Bar --}}
        @if ($booking->fulfillment === 'undecided')
            <div class="rounded-md border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
                <b>Perhatian:</b> Customer belum menentukan metode pengambilan (<b>Tentukan Nanti</b>). Jangan membuat jadwal pickup atau delivery sebelum metode ditetapkan.
            </div>
        @endif
        <section class="panel flex flex-wrap items-center justify-between gap-3">
            <div><p class="text-xs font-semibold uppercase tracking-wider text-ink/50">Aksi Operasional</p><p class="text-sm font-bold">{{ $booking->statusLabel() }}</p></div>
            <div class="flex flex-wrap gap-2">
                @if ($booking->status === 'confirmed')
                    <form method="post" action="{{ route('staff.bookings.prepare', $booking) }}">@csrf<button class="btn-primary">1. Siapkan Peralatan</button></form>
                @elseif ($booking->status === 'ready_for_pickup')
                    <a href="{{ route('staff.bookings.pickup', $booking) }}" class="btn-primary">2. Proses Pickup &amp; Checklist</a>
                @elseif ($booking->status === 'rented')
                    @if ($booking->isLate())
                        <a href="{{ $booking->overdueWaUrl() }}" target="_blank" rel="noopener" class="btn-outline border-red-300 text-red-700 hover:bg-red-50">Kirim Peringatan WA</a>
                    @endif
                    <a href="{{ route('staff.bookings.return', $booking) }}" class="btn-primary">3. Proses Pengembalian</a>
                @endif
            </div>
        </section>

        @if ($booking->status === 'returned')
        <form method="post" action="{{ route('staff.bookings.settle', $booking) }}" class="card space-y-4 p-5">
            @csrf
            <h2 class="font-bold">Selesaikan Transaksi &amp; Deposit</h2>
            <p class="text-sm text-ink/70">Deposit dipegang: <b>{{ rp($booking->deposit?->held() ?? 0) }}</b> · Sisa tagihan: <b>{{ rp($booking->outstanding()) }}</b></p>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="label">Potong dari deposit (Rp)</label><input type="number" name="deduct" min="0" max="{{ min($booking->deposit?->held() ?? 0, $booking->extrasTotal()) }}" value="{{ min($booking->deposit?->held() ?? 0, $booking->extrasTotal()) }}" class="input"></div>
                <div><label class="label">Alasan potongan</label><input name="reason" value="{{ $booking->penalty_amount ? 'Denda keterlambatan' : '' }}" class="input" placeholder="Opsional"></div>
            </div>
            <button class="btn-primary">Selesaikan &amp; Kembalikan Sisa Deposit</button>
        </form>
        @endif

        <section class="card p-5">
            <h2 class="mb-3 font-bold">Penyewa &amp; Jadwal</h2>
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-ink/55">Nama</dt><dd><a href="{{ route('staff.customers.show', $booking->user) }}" class="font-semibold text-forest hover:underline">{{ $booking->customer_name }}</a></dd></div>
                <div><dt class="text-xs text-ink/55">WhatsApp / Email</dt><dd>{{ $booking->customer_phone }} · {{ $booking->customer_email }}</dd></div>
                <div><dt class="text-xs text-ink/55">Jadwal Ambil</dt><dd class="font-semibold">{{ $booking->pickup_at->format('d M Y, H:i') }}</dd></div>
                <div><dt class="text-xs text-ink/55">Jadwal Kembali</dt><dd class="font-semibold">{{ $booking->return_at->format('d M Y, H:i') }}</dd></div>
                <div><dt class="text-xs text-ink/55">Pengambilan &amp; Return</dt><dd><b>{{ $booking->fulfillmentLabel() }}</b> · {{ $booking->return_method === 'rainbase_pickup' ? 'Pickup oleh Rainbase' : 'Return Mandiri' }}</dd></div>
                <div><dt class="text-xs text-ink/55">Penerima &amp; Alamat</dt><dd>{{ $booking->recipient_name ?? $booking->customer_name }} ({{ $booking->recipient_phone ?? $booking->customer_phone }})<br>{{ $booking->customer_address }} @if($booking->delivery_landmark)<span class="text-xs text-ink/55">· Patokan: {{ $booking->delivery_landmark }}</span>@endif</dd></div>
                @if($booking->actual_return_at)<div><dt class="text-xs text-ink/55">Kembali Aktual</dt><dd class="font-semibold text-forest">{{ $booking->actual_return_at->format('d M Y, H:i') }} ({{ $booking->returnRecord?->late_minutes ?? 0 }} mnt terlambat)</dd></div>@endif
            </dl>
        </section>

        <section><h2 class="mb-3 font-bold">Perlengkapan</h2><x-booking-items :booking="$booking" /></section>

        @if ($booking->deliveries->count())
        <section class="card p-5">
            <div class="mb-3 flex items-center justify-between"><h2 class="font-bold">Jadwal Delivery &amp; Pickup</h2><a href="{{ route('staff.deliveries', ['q' => $booking->code]) }}" class="text-xs font-semibold text-forest hover:underline">Kelola di Halaman Delivery →</a></div>
            <div class="space-y-2.5 text-sm">
            @foreach ($booking->deliveries as $del)
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-black/8 bg-mist-50 p-3">
                    <div><b>{{ $del->typeLabel() }}</b> · {{ $del->scheduled_at->format('d M Y H:i') }} ({{ number_format($del->distance_km, 1) }} km · {{ rp($del->fee) }})</div>
                    <x-status :status="$del->status" type="delivery" />
                </div>
            @endforeach
            </div>
        </section>
        @endif

        @if ($booking->checklists->count())
        <section><h2 class="mb-3 font-bold">Checklist Unit Fisik</h2>
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Tahap</th><th>Kode Unit</th><th>Kondisi</th><th>Aksesori</th><th>Catatan</th></tr></thead><tbody>
            @foreach ($booking->checklists as $c)
                <tr><td><span class="badge bg-mist text-forest ring-forest/15">{{ $c->stage === 'pickup' ? 'Ambil' : 'Kembali' }}</span></td><td class="font-mono text-xs font-bold">{{ $c->unit->code }}</td><td>{{ $c->condition }}</td><td class="text-xs">{{ implode(', ', $c->accessories ?? []) ?: '-' }} @if(!$c->accessories_complete)<span class="text-red-600">(tidak lengkap)</span>@endif</td><td class="text-xs text-ink/60">{{ $c->notes ?? '-' }}</td></tr>
            @endforeach</tbody></table></div></section>
        @endif

        <section><h2 class="mb-3 font-bold">Pembayaran</h2>
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Ref</th><th>Kanal</th><th>Metode</th><th>Nominal</th><th>Status</th><th></th></tr></thead><tbody>
            @forelse ($booking->payments as $p)
                <tr><td class="font-mono text-xs">{{ $p->reference }}</td><td class="text-xs uppercase">{{ $p->channel }}</td><td>{{ \App\Models\Booking::METHODS[$p->method] ?? $p->method }}</td><td class="font-semibold">{{ rp($p->amount) }}</td><td><x-status :status="$p->status" /></td>
                <td class="text-right">@if($p->status === 'pending')<form method="post" action="{{ route('staff.bookings.verify', [$booking, $p]) }}">@csrf<button class="btn-moss btn-sm">Verifikasi</button></form>@endif</td></tr>
            @empty<tr><td colspan="6" class="py-6 text-center text-ink/55">Belum ada pembayaran.</td></tr>@endforelse
            </tbody></table></div>
        </section>
    </div>

    <aside class="space-y-4">
        <div class="card p-5"><h2 class="mb-3 font-bold">Ringkasan Keuangan</h2><x-booking-money :booking="$booking" />
            @if ($booking->deposit)<p class="mt-3 text-xs text-ink/60">Status deposit: <b>{{ $booking->deposit->status }}</b> (dipegang {{ rp($booking->deposit->held()) }}, dikembalikan {{ rp($booking->deposit->refunded) }})</p>@endif</div>

        @if ($booking->outstanding() > 0 && ! in_array($booking->status, ['cancelled', 'expired']))
        <form method="post" action="{{ route('staff.bookings.payment', $booking) }}" class="card space-y-3 p-5">
            @csrf
            <h3 class="text-sm font-bold">Catat Pembayaran Offline</h3>
            <div><label class="label">Nominal (Rp)</label><input type="number" name="amount" value="{{ $booking->outstanding() }}" min="1000" max="{{ $booking->outstanding() }}" class="input" required></div>
            <div><label class="label">Metode</label><select name="method" class="input"><option value="cash">Tunai</option><option value="debit">Kartu Debit</option><option value="qris">QRIS</option><option value="bank_transfer">Transfer Bank</option></select></div>
            <div><label class="label">Catatan</label><input name="note" class="input" placeholder="Opsional"></div>
            <button class="btn-primary btn-block">Simpan Pembayaran</button>
        </form>
        @endif

        @if (auth()->user()->isAdmin() && in_array($booking->status, ['pending', 'waiting_payment', 'confirmed', 'ready_for_pickup']))
        <form method="post" action="{{ route('staff.bookings.fulfillment', $booking) }}" class="card space-y-3 p-5" x-data="{ fm: '{{ $booking->fulfillment }}' }">
            @csrf
            <h3 class="text-sm font-bold">Admin: Ubah Metode Pengambilan</h3>
            <select name="fulfillment" x-model="fm" class="input text-xs">
                @foreach (\App\Models\Booking::FULFILLMENT_LABELS as $k => $l)
                    <option value="{{ $k }}" @selected($booking->fulfillment === $k)>{{ $l }}</option>
                @endforeach
            </select>
            <div x-show="fm === 'delivery'" x-cloak class="space-y-2">
                <input name="customer_address" value="{{ $booking->customer_address }}" placeholder="Alamat lengkap" class="input text-xs">
                <input type="hidden" name="delivery_lat" value="{{ $booking->delivery_lat ?? setting('map_lat') }}">
                <input type="hidden" name="delivery_lng" value="{{ $booking->delivery_lng ?? setting('map_lng') }}">
            </div>
            <input name="reason" required placeholder="Alasan perubahan (wajib)" class="input text-xs">
            <button class="btn-outline btn-sm btn-block">Simpan Metode</button>
        </form>
        @endif

        @if (in_array($booking->status, ['pending', 'waiting_payment', 'confirmed', 'ready_for_pickup']))
        <form method="post" action="{{ route('staff.bookings.cancel', $booking) }}" class="card space-y-3 p-5" onsubmit="return confirm('Batalkan booking ini dan lepas stok?')">
            @csrf
            <h3 class="text-sm font-bold text-red-700">Batalkan Booking</h3>
            <input name="reason" required placeholder="Alasan pembatalan" class="input">
            <button class="btn-danger btn-block">Batalkan</button>
        </form>
        @endif

        <div class="card p-4"><h3 class="mb-2 text-xs font-bold uppercase text-ink/50">Riwayat Status</h3><ul class="space-y-2 text-xs">@foreach ($booking->histories as $h)<li><b>{{ \App\Models\Booking::LABELS[$h->to_status] ?? $h->to_status }}</b> · {{ $h->created_at->format('d M H:i') }}@if($h->note)<p class="text-ink/55">{{ $h->note }} @if($h->user)({{ $h->user->name }})@endif</p>@endif</li>@endforeach</ul></div>
    </aside>
</div>
@endsection
