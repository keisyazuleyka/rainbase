@if (session('success') || session('error') || $errors->has('general'))
    <div class="container-page mt-4" x-data="{ show: true }" x-show="show" x-transition>
        @if (session('success'))
            <div class="flex items-start justify-between gap-3 rounded-md border border-forest/20 bg-mist px-4 py-3 text-sm text-forest" role="status">
                <span class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4" />{{ session('success') }}</span>
                <button @click="show = false" aria-label="Tutup"><x-icon name="x" class="size-4" /></button>
            </div>
        @endif
        @if (session('error') || $errors->has('general'))
            <div class="flex items-start justify-between gap-3 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <span class="flex gap-2"><x-icon name="alert" class="mt-0.5 size-4" />{{ session('error') ?? $errors->first('general') }}</span>
                <button @click="show = false" aria-label="Tutup"><x-icon name="x" class="size-4" /></button>
            </div>
        @endif
    </div>
@endif
