@extends('layouts.panel')
@section('title', $voucher->exists ? 'Edit Voucher' : 'Tambah Voucher')
@section('heading', $voucher->exists ? 'Edit Voucher '.$voucher->code : 'Buat Voucher Baru')
@section('content')
<form method="post" action="{{ $voucher->exists ? route('admin.vouchers.update', $voucher) : route('admin.vouchers.store') }}" class="card max-w-2xl space-y-4 p-5">
    @csrf @if($voucher->exists) @method('PUT') @endif
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label">Kode Voucher</label><input name="code" value="{{ old('code', $voucher->code) }}" class="input uppercase" required></div>
        <div><label class="label">Judul Promo</label><input name="title" value="{{ old('title', $voucher->title) }}" class="input" required></div>
        <div><label class="label">Tipe Diskon</label><select name="type" class="input"><option value="percent" @selected(old('type', $voucher->type) === 'percent')>Persentase (%)</option><option value="fixed" @selected(old('type', $voucher->type) === 'fixed')>Nominal Tetap (Rp)</option></select></div>
        <div><label class="label">Nilai</label><input type="number" name="value" value="{{ old('value', $voucher->value) }}" min="1" class="input" required></div>
        <div><label class="label">Maksimal Diskon (Rp, opsional)</label><input type="number" name="max_discount" value="{{ old('max_discount', $voucher->max_discount) }}" class="input"></div>
        <div><label class="label">Minimal Transaksi Sewa (Rp)</label><input type="number" name="min_transaction" value="{{ old('min_transaction', $voucher->min_transaction) }}" min="0" class="input"></div>
        <div><label class="label">Mulai Berlaku</label><input type="datetime-local" name="starts_at" value="{{ old('starts_at', $voucher->starts_at?->format('Y-m-d\TH:i')) }}" class="input"></div>
        <div><label class="label">Berakhir</label><input type="datetime-local" name="ends_at" value="{{ old('ends_at', $voucher->ends_at?->format('Y-m-d\TH:i')) }}" class="input"></div>
        <div><label class="label">Batas Penggunaan</label><input type="number" name="usage_limit" value="{{ old('usage_limit', $voucher->usage_limit) }}" min="1" class="input" placeholder="Kosong = tanpa batas"></div>
    </div>
    <div><label class="label">Deskripsi</label><textarea name="description" rows="2" class="input">{{ old('description', $voucher->description) }}</textarea></div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $voucher->is_active)) class="rounded border-black/30 text-forest"> Aktif</label>
    <div class="flex gap-3"><button class="btn-primary">Simpan Voucher</button><a href="{{ route('admin.vouchers.index') }}" class="btn-outline">Batal</a></div>
</form>
@endsection
