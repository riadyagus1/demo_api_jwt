<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') — {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none!important}</style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">

    {{-- Toast system --}}
    <div
        x-data="{
            toasts: [],
            add(message, type) {
                const id = Date.now() + Math.random();
                this.toasts.push({ id, message, type, visible: true });
                setTimeout(() => this.dismiss(id), 4500);
            },
            dismiss(id) {
                const t = this.toasts.find(t => t.id === id);
                if (t) t.visible = false;
                setTimeout(() => { this.toasts = this.toasts.filter(t => t.id !== id); }, 300);
            }
        }"
        x-init="
            window.toast = (msg, type = 'info') => add(msg, type);
            window.alert = (msg) => add(String(msg), 'info');
        "
        @app-toast.window="add($event.detail.message, $event.detail.type)"
        class="fixed top-4 right-4 z-[9999] flex flex-col gap-2 w-80 pointer-events-none"
        aria-live="polite"
    >
        <template x-for="t in toasts" :key="t.id">
            <div
                x-show="t.visible"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                class="pointer-events-auto flex items-start gap-3 rounded-xl px-4 py-3 shadow-lg text-sm border"
                :class="{
                    'bg-emerald-50 border-emerald-200 text-emerald-800': t.type === 'success',
                    'bg-rose-50 border-rose-200 text-rose-800': t.type === 'error',
                    'bg-amber-50 border-amber-200 text-amber-800': t.type === 'warning',
                    'bg-blue-50 border-blue-200 text-blue-800': t.type === 'info',
                    'bg-white border-slate-200 text-slate-700': t.type !== 'success' && t.type !== 'error' && t.type !== 'warning' && t.type !== 'info',
                }"
            >
                <svg x-show="t.type === 'success'" class="w-4 h-4 mt-0.5 shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <svg x-show="t.type === 'error'" class="w-4 h-4 mt-0.5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                <svg x-show="t.type === 'warning'" class="w-4 h-4 mt-0.5 shrink-0 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                <svg x-show="t.type === 'info' || (t.type !== 'success' && t.type !== 'error' && t.type !== 'warning')" class="w-4 h-4 mt-0.5 shrink-0 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span x-text="t.message" class="flex-1 leading-relaxed"></span>
                <button @click="dismiss(t.id)" class="shrink-0 opacity-50 hover:opacity-100 cursor-pointer transition-opacity">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </template>
    </div>

    {{-- App shell --}}
    <div
        x-data="{
            sidebarOpen: false,
            loading: true,
            isActive(path) {
                const p = window.location.pathname;
                if (path === '/dashboard') return p === '/' || p === '/dashboard';
                if (path === '/admin') return p.startsWith('/admin');
                return p === path || p.startsWith(path + '/');
            },
            initials(name) {
                return (name || '?').split(' ').slice(0, 2).map(w => (w[0] || '')).join('').toUpperCase() || '?';
            }
        }"
        x-init="
            $nextTick(async () => {
                if ($store.auth.isAuthenticated) {
                    try { await $store.auth.refreshProfile(); } catch (_) {}
                }
                loading = false;
            });
            $watch('$store.auth.isAuthenticated', (v) => { if (!v) window.location.href = '/login'; });
        "
        class="min-h-screen flex"
    >
        {{-- ===== Sidebar ===== --}}
        <aside
            class="fixed inset-y-0 left-0 w-64 bg-slate-900 flex flex-col transform transition-transform duration-200 z-40 lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        >
            {{-- Logo --}}
            <div class="h-14 flex items-center px-5 border-b border-slate-700/50 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-emerald-500 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </div>
                    <div class="leading-tight">
                        <div class="text-sm font-semibold text-white">PBL Inventory</div>
                        <div class="text-[10px] text-slate-500 tracking-wide">Manajemen Stok</div>
                    </div>
                </div>
            </div>

            {{-- Navigation --}}
            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-0.5">
                <p class="px-3 mb-2 text-[10px] font-semibold uppercase tracking-widest text-slate-500">Menu</p>

                <a href="/dashboard"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors"
                   :class="isActive('/dashboard') ? 'bg-emerald-500/15 text-emerald-300' : 'text-slate-400 hover:bg-slate-800 hover:text-slate-100'">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    <span>Dashboard</span>
                </a>

                <a href="/items"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors"
                   :class="isActive('/items') ? 'bg-emerald-500/15 text-emerald-300' : 'text-slate-400 hover:bg-slate-800 hover:text-slate-100'">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                    <span>Barang</span>
                </a>

                <a href="/categories"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors"
                   :class="isActive('/categories') ? 'bg-emerald-500/15 text-emerald-300' : 'text-slate-400 hover:bg-slate-800 hover:text-slate-100'">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"/>
                    </svg>
                    <span>Kategori</span>
                </a>

                <a href="/suppliers"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors"
                   :class="isActive('/suppliers') ? 'bg-emerald-500/15 text-emerald-300' : 'text-slate-400 hover:bg-slate-800 hover:text-slate-100'">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span>Supplier</span>
                </a>

                <a href="/transactions"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors"
                   :class="isActive('/transactions') ? 'bg-emerald-500/15 text-emerald-300' : 'text-slate-400 hover:bg-slate-800 hover:text-slate-100'">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/>
                    </svg>
                    <span>Transaksi</span>
                </a>

                <template x-if="$store.auth.isAdmin">
                    <div class="pt-3 space-y-0.5">
                        <p class="px-3 mb-2 text-[10px] font-semibold uppercase tracking-widest text-slate-500">Admin</p>
                        <a href="/users"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors"
                           :class="isActive('/users') ? 'bg-emerald-500/15 text-emerald-300' : 'text-slate-400 hover:bg-slate-800 hover:text-slate-100'">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            <span>Manajemen User</span>
                        </a>
                        <a href="/admin/api-settings"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors"
                           :class="isActive('/admin') ? 'bg-emerald-500/15 text-emerald-300' : 'text-slate-400 hover:bg-slate-800 hover:text-slate-100'">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/>
                            </svg>
                            <span>Pengaturan API</span>
                        </a>
                    </div>
                </template>
            </nav>

            {{-- User profile --}}
            <div class="shrink-0 p-3 border-t border-slate-700/50">
                <template x-if="$store.auth.user">
                    <div class="flex items-center gap-3 px-2 py-1.5 rounded-lg">
                        <div class="w-7 h-7 rounded-full bg-slate-700 flex items-center justify-center text-[10px] font-semibold text-slate-200 shrink-0 ring-1 ring-slate-600"
                             x-text="initials($store.auth.user.name)"></div>
                        <div class="flex-1 min-w-0">
                            <div class="text-xs font-medium text-slate-200 truncate" x-text="$store.auth.user.name"></div>
                            <div class="text-[10px] text-slate-500 truncate" x-text="$store.auth.user.email"></div>
                        </div>
                        <button
                            @click="$store.auth.logout()"
                            title="Logout"
                            class="shrink-0 w-7 h-7 flex items-center justify-center rounded-md text-slate-500 hover:text-slate-200 hover:bg-slate-700 transition-colors cursor-pointer"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                        </button>
                    </div>
                </template>
            </div>
        </aside>

        {{-- Mobile overlay --}}
        <div
            x-show="sidebarOpen"
            x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 bg-slate-900/50 z-30 lg:hidden"
        ></div>

        {{-- Main area --}}
        <div class="flex-1 flex flex-col lg:pl-64 min-w-0">

            {{-- Topbar --}}
            <header class="sticky top-0 z-20 h-14 bg-white/90 backdrop-blur border-b border-slate-200 flex items-center justify-between px-4 lg:px-6">
                <div class="flex items-center gap-3">
                    <button
                        @click="sidebarOpen = !sidebarOpen"
                        class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-lg hover:bg-slate-100 transition-colors cursor-pointer"
                        aria-label="Buka menu"
                    >
                        <svg class="w-5 h-5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <h1 class="text-sm font-semibold text-slate-700">@yield('page-title', 'Dashboard')</h1>
                </div>

                <div class="flex items-center gap-2 text-sm">
                    <template x-if="$store.auth.user">
                        <div class="flex items-center gap-2">
                            <span class="hidden sm:block text-slate-500 text-xs">
                                Halo,&nbsp;<span class="font-medium text-slate-700" x-text="$store.auth.user.name"></span>
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100"
                                  x-text="$store.auth.user.role_label || $store.auth.user.role"></span>
                        </div>
                    </template>
                </div>
            </header>

            {{-- Page content --}}
            <main class="flex-1 p-4 lg:p-6">
                <template x-if="loading">
                    <div class="space-y-5">
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                            <template x-for="i in [1,2,3,4]">
                                <div class="h-24 bg-white rounded-xl border border-slate-100 animate-pulse"></div>
                            </template>
                        </div>
                        <div class="h-72 bg-white rounded-xl border border-slate-100 animate-pulse"></div>
                    </div>
                </template>
                <div x-show="!loading" x-cloak>
                    @yield('content')
                </div>
            </main>
        </div>
    </div>
</body>
</html>
