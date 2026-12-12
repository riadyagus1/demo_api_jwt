@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
    <div x-data="dashboardPage()" x-init="init()" class="space-y-5">

        {{-- Welcome banner --}}
        <div class="bg-white rounded-xl border border-slate-200 px-6 py-4 flex items-center justify-between flex-wrap gap-3">
            <div>
                <div class="text-xs text-slate-500 mb-0.5">Selamat datang kembali,</div>
                <h2 class="text-base font-semibold text-slate-800" x-text="$store.auth.user?.name ?? '—'"></h2>
            </div>
            <div x-show="cards.month" class="flex items-center gap-2 text-xs text-slate-500 bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span>Periode:&nbsp;<span class="font-medium text-slate-700" x-text="cards.month"></span></span>
            </div>
        </div>

        {{-- Stat cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <div class="w-9 h-9 rounded-lg bg-slate-100 flex items-center justify-center mb-4">
                    <svg class="w-4.5 h-4.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
                <div class="text-2xl font-semibold text-slate-900 tabular-nums" x-text="loading ? '—' : (cards.total_item_types ?? 0)"></div>
                <div class="text-xs text-slate-500 mt-0.5">Jenis Barang</div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <div class="w-9 h-9 rounded-lg bg-blue-50 flex items-center justify-center mb-4">
                    <svg class="w-4.5 h-4.5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"/>
                    </svg>
                </div>
                <div class="text-2xl font-semibold text-slate-900 tabular-nums" x-text="loading ? '—' : (cards.total_physical_stock ?? 0)"></div>
                <div class="text-xs text-slate-500 mt-0.5">Total Stok Fisik</div>
            </div>

            <div class="bg-white rounded-xl border border-emerald-100 p-5">
                <div class="flex items-start justify-between mb-4">
                    <div class="w-9 h-9 rounded-lg bg-emerald-50 flex items-center justify-center">
                        <svg class="w-4.5 h-4.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m-8-8h16"/>
                        </svg>
                    </div>
                    <span class="text-[10px] font-medium text-emerald-600 bg-emerald-50 border border-emerald-100 px-1.5 py-0.5 rounded-full">Masuk</span>
                </div>
                <div class="text-2xl font-semibold text-emerald-700 tabular-nums" x-text="loading ? '—' : (cards.total_in_this_month ?? 0)"></div>
                <div class="text-xs text-slate-500 mt-0.5">Barang Masuk Bulan Ini</div>
            </div>

            <div class="bg-white rounded-xl border border-orange-100 p-5">
                <div class="flex items-start justify-between mb-4">
                    <div class="w-9 h-9 rounded-lg bg-orange-50 flex items-center justify-center">
                        <svg class="w-4.5 h-4.5 text-orange-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/>
                        </svg>
                    </div>
                    <span class="text-[10px] font-medium text-orange-600 bg-orange-50 border border-orange-100 px-1.5 py-0.5 rounded-full">Keluar</span>
                </div>
                <div class="text-2xl font-semibold text-orange-700 tabular-nums" x-text="loading ? '—' : (cards.total_out_this_month ?? 0)"></div>
                <div class="text-xs text-slate-500 mt-0.5">Barang Keluar Bulan Ini</div>
            </div>
        </div>

        {{-- Pending Approval (Admin only) --}}
        <template x-if="$store.auth.isAdmin">
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-7 h-7 rounded-lg bg-amber-50 flex items-center justify-center">
                            <svg class="w-3.5 h-3.5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-semibold text-slate-800">Antrean Approval</h3>
                            <p class="text-xs text-slate-500">Transaksi menunggu persetujuan</p>
                        </div>
                    </div>
                    <span
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                        :class="(pendingQueue.total || 0) > 0 ? 'bg-amber-50 text-amber-700 ring-1 ring-amber-200' : 'bg-slate-100 text-slate-500'"
                        x-text="(pendingQueue.total || 0) + ' pending'"
                    ></span>
                </div>
                <div class="divide-y divide-slate-100">
                    <template x-if="loading">
                        <div class="px-5 py-6 flex items-center gap-2 text-sm text-slate-400">
                            <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                            Memuat…
                        </div>
                    </template>
                    <template x-if="!loading && (pendingQueue.items || []).length === 0">
                        <div class="px-5 py-8 text-center">
                            <div class="w-10 h-10 rounded-full bg-emerald-50 flex items-center justify-center mx-auto mb-3">
                                <svg class="w-5 h-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </div>
                            <p class="text-sm text-slate-500">Tidak ada antrean approval saat ini.</p>
                        </div>
                    </template>
                    <template x-for="t in (pendingQueue.items || [])" :key="t.id">
                        <div class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50 transition-colors">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium"
                                          :class="t.type === 'in' ? 'bg-emerald-50 text-emerald-700' : 'bg-orange-50 text-orange-700'"
                                          x-text="t.type_label"></span>
                                    <code class="text-xs text-slate-400 font-mono" x-text="t.reference_code"></code>
                                </div>
                                <div class="mt-1 text-sm font-medium text-slate-800 truncate"
                                     x-text="(t.item?.name ?? '—') + ' — ' + t.quantity + ' ' + (t.item?.unit ?? '')"></div>
                                <div class="text-xs text-slate-500"
                                     x-text="'oleh ' + (t.creator?.name ?? '—') + ' · ' + t.transaction_date"></div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <button @click="approve(t)"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium rounded-lg transition-colors cursor-pointer">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    Approve
                                </button>
                                <button @click="openReject(t)"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium rounded-lg transition-colors cursor-pointer">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                    Reject
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>

        {{-- Recent activities --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-slate-100 flex items-center justify-center">
                        <svg class="w-3.5 h-3.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-slate-800">Aktivitas Terbaru</h3>
                        <p class="text-xs text-slate-500">10 transaksi stok terakhir</p>
                    </div>
                </div>
                <a href="/transactions" class="text-xs text-emerald-600 hover:text-emerald-700 font-medium transition-colors">Lihat semua →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50/80">
                        <tr class="text-left text-xs text-slate-500 uppercase tracking-wider">
                            <th class="px-5 py-2.5 font-medium">Ref</th>
                            <th class="px-5 py-2.5 font-medium">Tipe</th>
                            <th class="px-5 py-2.5 font-medium">Barang</th>
                            <th class="px-5 py-2.5 font-medium text-right">Qty</th>
                            <th class="px-5 py-2.5 font-medium">Tanggal</th>
                            <th class="px-5 py-2.5 font-medium hidden md:table-cell">Oleh</th>
                            <th class="px-5 py-2.5 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="loading">
                            <tr><td colspan="7" class="px-5 py-10 text-center text-slate-400 text-sm">Memuat…</td></tr>
                        </template>
                        <template x-if="!loading && activities.length === 0">
                            <tr><td colspan="7" class="px-5 py-10 text-center text-sm text-slate-400">Belum ada aktivitas transaksi.</td></tr>
                        </template>
                        <template x-for="a in activities" :key="a.id">
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="px-5 py-3 font-mono text-xs text-slate-500" x-text="a.reference_code"></td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium"
                                          :class="a.type === 'in' ? 'bg-emerald-50 text-emerald-700' : 'bg-orange-50 text-orange-700'"
                                          x-text="a.type_label"></span>
                                </td>
                                <td class="px-5 py-3 font-medium text-slate-800" x-text="a.item?.name ?? '—'"></td>
                                <td class="px-5 py-3 text-right text-slate-600 tabular-nums text-xs"
                                    x-text="a.quantity + ' ' + (a.item?.unit || '')"></td>
                                <td class="px-5 py-3 text-slate-500 text-xs" x-text="a.transaction_date"></td>
                                <td class="px-5 py-3 text-slate-500 text-xs hidden md:table-cell" x-text="a.creator?.name || '—'"></td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                                          :class="{
                                              'bg-amber-50 text-amber-700': a.status === 'pending',
                                              'bg-emerald-50 text-emerald-700': a.status === 'approved',
                                              'bg-rose-50 text-rose-700': a.status === 'rejected'
                                          }"
                                          x-text="a.status_label"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Modal: Reject --}}
        <div x-show="rejectModal" x-cloak x-transition.opacity
             class="fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4"
             @keydown.escape.window="rejectModal = false">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-md" @click.outside="rejectModal = false">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-semibold text-slate-800">Tolak Transaksi</h3>
                        <p class="text-xs text-slate-500 mt-0.5" x-text="'Ref: ' + (rejectTarget?.reference_code ?? '')"></p>
                    </div>
                    <button @click="rejectModal = false"
                            class="w-7 h-7 flex items-center justify-center rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-600 transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <form @submit.prevent="submitReject" class="px-5 py-4 space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">
                            Alasan Penolakan <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            x-model="rejectReason"
                            rows="3"
                            required
                            minlength="3"
                            maxlength="1000"
                            placeholder="Jelaskan alasan penolakan…"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-rose-500 resize-none"
                        ></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="rejectModal = false"
                                class="px-4 py-2 text-sm text-slate-600 hover:text-slate-900 rounded-lg hover:bg-slate-100 transition-colors cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-4 py-2 text-sm bg-rose-600 hover:bg-rose-700 text-white rounded-lg transition-colors cursor-pointer font-medium">
                            Tolak Transaksi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function dashboardPage() {
            return {
                loading: true,
                cards: {},
                activities: [],
                pendingQueue: { total: 0, items: [] },
                rejectModal: false,
                rejectTarget: null,
                rejectReason: '',
                init() { this.fetch(); },
                async fetch() {
                    this.loading = true;
                    try {
                        const { data } = await window.axios.get('/dashboard/summary');
                        this.cards = data.data.cards || {};
                        this.activities = data.data.recent_activities || [];
                        this.pendingQueue = data.data.pending_queue || { total: 0, items: [] };
                    } finally {
                        this.loading = false;
                    }
                },
                async approve(t) {
                    if (!confirm(`Setujui transaksi ${t.reference_code}?`)) { return; }
                    try {
                        await window.axios.patch(`/transactions/${t.id}/approve`);
                        window.toast('Transaksi berhasil disetujui.', 'success');
                        this.fetch();
                    } catch (e) {
                        window.toast(e.response?.data?.message || 'Gagal approve.', 'error');
                    }
                },
                openReject(t) { this.rejectTarget = t; this.rejectReason = ''; this.rejectModal = true; },
                async submitReject() {
                    try {
                        await window.axios.patch(`/transactions/${this.rejectTarget.id}/reject`, { rejection_reason: this.rejectReason });
                        this.rejectModal = false;
                        window.toast('Transaksi berhasil ditolak.', 'success');
                        this.fetch();
                    } catch (e) {
                        window.toast(e.response?.data?.message || 'Gagal menolak.', 'error');
                    }
                },
            };
        }
    </script>
@endsection
