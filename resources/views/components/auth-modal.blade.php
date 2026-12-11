<div x-data="authModal()"
    @open-auth.window="open($event.detail || {})"
    @keydown.escape.window="show = false"
    x-show="show" x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Masuk atau Daftar">

    <div class="fixed inset-0 bg-ink/55 backdrop-blur-[2px]" @click="show = false"
        x-show="show" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>

    <div x-show="show"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95 translate-y-2" x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
        class="relative z-10 w-full max-w-md overflow-hidden rounded-xl border border-black/10 bg-white shadow-2xl">

        <div class="flex items-center justify-between border-b border-black/8 px-6 py-4">
            <x-logo :light="false" size="h-7" />
            <button type="button" @click="show = false" class="rounded-md p-1.5 text-ink/50 hover:bg-mist hover:text-ink" aria-label="Tutup">
                <x-icon name="x" class="size-5" />
            </button>
        </div>

        <div class="grid grid-cols-2 border-b border-black/8 bg-mist-50 p-1">
            <button type="button" @click="tab = 'login'; errors = {}" class="rounded-md py-2 text-sm font-semibold transition" :class="tab === 'login' ? 'bg-white text-forest shadow-xs' : 'text-ink/60 hover:text-ink'">Masuk</button>
            <button type="button" @click="tab = 'register'; errors = {}" class="rounded-md py-2 text-sm font-semibold transition" :class="tab === 'register' ? 'bg-white text-forest shadow-xs' : 'text-ink/60 hover:text-ink'">Daftar</button>
        </div>

        <div class="p-6">
            <div x-show="successMsg" x-cloak class="mb-4 rounded-md border border-forest/20 bg-mist px-3.5 py-2.5 text-sm text-forest" x-text="successMsg"></div>
            <div x-show="oauthMsg" x-cloak class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900" x-text="oauthMsg"></div>

            @php($googleReady = !empty(config('services.google.client_id')) && !empty(config('services.google.client_secret')))
            <div class="mb-4">
                <button type="button" @click="googleLogin({{ $googleReady ? 'true' : 'false' }})"
                    class="btn-outline btn-block border-black/15 bg-white text-ink hover:bg-mist-50">
                    <svg class="size-4" viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/><path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/><path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/><path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/></svg>
                    <span>Masuk dengan Google</span>
                </button>
                <div class="my-4 flex items-center gap-3 text-[11px] uppercase tracking-wider text-ink/40">
                    <span class="h-px flex-1 bg-black/10"></span><span>atau email</span><span class="h-px flex-1 bg-black/10"></span>
                </div>
            </div>

            {{-- Login Form --}}
            <form x-show="tab === 'login'" @submit.prevent="submit('{{ route('login') }}', loginData)" class="space-y-4">
                <div>
                    <label class="label">Email</label>
                    <input type="email" x-model="loginData.email" class="input" required autocomplete="email" placeholder="nama@email.com">
                    <p x-show="errors.email" class="field-error" x-text="errors.email?.[0]"></p>
                </div>
                <div x-data="{ showPw: false }">
                    <label class="label">Kata sandi</label>
                    <div class="relative">
                        <input :type="showPw ? 'text' : 'password'" x-model="loginData.password" class="input pr-10" required autocomplete="current-password">
                        <button type="button" @click="showPw = !showPw" class="absolute inset-y-0 right-0 grid w-10 place-items-center text-ink/50 hover:text-forest" :aria-label="showPw ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'">
                            <x-icon name="eye" x-show="!showPw" class="size-4" />
                            <x-icon name="eye-off" x-show="showPw" x-cloak class="size-4" />
                        </button>
                    </div>
                    <p x-show="errors.password" class="field-error" x-text="errors.password?.[0]"></p>
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="loginData.remember" class="rounded border-black/30 text-forest focus:ring-forest"> Ingat saya</label>
                <button class="btn-primary btn-block" :disabled="loading">
                    <span x-show="!loading">Masuk</span>
                    <span x-show="loading" x-cloak>Memproses…</span>
                </button>
            </form>

            {{-- Register Form --}}
            <form x-show="tab === 'register'" x-cloak @submit.prevent="submit('{{ route('register') }}', regData)" class="space-y-3.5">
                <div>
                    <label class="label">Nama lengkap</label>
                    <input x-model="regData.name" class="input" required autocomplete="name">
                    <p x-show="errors.name" class="field-error" x-text="errors.name?.[0]"></p>
                </div>
                <div>
                    <label class="label">Email</label>
                    <input type="email" x-model="regData.email" class="input" required autocomplete="email">
                    <p x-show="errors.email" class="field-error" x-text="errors.email?.[0]"></p>
                </div>
                <div>
                    <label class="label">Nomor WhatsApp</label>
                    <input x-model="regData.phone" class="input" placeholder="081234567890" inputmode="tel" required>
                    <p class="mt-1 text-[11px] text-ink/55">Digunakan untuk pengingat jadwal &amp; keterlambatan pengembalian.</p>
                    <p x-show="errors.phone" class="field-error" x-text="errors.phone?.[0]"></p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div x-data="{ showPw: false }">
                        <label class="label">Kata sandi</label>
                        <div class="relative">
                            <input :type="showPw ? 'text' : 'password'" x-model="regData.password" class="input pr-10" required autocomplete="new-password">
                            <button type="button" @click="showPw = !showPw" class="absolute inset-y-0 right-0 grid w-10 place-items-center text-ink/50 hover:text-forest" :aria-label="showPw ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'">
                                <x-icon name="eye" x-show="!showPw" class="size-4" />
                                <x-icon name="eye-off" x-show="showPw" x-cloak class="size-4" />
                            </button>
                        </div>
                        <p x-show="errors.password" class="field-error" x-text="errors.password?.[0]"></p>
                    </div>
                    <div x-data="{ showPw2: false }">
                        <label class="label">Ulangi sandi</label>
                        <div class="relative">
                            <input :type="showPw2 ? 'text' : 'password'" x-model="regData.password_confirmation" class="input pr-10" required autocomplete="new-password">
                            <button type="button" @click="showPw2 = !showPw2" class="absolute inset-y-0 right-0 grid w-10 place-items-center text-ink/50 hover:text-forest" :aria-label="showPw2 ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'">
                                <x-icon name="eye" x-show="!showPw2" class="size-4" />
                                <x-icon name="eye-off" x-show="showPw2" x-cloak class="size-4" />
                            </button>
                        </div>
                    </div>
                </div>
                <button class="btn-primary btn-block" :disabled="loading">
                    <span x-show="!loading">Buat Akun</span>
                    <span x-show="loading" x-cloak>Memproses…</span>
                </button>
            </form>
        </div>
    </div>
</div>

@once
@push('scripts')
<script>
function authModal() {
    return {
        show: false, tab: 'login', redirect: '', loading: false, errors: {}, successMsg: '', oauthMsg: '',
        loginData: { email: '', password: '', remember: false },
        regData: { name: '', email: '', phone: '', password: '', password_confirmation: '' },
        open(detail) {
            this.tab = detail.tab || 'login';
            this.redirect = detail.redirect || '';
            this.errors = {};
            this.successMsg = '';
            this.oauthMsg = '';
            this.show = true;
        },
        googleLogin(ready) {
            if (!ready) {
                this.oauthMsg = 'Login dengan Google belum dikonfigurasi pada environment saat ini. Silakan masuk atau daftar menggunakan email.';
                return;
            }
            const url = new URL('{{ route('auth.social', 'google') }}', window.location.origin);
            if (this.redirect) url.searchParams.set('redirect', this.redirect);
            window.location.href = url.toString();
        },
        async submit(url, payload) {
            this.loading = true; this.errors = {}; this.successMsg = '';
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ ...payload, redirect: this.redirect }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.errors = data.errors || { email: [data.message || 'Terjadi kesalahan.'] };
                } else {
                    this.successMsg = data.message || 'Berhasil!';
                    setTimeout(() => { window.location.href = data.redirect || window.location.href; }, 250);
                }
            } catch (e) {
                this.errors = { email: ['Koneksi gagal. Silakan coba lagi.'] };
            }
            this.loading = false;
        },
    };
}
</script>
@endpush
@endonce
