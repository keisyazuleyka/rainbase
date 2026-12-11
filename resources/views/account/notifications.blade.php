@extends('layouts.account')
@section('title', 'Notifikasi')
@section('account')
<div class="flex items-center justify-between"><h1 class="text-2xl font-extrabold">Notifikasi</h1><form method="post" action="{{ route('notifications.read') }}">@csrf<button class="btn-ghost btn-sm">Tandai semua dibaca</button></form></div>
<div class="mt-5 divide-y divide-black/5 rounded-lg border border-black/8 bg-white">
@forelse ($items as $n)
    <a href="{{ $n->url ?? '#' }}" class="flex gap-3 px-4 py-3.5 hover:bg-mist-50 {{ $n->read_at ? '' : 'bg-mist-50' }}"><span class="mt-1.5 size-2 shrink-0 rounded-full {{ $n->read_at ? 'bg-black/15' : 'bg-forest' }}"></span><span><b class="block text-sm">{{ $n->title }}</b><span class="text-sm text-ink/65">{{ $n->body }}</span><span class="mt-0.5 block text-xs text-ink/45">{{ $n->created_at->diffForHumans() }}</span></span></a>
@empty<p class="p-8 text-center text-sm text-ink/55">Belum ada notifikasi.</p>@endforelse
</div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
