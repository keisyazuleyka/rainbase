@props(['product'])
<article class="group card flex flex-col overflow-hidden transition duration-200 hover:-translate-y-0.5 hover:border-forest/30 hover:shadow-md">
    <a href="{{ route('product', $product) }}" class="relative block aspect-[4/3] overflow-hidden bg-mist-50">
        <img src="{{ $product->mainImage() }}" alt="{{ $product->name }}" loading="lazy"
            onerror="this.onerror=null;this.src='{{ asset('images/placeholder.svg') }}'"
            class="size-full object-cover transition duration-500 group-hover:scale-105">
        <span class="absolute right-2.5 top-2.5 grid size-7 place-items-center rounded-full bg-white/90 text-ink/45 shadow-xs transition group-hover:text-forest"><x-icon name="heart" class="size-4" /></span>
    </a>
    <div class="flex flex-1 flex-col p-3.5">
        @if ($product->brand)
            <div class="mb-0.5 flex items-center gap-1.5">
                @if ($product->brand->logoUrl())
                    <span class="inline-flex shrink-0 items-center {{ in_array($product->brand->slug, ['eiger', 'consina']) ? 'rounded bg-forest px-1 py-0.5' : '' }}">
                        <img src="{{ $product->brand->logoUrl() }}" alt="" class="h-2.5 w-auto max-w-[36px] object-contain">
                    </span>
                @endif
                <span class="truncate text-[11px] font-medium text-ink/55">{{ $product->brand->name }}</span>
            </div>
        @endif
        <a href="{{ route('product', $product) }}" class="line-clamp-1 text-sm font-bold text-ink transition-colors group-hover:text-forest">{{ $product->name }}</a>
        <p class="mt-0.5 tabular-nums text-sm font-extrabold text-forest">{{ rp($product->price_per_day) }} <span class="text-xs font-normal text-ink/55">/ hari</span></p>
        <div class="mt-1.5 flex items-center gap-1.5 text-[11px] {{ ($product->stock ?? 1) > 0 ? 'text-moss-700' : 'text-red-600' }}">
            <span class="size-1.5 rounded-full {{ ($product->stock ?? 1) > 2 ? 'bg-moss' : (($product->stock ?? 1) > 0 ? 'bg-amber-500' : 'bg-red-500') }}"></span>
            {{ ($product->stock ?? 1) > 0 ? 'Tersedia '.$product->stock.' unit' : 'Tidak tersedia' }}
        </div>
        <a href="{{ route('product', $product) }}" class="btn-primary btn-sm mt-3 w-full">Sewa</a>
    </div>
</article>
