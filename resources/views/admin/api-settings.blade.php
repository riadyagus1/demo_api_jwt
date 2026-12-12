@extends('layouts.app')

@section('title', 'Pengaturan API')
@section('page-title', 'Pengaturan API')

@section('content')
    <div x-data="apiSettingsPage()" x-init="init()" class="space-y-5 max-w-5xl">

        {{-- Page header --}}
        <div>
            <h2 class="text-base font-semibold text-slate-900">Referensi & Pengaturan API</h2>
            <p class="text-sm text-slate-500 mt-0.5">Kelola akses API, generate token autentikasi, dan lihat daftar endpoint yang tersedia.</p>
        </div>

        {{-- Tabs --}}
        <div class="flex gap-1 border-b border-slate-200">
            <template x-for="tab in tabs" :key="tab.id">
                <button
                    @click="activeTab = tab.id"
                    class="px-4 py-2.5 text-sm font-medium -mb-px border-b-2 transition-colors cursor-pointer"
                    :class="activeTab === tab.id
                        ? 'border-emerald-600 text-emerald-700'
                        : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                    x-text="tab.label"
                ></button>
            </template>
        </div>

        {{-- Tab: Overview --}}
        <div x-show="activeTab === 'overview'" x-cloak>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

                {{-- API Info --}}
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100">
                        <h3 class="text-sm font-semibold text-slate-800">Informasi API</h3>
                    </div>
                    <div class="px-5 py-4 space-y-4">
                        <div>
                            <div class="text-xs font-medium text-slate-500 mb-1.5">Base URL</div>
                            <div class="flex items-center gap-2">
                                <code class="flex-1 text-xs bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-800 font-mono break-all"
                                      x-text="baseUrl + '/api/v1'"></code>
                                <button @click="copy(baseUrl + '/api/v1', 'Base URL disalin!')"
                                        class="shrink-0 w-8 h-8 flex items-center justify-center rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-500 hover:text-slate-700 transition-colors cursor-pointer"
                                        title="Salin">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                </button>
                            </div>
                        </div>
                        <div>
                            <div class="text-xs font-medium text-slate-500 mb-1.5">Autentikasi</div>
                            <code class="block text-xs bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-800 font-mono">Authorization: Bearer &lt;jwt_token&gt;</code>
                        </div>
                        <div>
                            <div class="text-xs font-medium text-slate-500 mb-1.5">Content-Type</div>
                            <code class="block text-xs bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-800 font-mono">Content-Type: application/json</code>
                        </div>
                        <div>
                            <div class="text-xs font-medium text-slate-500 mb-1.5">Format Respons</div>
                            <pre class="text-xs bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-800 font-mono overflow-x-auto">{ "success": true, "message": "...", "data": { ... } }</pre>
                        </div>
                    </div>
                </div>

                {{-- Status Codes --}}
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100">
                        <h3 class="text-sm font-semibold text-slate-800">Kode Status HTTP</h3>
                    </div>
                    <div class="divide-y divide-slate-100">
                        <template x-for="s in statusCodes" :key="s.code">
                            <div class="px-5 py-2.5 flex items-start gap-3">
                                <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded font-mono font-medium text-xs"
                                      :class="{
                                          'bg-emerald-50 text-emerald-700': s.code < 300,
                                          'bg-amber-50 text-amber-700': s.code >= 300 && s.code < 400,
                                          'bg-rose-50 text-rose-700': s.code >= 400,
                                      }"
                                      x-text="s.code"></span>
                                <div>
                                    <div class="text-xs font-medium text-slate-700" x-text="s.name"></div>
                                    <div class="text-xs text-slate-500" x-text="s.desc"></div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- JWT Config --}}
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden lg:col-span-2">
                    <div class="px-5 py-4 border-b border-slate-100">
                        <h3 class="text-sm font-semibold text-slate-800">Konfigurasi JWT</h3>
                    </div>
                    <div class="px-5 py-4 grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="bg-slate-50 rounded-lg p-3">
                            <div class="text-[10px] text-slate-500 uppercase tracking-wider mb-1">Algoritma</div>
                            <div class="text-sm font-semibold text-slate-800 font-mono">RS256</div>
                        </div>
                        <div class="bg-slate-50 rounded-lg p-3">
                            <div class="text-[10px] text-slate-500 uppercase tracking-wider mb-1">Token TTL</div>
                            <div class="text-sm font-semibold text-slate-800">60 menit</div>
                        </div>
                        <div class="bg-slate-50 rounded-lg p-3">
                            <div class="text-[10px] text-slate-500 uppercase tracking-wider mb-1">Refresh TTL</div>
                            <div class="text-sm font-semibold text-slate-800">2 minggu</div>
                        </div>
                        <div class="bg-slate-50 rounded-lg p-3">
                            <div class="text-[10px] text-slate-500 uppercase tracking-wider mb-1">Leeway</div>
                            <div class="text-sm font-semibold text-slate-800">0 detik</div>
                        </div>
                    </div>
                    <div class="px-5 pb-5">
                        <div class="flex items-start gap-2 bg-blue-50 border border-blue-100 rounded-lg px-3 py-2.5 text-xs text-blue-700">
                            <svg class="w-3.5 h-3.5 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Token akses berlaku 60 menit. Gunakan endpoint <code class="font-mono">POST /auth/refresh</code> untuk memperbarui token sebelum kadaluarsa.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tab: Token Generator --}}
        <div x-show="activeTab === 'token'" x-cloak>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

                {{-- Form --}}
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100">
                        <h3 class="text-sm font-semibold text-slate-800">Generate Token JWT</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Masukkan kredensial untuk mendapatkan token akses API.</p>
                    </div>
                    <form @submit.prevent="generateToken" class="px-5 py-4 space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Email</label>
                            <input
                                type="email"
                                x-model="tokenForm.email"
                                required
                                autocomplete="email"
                                placeholder="admin@example.com"
                                class="w-full h-10 rounded-lg border border-slate-300 px-3.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Password</label>
                            <div class="relative">
                                <input
                                    :type="showTokenPassword ? 'text' : 'password'"
                                    x-model="tokenForm.password"
                                    required
                                    placeholder="••••••••"
                                    class="w-full h-10 rounded-lg border border-slate-300 px-3.5 pr-10 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition"
                                >
                                <button type="button" @click="showTokenPassword = !showTokenPassword"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors cursor-pointer">
                                    <svg x-show="!showTokenPassword" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <svg x-show="showTokenPassword" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                </button>
                            </div>
                        </div>

                        <template x-if="tokenError">
                            <div class="flex items-start gap-2 rounded-lg bg-rose-50 border border-rose-200 px-3 py-2.5 text-xs text-rose-700">
                                <svg class="w-3.5 h-3.5 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01"/></svg>
                                <span x-text="tokenError"></span>
                            </div>
                        </template>

                        <button
                            type="submit"
                            :disabled="tokenLoading"
                            class="w-full h-10 inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                        >
                            <svg x-show="tokenLoading" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                            <svg x-show="!tokenLoading" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                            <span x-text="tokenLoading ? 'Memproses…' : 'Generate Token'"></span>
                        </button>

                        <div class="flex items-start gap-2 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2.5 text-xs text-amber-700">
                            <svg class="w-3.5 h-3.5 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                            <span>Token yang di-generate di sini berbeda dari sesi login Anda saat ini. Gunakan untuk keperluan integrasi atau testing API saja.</span>
                        </div>
                    </form>
                </div>

                {{-- Token result --}}
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-800">Hasil Token</h3>
                            <p class="text-xs text-slate-500 mt-0.5" x-show="tokenResult">
                                Kadaluarsa: <span class="font-medium text-slate-700" x-text="tokenExpiry"></span>
                            </p>
                        </div>
                        <button x-show="tokenResult" @click="clearToken()"
                                class="text-xs text-slate-500 hover:text-slate-700 transition-colors cursor-pointer hover:underline">
                            Hapus
                        </button>
                    </div>
                    <div class="px-5 py-5">
                        <template x-if="!tokenResult">
                            <div class="flex flex-col items-center justify-center py-8 text-center">
                                <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center mb-3">
                                    <svg class="w-6 h-6 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                                    </svg>
                                </div>
                                <p class="text-sm text-slate-500">Token akan muncul di sini setelah login berhasil.</p>
                            </div>
                        </template>
                        <template x-if="tokenResult">
                            <div class="space-y-4">
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-xs font-medium text-slate-600">Access Token</span>
                                        <button @click="copy(tokenResult.access_token, 'Token disalin!')"
                                                class="inline-flex items-center gap-1 text-xs text-emerald-600 hover:text-emerald-700 transition-colors cursor-pointer font-medium">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                            Salin token
                                        </button>
                                    </div>
                                    <div class="bg-slate-900 rounded-lg px-3 py-3 max-h-32 overflow-y-auto">
                                        <code class="text-xs text-emerald-400 font-mono break-all" x-text="tokenResult.access_token"></code>
                                    </div>
                                </div>

                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-xs font-medium text-slate-600">Contoh cURL</span>
                                        <button @click="copy(curlExample, 'Contoh cURL disalin!')"
                                                class="inline-flex items-center gap-1 text-xs text-emerald-600 hover:text-emerald-700 transition-colors cursor-pointer font-medium">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                            Salin
                                        </button>
                                    </div>
                                    <div class="bg-slate-900 rounded-lg px-3 py-3 overflow-x-auto">
                                        <code class="text-xs text-blue-300 font-mono whitespace-pre" x-text="curlExample"></code>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tab: Endpoints --}}
        <div x-show="activeTab === 'endpoints'" x-cloak>
            <div class="space-y-5">
                <template x-for="group in endpointGroups" :key="group.title">
                    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center gap-3">
                            <div class="w-6 h-6 rounded-md flex items-center justify-center shrink-0"
                                 :class="group.bgColor">
                                <span x-html="group.icon" :class="group.color"></span>
                            </div>
                            <div>
                                <h3 class="text-sm font-semibold text-slate-800" x-text="group.title"></h3>
                                <p class="text-xs text-slate-500" x-text="group.desc"></p>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full">
                                <thead class="bg-slate-50/80">
                                    <tr class="text-left text-[10px] text-slate-500 uppercase tracking-wider">
                                        <th class="px-5 py-2.5 font-medium w-20">Method</th>
                                        <th class="px-5 py-2.5 font-medium">Endpoint</th>
                                        <th class="px-5 py-2.5 font-medium hidden sm:table-cell w-24">Auth</th>
                                        <th class="px-5 py-2.5 font-medium hidden md:table-cell w-24">Role</th>
                                        <th class="px-5 py-2.5 font-medium">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="ep in group.endpoints" :key="ep.method + ep.path">
                                        <tr class="hover:bg-slate-50/60 transition-colors">
                                            <td class="px-5 py-3">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded font-mono font-semibold text-[10px]"
                                                      :class="{
                                                          'bg-emerald-50 text-emerald-700': ep.method === 'GET',
                                                          'bg-blue-50 text-blue-700': ep.method === 'POST',
                                                          'bg-amber-50 text-amber-700': ep.method === 'PUT' || ep.method === 'PATCH',
                                                          'bg-rose-50 text-rose-700': ep.method === 'DELETE',
                                                      }"
                                                      x-text="ep.method"></span>
                                            </td>
                                            <td class="px-5 py-3">
                                                <code class="text-xs text-slate-700 font-mono" x-text="ep.path"></code>
                                            </td>
                                            <td class="px-5 py-3 hidden sm:table-cell">
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-medium"
                                                      :class="ep.auth ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-500'">
                                                    <svg x-show="ep.auth" class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                                    <span x-text="ep.auth ? 'JWT' : 'Public'"></span>
                                                </span>
                                            </td>
                                            <td class="px-5 py-3 hidden md:table-cell">
                                                <span x-show="ep.role" class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-rose-50 text-rose-700" x-text="ep.role"></span>
                                                <span x-show="!ep.role" class="text-slate-400 text-xs">—</span>
                                            </td>
                                            <td class="px-5 py-3 text-xs text-slate-600" x-text="ep.desc"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>
            </div>
        </div>

    </div>

    <script>
        function apiSettingsPage() {
            return {
                activeTab: 'overview',
                tabs: [
                    { id: 'overview', label: 'Overview' },
                    { id: 'token', label: 'Token Generator' },
                    { id: 'endpoints', label: 'Daftar Endpoint' },
                ],
                baseUrl: window.location.origin,
                tokenForm: { email: '', password: '' },
                tokenLoading: false,
                tokenError: '',
                showTokenPassword: false,
                tokenResult: null,
                tokenExpiry: '',

                get curlExample() {
                    if (!this.tokenResult) { return ''; }
                    const short = this.tokenResult.access_token.substring(0, 40);
                    return `curl -H "Authorization: Bearer ${short}..." \\\n     ${this.baseUrl}/api/v1/items`;
                },

                statusCodes: [
                    { code: 200, name: 'OK', desc: 'Permintaan berhasil diproses' },
                    { code: 201, name: 'Created', desc: 'Resource berhasil dibuat' },
                    { code: 204, name: 'No Content', desc: 'Berhasil, tanpa respons body' },
                    { code: 400, name: 'Bad Request', desc: 'Validasi input gagal' },
                    { code: 401, name: 'Unauthorized', desc: 'Token tidak valid atau tidak ada' },
                    { code: 403, name: 'Forbidden', desc: 'Tidak punya izin (bukan admin)' },
                    { code: 404, name: 'Not Found', desc: 'Resource tidak ditemukan' },
                    { code: 422, name: 'Unprocessable Entity', desc: 'Error validasi dengan detail field' },
                    { code: 429, name: 'Too Many Requests', desc: 'Rate limit terlampaui' },
                    { code: 500, name: 'Server Error', desc: 'Kesalahan internal server' },
                ],

                endpointGroups: [
                    {
                        title: 'Autentikasi',
                        desc: 'Login, logout, refresh token, dan profil',
                        color: 'text-indigo-600',
                        bgColor: 'bg-indigo-50',
                        icon: '<svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>',
                        endpoints: [
                            { method: 'POST', path: '/auth/login', auth: false, role: '', desc: 'Login dan dapatkan token JWT (throttle: 5/menit)' },
                            { method: 'GET', path: '/auth/me', auth: true, role: '', desc: 'Profil pengguna yang sedang login' },
                            { method: 'POST', path: '/auth/refresh', auth: true, role: '', desc: 'Perbarui access token sebelum kadaluarsa' },
                            { method: 'POST', path: '/auth/logout', auth: true, role: '', desc: 'Invalidasi token dan logout' },
                        ],
                    },
                    {
                        title: 'Dashboard',
                        desc: 'Ringkasan statistik dan aktivitas stok',
                        color: 'text-emerald-600',
                        bgColor: 'bg-emerald-50',
                        icon: '<svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>',
                        endpoints: [
                            { method: 'GET', path: '/dashboard/summary', auth: true, role: '', desc: 'Statistik stok, aktivitas terbaru, dan antrean approval' },
                        ],
                    },
                    {
                        title: 'Kategori',
                        desc: 'Master data kategori barang',
                        color: 'text-amber-600',
                        bgColor: 'bg-amber-50',
                        icon: '<svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"/></svg>',
                        endpoints: [
                            { method: 'GET', path: '/categories', auth: true, role: '', desc: 'Daftar kategori (paginasi, search)' },
                            { method: 'GET', path: '/categories/{id}', auth: true, role: '', desc: 'Detail satu kategori' },
                            { method: 'POST', path: '/categories', auth: true, role: 'admin', desc: 'Tambah kategori baru' },
                            { method: 'PUT', path: '/categories/{id}', auth: true, role: 'admin', desc: 'Perbarui kategori' },
                            { method: 'DELETE', path: '/categories/{id}', auth: true, role: 'admin', desc: 'Hapus kategori' },
                        ],
                    },
                    {
                        title: 'Supplier',
                        desc: 'Master data supplier/pemasok',
                        color: 'text-fuchsia-600',
                        bgColor: 'bg-fuchsia-50',
                        icon: '<svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>',
                        endpoints: [
                            { method: 'GET', path: '/suppliers', auth: true, role: '', desc: 'Daftar supplier (paginasi, search)' },
                            { method: 'GET', path: '/suppliers/{id}', auth: true, role: '', desc: 'Detail satu supplier' },
                            { method: 'POST', path: '/suppliers', auth: true, role: 'admin', desc: 'Tambah supplier baru' },
                            { method: 'PUT', path: '/suppliers/{id}', auth: true, role: 'admin', desc: 'Perbarui supplier' },
                            { method: 'DELETE', path: '/suppliers/{id}', auth: true, role: 'admin', desc: 'Hapus supplier' },
                        ],
                    },
                    {
                        title: 'Barang (Items)',
                        desc: 'Master data barang dan stok',
                        color: 'text-sky-600',
                        bgColor: 'bg-sky-50',
                        icon: '<svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>',
                        endpoints: [
                            { method: 'GET', path: '/items', auth: true, role: '', desc: 'Daftar barang (paginasi, search, filter kategori)' },
                            { method: 'GET', path: '/items/{id}', auth: true, role: '', desc: 'Detail satu barang' },
                            { method: 'POST', path: '/items', auth: true, role: 'admin', desc: 'Tambah barang baru' },
                            { method: 'PUT', path: '/items/{id}', auth: true, role: 'admin', desc: 'Perbarui data barang' },
                            { method: 'DELETE', path: '/items/{id}', auth: true, role: 'admin', desc: 'Hapus barang (soft-delete)' },
                        ],
                    },
                    {
                        title: 'Transaksi Stok',
                        desc: 'Barang masuk, keluar, dan approval',
                        color: 'text-orange-600',
                        bgColor: 'bg-orange-50',
                        icon: '<svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/></svg>',
                        endpoints: [
                            { method: 'GET', path: '/transactions', auth: true, role: '', desc: 'Daftar transaksi (filter tipe, status, tanggal)' },
                            { method: 'GET', path: '/transactions/{id}', auth: true, role: '', desc: 'Detail satu transaksi' },
                            { method: 'POST', path: '/transactions/in', auth: true, role: '', desc: 'Catat barang masuk (pending approval)' },
                            { method: 'POST', path: '/transactions/out', auth: true, role: '', desc: 'Catat barang keluar (pending approval)' },
                            { method: 'PATCH', path: '/transactions/{id}/approve', auth: true, role: 'admin', desc: 'Setujui transaksi dan ubah stok' },
                            { method: 'PATCH', path: '/transactions/{id}/reject', auth: true, role: 'admin', desc: 'Tolak transaksi dengan alasan penolakan' },
                            { method: 'DELETE', path: '/transactions/{id}', auth: true, role: 'admin', desc: 'Hapus transaksi yang masih pending' },
                        ],
                    },
                    {
                        title: 'Manajemen User',
                        desc: 'CRUD pengguna — hanya untuk admin',
                        color: 'text-rose-600',
                        bgColor: 'bg-rose-50',
                        icon: '<svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>',
                        endpoints: [
                            { method: 'GET', path: '/users', auth: true, role: 'admin', desc: 'Daftar pengguna (search, filter role, status)' },
                            { method: 'GET', path: '/users/{id}', auth: true, role: 'admin', desc: 'Detail satu pengguna' },
                            { method: 'POST', path: '/users', auth: true, role: 'admin', desc: 'Buat akun pengguna baru' },
                            { method: 'PUT', path: '/users/{id}', auth: true, role: 'admin', desc: 'Perbarui data pengguna' },
                            { method: 'DELETE', path: '/users/{id}', auth: true, role: 'admin', desc: 'Hapus pengguna (soft-delete)' },
                            { method: 'PATCH', path: '/users/{id}/toggle-active', auth: true, role: 'admin', desc: 'Aktifkan atau nonaktifkan akun pengguna' },
                            { method: 'PATCH', path: '/users/{id}/reset-password', auth: true, role: 'admin', desc: 'Reset password pengguna' },
                        ],
                    },
                ],

                init() {
                    this.tokenForm.email = this.$store.auth.user?.email || '';
                },

                async generateToken() {
                    this.tokenLoading = true;
                    this.tokenError = '';
                    this.tokenResult = null;
                    try {
                        const { data } = await window.axios.post('/auth/login', this.tokenForm);
                        this.tokenResult = data?.data;
                        const expiry = new Date(Date.now() + 60 * 60 * 1000);
                        this.tokenExpiry = expiry.toLocaleString('id-ID');
                        window.toast('Token berhasil di-generate!', 'success');
                    } catch (e) {
                        this.tokenError = e.response?.data?.message || 'Gagal generate token. Periksa kredensial Anda.';
                    } finally {
                        this.tokenLoading = false;
                    }
                },

                clearToken() {
                    this.tokenResult = null;
                    this.tokenError = '';
                },

                async copy(text, successMsg) {
                    try {
                        await navigator.clipboard.writeText(text);
                        window.toast(successMsg || 'Disalin!', 'success');
                    } catch (e) {
                        window.toast('Gagal menyalin. Coba secara manual.', 'error');
                    }
                },
            };
        }
    </script>
@endsection
