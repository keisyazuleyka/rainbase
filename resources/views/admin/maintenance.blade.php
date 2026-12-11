@extends('layouts.panel')
@section('title', 'Maintenance')
@section('heading', 'Jadwal & Riwayat Maintenance')
@section('content')
<div class="grid gap-6 lg:grid-cols-[1fr_320px]">
    <div>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>Unit</th><th>Alasan</th><th>Jadwal</th><th>Biaya</th><th>Status</th><th></th></tr></thead><tbody>
        @forelse ($items as $m)
            <tr>
                <td><span class="font-mono text-xs font-bold text-forest">{{ $m->unit->code }}</span><p class="text-xs text-ink/55">{{ $m->unit->product->name }}</p></td>
                <td class="text-sm">{{ $m->reason }}</td>
                <td class="text-xs">{{ $m->starts_on->format('d M') }} – {{ $m->ends_on->format('d M Y') }}</td>
                <td><form method="post" action="{{ route('admin.maintenance.update', $m) }}" class="flex items-center gap-2">@csrf @method('PUT')
                    <input type="number" name="cost" value="{{ $m->cost }}" class="input w-24 py-1 text-xs"></td>
                <td><select name="status" class="input w-auto py-1 pr-7 text-xs">@foreach (['scheduled' => 'Terjadwal', 'in_progress' => 'Dikerjakan', 'completed' => 'Selesai'] as $k => $l)<option value="{{ $k }}" @selected($m->status === $k)>{{ $l }}</option>@endforeach</select></td>
                <td class="text-right"><button class="btn-outline btn-sm">Simpan</button></form></td>
            </tr>
        @empty<tr><td colspan="6" class="py-10 text-center text-ink/55">Belum ada jadwal maintenance.</td></tr>@endforelse
        </tbody></table></div>
        <div class="mt-4">{{ $items->links() }}</div>
    </div>

    <form method="post" action="{{ route('admin.maintenance.store') }}" class="card h-fit space-y-3 p-5">
        @csrf
        <h2 class="font-bold">Jadwalkan Maintenance</h2>
        <div><label class="label">Unit</label><select name="product_unit_id" class="input" required>@foreach ($units as $u)<option value="{{ $u->id }}">{{ $u->code }} · {{ $u->product->name }}</option>@endforeach</select></div>
        <div><label class="label">Alasan</label><input name="reason" class="input" required placeholder="Perbaikan frame / cuci tenda"></div>
        <div class="grid grid-cols-2 gap-2">
            <div><label class="label">Mulai</label><input type="date" name="starts_on" value="{{ now()->toDateString() }}" class="input" required></div>
            <div><label class="label">Selesai</label><input type="date" name="ends_on" value="{{ now()->addDays(2)->toDateString() }}" class="input" required></div>
        </div>
        <div><label class="label">Estimasi Biaya (Rp)</label><input type="number" name="cost" value="0" min="0" class="input"></div>
        <div><label class="label">Status Awal</label><select name="status" class="input"><option value="in_progress">Langsung Dikerjakan</option><option value="scheduled">Terjadwal</option></select></div>
        <button class="btn-primary btn-block">Simpan Jadwal</button>
    </form>
</div>
@endsection
