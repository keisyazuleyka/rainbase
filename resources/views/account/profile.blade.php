@extends('layouts.account')
@section('title', 'Profil')
@section('account')
<h1 class="text-2xl font-extrabold">Profil</h1>
<form method="post" action="{{ route('account.profile.update') }}" class="card mt-5 max-w-2xl space-y-4 p-5">
    @csrf @method('PUT')
    @php($u = auth()->user())
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label">Nama lengkap</label><input name="name" value="{{ old('name', $u->name) }}" class="input" required>@error('name')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div><label class="label">Email</label><input type="email" name="email" value="{{ old('email', $u->email) }}" class="input" required>@error('email')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div><label class="label">Nomor WhatsApp</label><input name="phone" value="{{ old('phone', $u->phone) }}" class="input" required>@error('phone')<p class="field-error">{{ $message }}</p>@enderror</div>
        <div><label class="label">Kota</label><input name="city" value="{{ old('city', $u->city) }}" class="input"></div>
        <div class="sm:col-span-2"><label class="label">Alamat</label><textarea name="address" rows="2" class="input">{{ old('address', $u->address) }}</textarea></div>
    </div>
    <div class="border-t border-black/8 pt-4"><p class="mb-3 text-sm font-semibold">Ganti kata sandi <span class="font-normal text-ink/50">(opsional)</span></p>
        <div class="grid gap-4 sm:grid-cols-2"><div><input type="password" name="password" placeholder="Kata sandi baru" class="input" autocomplete="new-password">@error('password')<p class="field-error">{{ $message }}</p>@enderror</div><input type="password" name="password_confirmation" placeholder="Ulangi kata sandi" class="input" autocomplete="new-password"></div></div>
    <button class="btn-primary">Simpan Perubahan</button>
</form>
@endsection
