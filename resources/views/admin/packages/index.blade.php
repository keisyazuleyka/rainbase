@extends('layouts.panel')
@section('title', 'Paket Camping')
@section('heading', 'Manajemen Paket Camping')
@section('content')
<div class="mb-4 flex justify-end"><a href="{{ route('admin.packages.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Tambah Paket</a></div>
<div class="grid gap-4 md:grid-cols-2">
@foreach ($packages as $pk)
    <div class="card flex flex-col justify-between p-5">
        <div>
            <div class="flex items-start justify-between gap-2">
                <h2 class="text-lg font-bold">{{ $pk->name }}</h2>
                <div class="flex flex-wrap gap-1.5">
                    <span class="badge {{ ($pk->category ?? 'camping') === 'tektok' ? 'bg-olive/15 text-ink' : 'bg-forest/10 text-forest' }}">{{ ($pk->category ?? 'camping') === 'tektok' ? 'Paket Tektok' : 'Paket Camping' }}</span>
                    <span class="badge {{ $pk->is_visible ? 'bg-mist text-forest ring-forest/15' : 'bg-black/5 text-ink/50' }}">{{ $pk->is_visible ? 'Tampil' : 'Tersembunyi' }}</span>
                </div>
            </div>
            <p class="mt-1 text-sm text-ink/65">{{ $pk->description }}</p>
            <ul class="mt-3 space-y-1 text-xs text-ink/70">@foreach ($pk->items as $i)<li>{{ $i->quantity }}× {{ $i->product->name }}@if($i->size) (Ukuran {{ $i->size }})@endif</li>@endforeach</ul>
        </div>
        <div class="mt-5 flex items-center justify-between border-t border-black/8 pt-3">
            <div><p class="font-bold text-forest">{{ rp($pk->price_per_day) }}/hari</p><p class="text-xs text-ink/55">Deposit {{ rp($pk->deposit) }}</p></div>
            <div class="flex gap-2"><a href="{{ route('admin.packages.edit', $pk) }}" class="btn-outline btn-sm">Edit</a>
                <form method="post" action="{{ route('admin.packages.destroy', $pk) }}" onsubmit="return confirm('Hapus paket?')">@csrf @method('DELETE')<button class="btn-danger btn-sm">Hapus</button></form></div>
        </div>
    </div>
@endforeach
</div>
@endsection
