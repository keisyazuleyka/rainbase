@extends('layouts.panel')
@section('title', $product->exists ? 'Edit '.$product->name : 'Tambah Produk')
@section('heading', $product->exists ? 'Edit Produk' : 'Tambah Produk Baru')
@section('content')
@php
    $specs = collect($product->specifications ?? ['Kapasitas' => '', 'Berat' => ''])->map(fn ($v, $k) => ['k' => $k, 'v' => $v])->values();
    $brandList = $brands->map(fn ($b) => [
        'id' => $b->id,
        'name' => $b->name,
        'slug' => $b->slug,
        'logo_url' => $b->logoUrl(),
        'dark_bg' => in_array($b->slug, ['eiger', 'consina']),
    ])->values();
    $catMap = $categories->pluck('slug', 'id');
    $suggestionsMap = [
        'tenda-perlengkapan-tidur' => ['naturehike', 'coleman', 'eiger', 'consina', 'decathlon'],
        'tas-perlengkapan-bawaan' => ['deuter', 'osprey', 'eiger', 'consina'],
        'peralatan-memasak-makan' => ['naturehike', 'coleman', 'eiger', 'decathlon'],
        'penerangan-kelistrikan' => ['black-diamond', 'coleman', 'decathlon', 'eiger'],
        'pakaian-alas-kaki' => ['salomon', 'merrell', 'the-north-face', 'columbia', 'eiger', 'jack-wolfskin'],
        'peralatan-camping-pendakian' => ['eiger', 'black-diamond', 'naturehike', 'coleman'],
        'keselamatan-p3k' => ['merrell', 'eiger', 'deuter'],
        'perlengkapan-minum-aksesori' => ['salomon', 'eiger', 'consina', 'decathlon'],
    ];
    $initialCatId = (int) old('category_id', $product->category_id ?: ($categories->first()->id ?? 0));
    $initialBrandId = old('brand_id', $product->brand_id);
@endphp
<div x-data="productFormBrand({
        specs: {{ $specs->toJson() }},
        brands: {{ $brandList->toJson() }},
        catMap: {{ $catMap->toJson() }},
        suggestionsMap: {{ json_encode($suggestionsMap) }},
        categoryId: {{ $initialCatId }},
        brandId: {{ $initialBrandId ? (int) $initialBrandId : 'null' }}
    })">
<form method="post" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" enctype="multipart/form-data" class="max-w-3xl space-y-5">
    @csrf @if($product->exists) @method('PUT') @endif

    <div class="card space-y-4 p-5">
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Nama Produk</label><input name="name" value="{{ old('name', $product->name) }}" class="input" required>@error('name')<p class="field-error">{{ $message }}</p>@enderror</div>
            <div><label class="label">Kategori</label><select name="category_id" x-model.number="categoryId" class="input" required>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected($initialCatId == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
            <div class="relative" @click.outside="open = false">
                <label class="label">Brand</label>
                <input type="hidden" name="brand_id" :value="brandId ?? ''">
                <button type="button" @click="open = !open" class="input flex items-center justify-between gap-2 text-left">
                    <span class="flex min-w-0 items-center gap-2">
                        <template x-if="selectedBrand && selectedBrand.logo_url">
                            <span class="inline-flex h-5 w-10 shrink-0 items-center justify-center rounded px-1" :class="selectedBrand.dark_bg ? 'bg-forest' : 'bg-mist-50'">
                                <img :src="selectedBrand.logo_url" alt="" class="max-h-3.5 w-auto object-contain">
                            </span>
                        </template>
                        <span class="truncate text-sm" :class="selectedBrand ? 'font-medium text-ink' : 'text-ink/50'" x-text="selectedBrand ? selectedBrand.name : '- Tanpa Brand -'"></span>
                    </span>
                    <x-icon name="chevron-down" class="size-4 shrink-0 text-ink/45" />
                </button>
                @error('brand_id')<p class="field-error">{{ $message }}</p>@enderror

                <div x-show="open" x-cloak x-transition class="absolute left-0 right-0 z-30 mt-1 overflow-hidden rounded-lg border border-black/10 bg-white shadow-lg">
                    <div class="border-b border-black/8 p-2">
                        <input type="text" x-model="search" placeholder="Cari brand…" class="input py-1.5 text-xs" @keydown.escape="open = false">
                    </div>
                    <div class="max-h-60 overflow-y-auto p-1 text-sm">
                        <button type="button" @click="selectBrand(null)" class="flex w-full items-center justify-between rounded px-2.5 py-1.5 text-left text-xs text-ink/65 hover:bg-mist-50" :class="brandId === null ? 'bg-mist font-semibold text-forest' : ''">
                            <span>- Tanpa Brand -</span>
                        </button>

                        <template x-if="suggestedBrands.length">
                            <div>
                                <p class="px-2.5 pb-1 pt-2 text-[10px] font-bold uppercase tracking-wider text-moss-700">Saran untuk kategori ini</p>
                                <template x-for="b in suggestedBrands" :key="'sug-'+b.id">
                                    <button type="button" @click="selectBrand(b.id)" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 text-left hover:bg-mist-50" :class="brandId === b.id ? 'bg-mist font-semibold text-forest' : ''">
                                        <span class="inline-flex h-5 w-10 shrink-0 items-center justify-center rounded px-1" :class="b.dark_bg ? 'bg-forest' : 'bg-mist-50'">
                                            <img x-show="b.logo_url" :src="b.logo_url" alt="" class="max-h-3.5 w-auto object-contain">
                                        </span>
                                        <span class="truncate text-xs font-medium text-ink" x-text="b.name"></span>
                                    </button>
                                </template>
                            </div>
                        </template>

                        <template x-if="otherBrands.length">
                            <div>
                                <p class="px-2.5 pb-1 pt-2 text-[10px] font-bold uppercase tracking-wider text-ink/40" x-text="suggestedBrands.length ? 'Semua Brand Lainnya' : 'Semua Brand'"></p>
                                <template x-for="b in otherBrands" :key="'all-'+b.id">
                                    <button type="button" @click="selectBrand(b.id)" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 text-left hover:bg-mist-50" :class="brandId === b.id ? 'bg-mist font-semibold text-forest' : ''">
                                        <span class="inline-flex h-5 w-10 shrink-0 items-center justify-center rounded px-1" :class="b.dark_bg ? 'bg-forest' : 'bg-mist-50'">
                                            <img x-show="b.logo_url" :src="b.logo_url" alt="" class="max-h-3.5 w-auto object-contain">
                                        </span>
                                        <span class="truncate text-xs font-medium text-ink" x-text="b.name"></span>
                                    </button>
                                </template>
                            </div>
                        </template>

                        <p x-show="!suggestedBrands.length && !otherBrands.length" class="px-3 py-3 text-center text-xs text-ink/45">Brand tidak ditemukan.</p>
                    </div>
                    <div class="border-t border-black/8 bg-mist-50/70 p-1.5">
                        <button type="button" @click="open = false; newBrandModal = true" class="flex w-full items-center justify-center gap-1 rounded px-2 py-1.5 text-xs font-semibold text-forest hover:bg-mist">
                            <x-icon name="plus" class="size-3.5" /> Tambah Brand Baru
                        </button>
                    </div>
                </div>
            </div>
            <div><label class="label">Jenis Produk</label><select name="product_type_id" class="input"><option value="">- Pilih Jenis -</option>@foreach ($productTypes as $pt)<option value="{{ $pt->id }}" @selected(old('product_type_id', $product->product_type_id) == $pt->id)>{{ $pt->category->name }} - {{ $pt->name }}</option>@endforeach</select></div>
            <div><label class="label">Harga Sewa / Hari (Rp)</label><input type="number" name="price_per_day" value="{{ old('price_per_day', $product->price_per_day) }}" min="1000" class="input" required></div>
            <div><label class="label">Deposit (Rp)</label><input type="number" name="deposit" value="{{ old('deposit', $product->deposit ?? 50000) }}" min="0" class="input" required></div>
            <div><label class="label">Kondisi</label><input name="condition" value="{{ old('condition', $product->condition) }}" class="input" required></div>
            <div><label class="label">Berat (kg)</label><input type="number" step="0.01" name="weight_kg" value="{{ old('weight_kg', $product->weight_kg) }}" class="input" placeholder="2.5"></div>
            <div><label class="label">Dimensi</label><input name="dimensions" value="{{ old('dimensions', $product->dimensions) }}" class="input" placeholder="240 x 210 x 135 cm"></div>
            @if (!$product->exists)
                <div><label class="label">Jumlah Unit Awal</label><input type="number" name="initial_units" value="{{ old('initial_units', 3) }}" min="1" max="50" class="input" required></div>
            @endif
        </div>
        <div><label class="label">Isi Perlengkapan yang Didapat</label><input name="included_items" value="{{ old('included_items', $product->included_items) }}" class="input" placeholder="1 inner tent, 1 flysheet, 12 pasak, tas"></div>
        <div><label class="label">Deskripsi</label><textarea name="description" rows="3" class="input">{{ old('description', $product->description) }}</textarea></div>
        <div><label class="label">Ketentuan Khusus</label><textarea name="terms" rows="2" class="input">{{ old('terms', $product->terms) }}</textarea></div>
        <div class="flex flex-wrap items-center gap-4 pt-1">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_visible" value="1" @checked(old('is_visible', $product->is_visible)) class="rounded border-black/30 text-forest"> Tampilkan di katalog</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured)) class="rounded border-black/30 text-forest"> Produk rekomendasi</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="has_sizes" value="1" @checked(old('has_sizes', $product->has_sizes)) class="rounded border-black/30 text-forest"> Gunakan variasi ukuran</label>
            <select name="size_type" class="input w-auto py-1 pr-8 text-xs">
                <option value="clothing" @selected(old('size_type', $product->size_type) === 'clothing')>Pakaian (S–XXL)</option>
                <option value="footwear" @selected(old('size_type', $product->size_type) === 'footwear')>Alas Kaki (38–44)</option>
                <option value="bag" @selected(old('size_type', $product->size_type) === 'bag')>Tas / Kapasitas</option>
                <option value="tent" @selected(old('size_type', $product->size_type) === 'tent')>Tenda / Kapasitas</option>
                <option value="custom" @selected(old('size_type', $product->size_type) === 'custom')>Variasi Khusus</option>
            </select>
        </div>
        <div>
            <label class="label">Opsi Variasi / Ukuran Khusus (opsional, pisahkan koma)</label>
            <input name="size_options_text" value="{{ old('size_options_text', is_array($product->size_options) ? implode(', ', $product->size_options) : '') }}" class="input text-xs" placeholder="Kosongkan untuk default S–XXL / 38–44. Contoh: 20L, 35L, 45L, 60L atau 1 Orang, 2 Orang, 4 Orang">
        </div>
    </div>

    <div class="card p-5">
        <div class="mb-3 flex items-center justify-between"><h2 class="text-sm font-bold">Spesifikasi</h2><button type="button" @click="specs.push({k:'',v:''})" class="btn-outline btn-sm">+ Baris</button></div>
        <div class="space-y-2">
            <template x-for="(s, idx) in specs" :key="idx">
                <div class="flex gap-2">
                    <input name="spec_keys[]" x-model="s.k" placeholder="Nama (mis. Berat)" class="input">
                    <input name="spec_vals[]" x-model="s.v" placeholder="Nilai (mis. 2,5 kg)" class="input">
                    <button type="button" @click="specs.splice(idx, 1)" class="btn-danger btn-sm">×</button>
                </div>
            </template>
        </div>
    </div>

    <div class="card space-y-3 p-5">
        <h2 class="text-sm font-bold">Foto Produk</h2>
        @if ($product->exists && $product->images)
            <div class="flex flex-wrap gap-2">@foreach ($product->imageUrls() as $u)<img src="{{ $u }}" alt="" class="size-20 rounded bg-mist object-cover">@endforeach</div>
            <label class="flex items-center gap-2 text-xs text-ink/65"><input type="checkbox" name="replace_images" value="1" class="rounded border-black/30 text-forest"> Ganti semua foto lama dengan upload baru</label>
        @endif
        <input type="file" name="photos[]" multiple accept="image/*" class="input">
    </div>

    <div class="flex gap-3"><button class="btn-primary">Simpan Produk</button><a href="{{ route('admin.products.index') }}" class="btn-outline">Batal</a></div>
</form>

{{-- Inline Modal: Tambah Brand Baru tanpa meninggalkan form produk --}}
<div x-show="newBrandModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-ink/50 p-4 backdrop-blur-[1px]" @keydown.escape.window="newBrandModal = false">
    <div class="card w-full max-w-sm space-y-4 p-5" @click.outside="newBrandModal = false">
        <div class="flex items-center justify-between">
            <h3 class="font-bold">Tambah Brand Baru</h3>
            <button type="button" @click="newBrandModal = false" class="text-ink/50 hover:text-ink"><x-icon name="x" class="size-4" /></button>
        </div>
        <div>
            <label class="label">Nama Brand</label>
            <input type="text" x-model="newBrandName" class="input" placeholder="Mis. Arei Outdoor">
        </div>
        <div>
            <label class="label">Logo Resmi (opsional, SVG/PNG)</label>
            <input type="file" x-ref="newBrandLogo" accept=".svg,.png,.jpg,.jpeg,.webp" class="input text-xs">
        </div>
        <p x-show="brandError" class="text-xs font-medium text-red-600" x-text="brandError"></p>
        <div class="flex justify-end gap-2">
            <button type="button" @click="newBrandModal = false" class="btn-outline btn-sm">Batal</button>
            <button type="button" @click="createBrand()" :disabled="savingBrand" class="btn-primary btn-sm">
                <span x-show="!savingBrand">Simpan Brand</span>
                <span x-show="savingBrand" x-cloak>Menyimpan…</span>
            </button>
        </div>
    </div>
</div>
</div>

<script>
function productFormBrand(cfg) {
    return {
        specs: cfg.specs,
        brands: cfg.brands,
        catMap: cfg.catMap,
        suggestionsMap: cfg.suggestionsMap,
        categoryId: cfg.categoryId,
        brandId: cfg.brandId,
        open: false,
        search: '',
        newBrandModal: false,
        newBrandName: '',
        savingBrand: false,
        brandError: '',
        get selectedBrand() {
            return this.brands.find(b => b.id === this.brandId) || null;
        },
        get currentCategorySlug() {
            return this.catMap[this.categoryId] || '';
        },
        get suggestedSlugs() {
            return this.suggestionsMap[this.currentCategorySlug] || [];
        },
        get filteredBrands() {
            const q = this.search.trim().toLowerCase();
            return q ? this.brands.filter(b => b.name.toLowerCase().includes(q)) : this.brands;
        },
        get suggestedBrands() {
            return this.filteredBrands.filter(b => this.suggestedSlugs.includes(b.slug));
        },
        get otherBrands() {
            return this.filteredBrands.filter(b => !this.suggestedSlugs.includes(b.slug));
        },
        selectBrand(id) {
            this.brandId = id;
            this.open = false;
            this.search = '';
        },
        async createBrand() {
            this.brandError = '';
            if (!this.newBrandName.trim()) {
                this.brandError = 'Nama brand wajib diisi.';
                return;
            }
            this.savingBrand = true;
            try {
                const fd = new FormData();
                fd.append('name', this.newBrandName.trim());
                fd.append('is_active', '1');
                fd.append('show_in_marquee', '1');
                if (this.$refs.newBrandLogo?.files?.[0]) {
                    fd.append('logo', this.$refs.newBrandLogo.files[0]);
                }
                const res = await fetch('{{ route("admin.brands.store") }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: fd,
                });
                const data = await res.json();
                if (!res.ok) {
                    this.brandError = data.message || 'Gagal menambahkan brand.';
                } else {
                    const nb = { ...data.brand, dark_bg: ['eiger', 'consina'].includes(data.brand.slug) };
                    this.brands.push(nb);
                    this.brandId = nb.id;
                    this.newBrandName = '';
                    if (this.$refs.newBrandLogo) this.$refs.newBrandLogo.value = '';
                    this.newBrandModal = false;
                }
            } catch (e) {
                this.brandError = 'Koneksi gagal. Coba lagi.';
            }
            this.savingBrand = false;
        },
    };
}
</script>
@endsection
