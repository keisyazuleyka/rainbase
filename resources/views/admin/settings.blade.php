@extends('layouts.panel')
@section('title', 'Pengaturan Bisnis')
@section('heading', 'Pengaturan Bisnis & Lokasi Google Maps')
@section('content')
<form method="post" action="{{ route('admin.settings.update') }}" class="grid gap-6 lg:grid-cols-3">
    @csrf @method('PUT')
    <div class="space-y-5 lg:col-span-2">
        <section class="card space-y-4 p-5">
            <h2 class="font-bold">Informasi Bisnis &amp; Kontak</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label">Nama Bisnis</label><input name="business_name" value="{{ old('business_name', $s['business_name']) }}" class="input" required></div>
                <div><label class="label">Telepon</label><input name="business_phone" value="{{ old('business_phone', $s['business_phone']) }}" class="input" required></div>
                <div><label class="label">Email</label><input type="email" name="business_email" value="{{ old('business_email', $s['business_email']) }}" class="input" required></div>
                <div><label class="label">Nomor WhatsApp Konsultasi (628…)</label><input name="whatsapp_number" value="{{ old('whatsapp_number', $s['whatsapp_number']) }}" class="input" required></div>
                <div class="sm:col-span-2"><label class="label">Area Layanan</label><input name="service_coverage" value="{{ old('service_coverage', $s['service_coverage']) }}" class="input" required></div>
                <div class="sm:col-span-2"><label class="label">Jam Operasional (teks tampilan)</label><textarea name="operating_hours" rows="2" class="input" required>{{ old('operating_hours', $s['operating_hours']) }}</textarea></div>
                <div><label class="label">Jam Buka (0–23)</label><input type="number" name="open_hour" value="{{ old('open_hour', $s['open_hour']) }}" class="input" required></div>
                <div><label class="label">Jam Tutup (1–23)</label><input type="number" name="close_hour" value="{{ old('close_hour', $s['close_hour']) }}" class="input" required></div>
            </div>
        </section>

        <section class="card space-y-4 p-5">
            <h2 class="font-bold">Lokasi &amp; Google Maps</h2>
            <div><label class="label">Alamat Lengkap</label><textarea name="address" rows="2" class="input" required>{{ old('address', $s['address']) }}</textarea></div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="address_is_temporary" value="1" @checked(old('address_is_temporary', $s['address_is_temporary']) === '1') class="rounded border-black/30 text-forest"> Tandai sebagai alamat sementara</label>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label">Latitude</label><input name="map_lat" value="{{ old('map_lat', $s['map_lat']) }}" class="input" required></div>
                <div><label class="label">Longitude</label><input name="map_lng" value="{{ old('map_lng', $s['map_lng']) }}" class="input" required></div>
            </div>
        </section>

        <section class="card space-y-4 p-5">
            <h2 class="font-bold">Aturan Sewa, Delivery &amp; Pembayaran</h2>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="delivery_enabled" value="1" @checked(old('delivery_enabled', $s['delivery_enabled'] ?? '1') === '1') class="rounded border-black/30 text-forest"> Aktifkan layanan Rainbase Delivery &amp; Pickup</label>
            <div class="grid gap-4 sm:grid-cols-3">
                <div><label class="label">Denda Terlambat / Jam (Rp)</label><input type="number" name="late_fee_per_hour" value="{{ old('late_fee_per_hour', $s['late_fee_per_hour']) }}" class="input" required></div>
                <div><label class="label">Batas Bayar Default (Menit)</label><input type="number" name="payment_deadline_minutes" value="{{ old('payment_deadline_minutes', $s['payment_deadline_minutes']) }}" class="input" required></div>
                <div><label class="label">Maks Radius Delivery (km)</label><input type="number" step="0.5" name="delivery_max_km" value="{{ old('delivery_max_km', $s['delivery_max_km'] ?? 30) }}" class="input" required></div>
            </div>
            <div class="grid gap-3 sm:grid-cols-5">
                <div><label class="label">QRIS (mnt)</label><input type="number" name="deadline_qris_minutes" value="{{ old('deadline_qris_minutes', $s['deadline_qris_minutes'] ?? 15) }}" class="input" required></div>
                <div><label class="label">Debit (mnt)</label><input type="number" name="deadline_debit_minutes" value="{{ old('deadline_debit_minutes', $s['deadline_debit_minutes'] ?? 15) }}" class="input" required></div>
                <div><label class="label">Virtual Account (mnt)</label><input type="number" name="deadline_va_minutes" value="{{ old('deadline_va_minutes', $s['deadline_va_minutes'] ?? 60) }}" class="input" required></div>
                <div><label class="label">Transfer Manual (mnt)</label><input type="number" name="deadline_bank_transfer_minutes" value="{{ old('deadline_bank_transfer_minutes', $s['deadline_bank_transfer_minutes'] ?? 30) }}" class="input" required></div>
                <div><label class="label">Tunai Lokasi (mnt)</label><input type="number" name="deadline_cash_minutes" value="{{ old('deadline_cash_minutes', $s['deadline_cash_minutes'] ?? 120) }}" class="input" required></div>
            </div>
            <div><label class="label">Kebijakan Sewa</label><textarea name="rental_policies" rows="4" class="input" required>{{ old('rental_policies', $s['rental_policies']) }}</textarea></div>
            <div><label class="label">Informasi Rekening Bank</label><textarea name="bank_info" rows="2" class="input" required>{{ old('bank_info', $s['bank_info']) }}</textarea></div>
            <div><label class="label">Informasi QRIS</label><input name="qris_info" value="{{ old('qris_info', $s['qris_info']) }}" class="input" required></div>
        </section>
    </div>

    <aside class="space-y-4">
        <div class="card p-5">
            <h2 class="mb-3 font-bold">Pratinjau Lokasi Asal</h2>
            <x-map class="h-64" />
            <p class="mt-2 text-xs text-ink/55">Titik asal perhitungan jarak delivery: {{ $s['map_lat'] }}, {{ $s['map_lng'] }}</p>
        </div>
        <button class="btn-primary btn-block">Simpan Semua Pengaturan</button>
    </aside>
</form>

<section class="card mt-6 p-5">
    <h2 class="mb-1 font-bold">Tarif Zona Delivery &amp; Pickup Rainbase</h2>
    <p class="mb-4 text-xs text-ink/60">Tarif dihitung berdasarkan estimasi jarak dari titik lokasi operasional di atas. Di luar batas radius maksimal ({{ $s['delivery_max_km'] ?? 30 }} km) otomatis tidak tersedia.</p>
    <form method="post" action="{{ route('admin.settings.zones') }}">
        @csrf @method('PUT')
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Min (km)</th><th>Maks (km)</th><th>Ongkir (Rp)</th><th>Aktif</th></tr></thead><tbody>
        @foreach ($zones as $z)
            <tr>
                <td><input type="number" step="0.1" name="zones[{{ $z->id }}][min_km]" value="{{ $z->min_km }}" class="input w-28 py-1.5 text-sm" required></td>
                <td><input type="number" step="0.1" name="zones[{{ $z->id }}][max_km]" value="{{ $z->max_km }}" class="input w-28 py-1.5 text-sm" required></td>
                <td><input type="number" step="1000" name="zones[{{ $z->id }}][fee]" value="{{ $z->fee }}" class="input w-36 py-1.5 text-sm" required></td>
                <td><input type="checkbox" name="zones[{{ $z->id }}][is_active]" value="1" @checked($z->is_active) class="rounded border-black/30 text-forest"></td>
            </tr>
        @endforeach
            <tr class="bg-mist-50/70">
                <td><input type="number" step="0.1" name="new_min_km" placeholder="Min baru" class="input w-28 py-1.5 text-sm"></td>
                <td><input type="number" step="0.1" name="new_max_km" placeholder="Maks baru" class="input w-28 py-1.5 text-sm"></td>
                <td><input type="number" step="1000" name="new_fee" placeholder="Tarif Rp" class="input w-36 py-1.5 text-sm"></td>
                <td class="text-xs text-ink/50">Zona baru (opsional)</td>
            </tr>
        </tbody></table></div>
        <button class="btn-outline mt-4">Simpan Zona Tarif</button>
    </form>
</section>
@endsection
