<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none!important}</style>
</head>
<body class="min-h-screen bg-slate-900 flex items-center justify-center p-4">

    {{-- Decorative blobs --}}
    <div class="absolute inset-0 overflow-hidden pointer-events-none" aria-hidden="true">
        <div class="absolute -top-40 -right-40 w-80 h-80 bg-emerald-500/8 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-40 -left-40 w-80 h-80 bg-blue-500/8 rounded-full blur-3xl"></div>
    </div>

    <div x-data="loginPage()" x-init="init()" class="relative w-full max-w-sm">

        {{-- Card --}}
        <div class="bg-white rounded-2xl shadow-2xl shadow-black/40 overflow-hidden">

            {{-- Header --}}
            <div class="px-8 pt-8 pb-6">
                <div class="flex items-center gap-3 mb-7">
                    <div class="w-10 h-10 rounded-xl bg-emerald-500 flex items-center justify-center shadow-sm">
                        <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </div>
                    <div>
                        <div class="text-base font-semibold text-slate-900">PBL Inventory</div>
                        <div class="text-xs text-slate-500">Sistem Manajemen Stok</div>
                    </div>
                </div>

                <h1 class="text-xl font-semibold text-slate-900">Selamat datang</h1>
                <p class="text-sm text-slate-500 mt-1">Masuk untuk melanjutkan ke dashboard</p>
            </div>

            {{-- Form --}}
            <form @submit.prevent="submit" class="px-8 pb-8 space-y-4">

                <template x-if="generalError">
                    <div class="flex items-start gap-2.5 rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-3 text-sm text-rose-700">
                        <svg class="w-4 h-4 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                        </svg>
                        <span x-text="generalError"></span>
                    </div>
                </template>

                <div class="space-y-1">
                    <label for="email" class="block text-xs font-medium text-slate-700">Alamat Email</label>
                    <input
                        id="email"
                        type="email"
                        autocomplete="email"
                        x-model="form.email"
                        required
                        placeholder="admin@example.com"
                        class="w-full h-10 rounded-lg border border-slate-300 px-3.5 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition disabled:bg-slate-50 disabled:text-slate-400"
                        :disabled="loading"
                    >
                    <template x-if="errors.email">
                        <p class="text-xs text-rose-600" x-text="errors.email[0]"></p>
                    </template>
                </div>

                <div class="space-y-1">
                    <label for="password" class="block text-xs font-medium text-slate-700">Password</label>
                    <div class="relative">
                        <input
                            id="password"
                            :type="showPassword ? 'text' : 'password'"
                            autocomplete="current-password"
                            x-model="form.password"
                            required
                            placeholder="••••••••"
                            class="w-full h-10 rounded-lg border border-slate-300 px-3.5 pr-10 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition disabled:bg-slate-50 disabled:text-slate-400"
                            :disabled="loading"
                        >
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors cursor-pointer"
                            :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                        >
                            <svg x-show="!showPassword" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg x-show="showPassword" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        </button>
                    </div>
                    <template x-if="errors.password">
                        <p class="text-xs text-rose-600" x-text="errors.password[0]"></p>
                    </template>
                </div>

                <button
                    type="submit"
                    :disabled="loading"
                    class="w-full h-10 inline-flex items-center justify-center rounded-lg bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white text-sm font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer shadow-sm"
                >
                    <svg x-show="loading" class="w-4 h-4 mr-2 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                    <span x-text="loading ? 'Memproses…' : 'Masuk'"></span>
                </button>
            </form>
        </div>

        {{-- Demo hint --}}
        <p class="mt-5 text-center text-xs text-slate-500">
            Akun demo:&nbsp;
            <code class="font-mono text-slate-400">admin@inventory.test</code>
            &nbsp;/&nbsp;
            <code class="font-mono text-slate-400">password</code>
        </p>
    </div>

    <script>
        function loginPage() {
            return {
                form: { email: '', password: '' },
                errors: {},
                generalError: '',
                loading: false,
                showPassword: false,
                init() {
                    const raw = sessionStorage.getItem('pbl_inventory_auth');
                    if (raw) {
                        try {
                            if (JSON.parse(raw)?.access_token) {
                                window.location.href = '/dashboard';
                            }
                        } catch (_) {}
                    }
                },
                async submit() {
                    this.errors = {};
                    this.generalError = '';
                    this.loading = true;
                    try {
                        await Alpine.store('auth').login(this.form.email, this.form.password);
                        window.location.href = '/dashboard';
                    } catch (e) {
                        const resp = e.response?.data;
                        if (resp?.errors) {
                            this.errors = resp.errors;
                        }
                        this.generalError = resp?.message || 'Gagal login. Periksa email dan password Anda.';
                    } finally {
                        this.loading = false;
                    }
                },
            };
        }
    </script>
</body>
</html>
