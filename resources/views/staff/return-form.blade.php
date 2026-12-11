@extends('layouts.panel')
@section('title', 'Return '.$booking->code)
@section('heading', 'Inspeksi Pengembalian · '.$booking->code)
@section('content')
<form method="post" action="{{ route('staff.bookings.return.store', $booking) }}" class="space-y-5"
    x-data="{ sched: new Date('{{ $booking->return_at->format('Y-m-d\TH:i') }}'), ret: '{{ now()->format('Y-m-d\TH:i') }}', rate: {{ (int) setting('late_fee_per_hour', 10000) }},
    get lateMins() { const d = (new Date(this.ret) - this.sched) / 60000; return d > 0 ? Math.ceil(d) : 0 },
    get penalty() { return this.lateMins > 0 ? Math.ceil(this.lateMins / 60) * this.rate : 0 } }">
    @csrf
    <div class="card grid gap-4 p-5 sm:grid-cols-3">
        <div><p class="text-xs text-ink/55">Jadwal Kembali</p><p class="font-bold">{{ $booking->return_at->format('d M Y, H:i') }}</p></div>
        <div><label class="label">Waktu Kembali Aktual</label><input type="datetime-local" name="returned_at" x-model="ret" class="input" required></div>
        <div class="rounded-md p-3" :class="penalty ? 'bg-red-50 text-red-800' : 'bg-mist text-forest'">
            <p class="text-xs">Denda Keterlambatan (otomatis)</p>
            <p class="text-lg font-extrabold" x-text="'Rp' + penalty.toLocaleString('id-ID')"></p>
            <p class="text-xs" x-text="lateMins ? lateMins + ' menit terlambat' : 'Tepat waktu'"></p>
        </div>
    </div>

    <div class="space-y-3">
        @foreach ($booking->checklists as $c)
            <div class="card grid gap-3 p-4 sm:grid-cols-5" x-data="{ res: 'good' }">
                <div class="sm:col-span-2">
                    <p class="font-mono text-xs font-bold text-forest">{{ $c->unit->code }}</p>
                    <p class="font-semibold">{{ $c->unit->product->name }}</p>
                    <p class="text-xs text-ink/55">Awal: {{ $c->condition }} · Aksesori: {{ implode(', ', $c->accessories ?? []) ?: '-' }}</p>
                </div>
                <div><label class="label">Hasil Inspeksi</label><select name="units[{{ $c->id }}][result]" x-model="res" class="input"><option value="good">Baik</option><option value="damaged">Rusak</option><option value="lost">Hilang</option></select></div>
                <div><label class="label">Biaya Kerusakan (Rp)</label><input type="number" name="units[{{ $c->id }}][charge]" min="0" value="0" class="input" :disabled="res === 'good'"></div>
                <div><label class="label">Catatan</label><input name="units[{{ $c->id }}][notes]" class="input" placeholder="Opsional">
                    <label class="mt-2 flex items-center gap-1.5 text-xs"><input type="checkbox" name="units[{{ $c->id }}][missing_accessories]" value="1" class="rounded border-black/30 text-forest"> Aksesori kurang</label>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card p-5"><label class="label">Catatan Pengembalian</label><textarea name="notes" rows="2" class="input"></textarea></div>
    <div class="flex gap-3"><button class="btn-primary">Simpan Inspeksi Pengembalian</button><a href="{{ route('staff.bookings.show', $booking) }}" class="btn-outline">Batal</a></div>
</form>
@endsection
