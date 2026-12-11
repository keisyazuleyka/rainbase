@extends('layouts.panel')
@section('title', 'Akun Staff')
@section('heading', 'Manajemen Akun Staff')
@section('content')
<div class="grid gap-6 lg:grid-cols-[1fr_320px]">
    <div class="table-wrap"><table class="data-table"><thead><tr><th>Nama &amp; Email</th><th>HP</th><th>Aktif</th><th></th></tr></thead><tbody>
    @foreach ($staff as $s)
        <tr>
            <td><form method="post" action="{{ route('admin.staff.update', $s) }}" class="space-y-1">@csrf @method('PUT')
                <input name="name" value="{{ $s->name }}" class="input py-1 text-sm" required><p class="text-xs text-ink/55">{{ $s->email }}</p></td>
            <td><input name="phone" value="{{ $s->phone }}" class="input w-32 py-1 text-xs"><input type="password" name="password" placeholder="Sandi baru (opsional)" class="input mt-1 w-32 py-1 text-xs"></td>
            <td><input type="checkbox" name="is_active" value="1" @checked($s->is_active) class="rounded border-black/30 text-forest"></td>
            <td class="text-right whitespace-nowrap"><button class="btn-outline btn-sm">Simpan</button></form>
                <form method="post" action="{{ route('admin.staff.destroy', $s) }}" class="inline" onsubmit="return confirm('Hapus akun staff ini?')">@csrf @method('DELETE')<button class="btn-danger btn-sm">Hapus</button></form></td>
        </tr>
    @endforeach
    </tbody></table></div>

    <form method="post" action="{{ route('admin.staff.store') }}" class="card h-fit space-y-3 p-5">
        @csrf
        <h2 class="font-bold">Tambah Akun Staff</h2>
        <div><label class="label">Nama</label><input name="name" class="input" required></div>
        <div><label class="label">Email</label><input type="email" name="email" class="input" required></div>
        <div><label class="label">Nomor HP</label><input name="phone" class="input"></div>
        <div><label class="label">Kata Sandi</label><input type="password" name="password" class="input" required></div>
        <button class="btn-primary btn-block">Buat Akun Staff</button>
    </form>
</div>
@endsection
