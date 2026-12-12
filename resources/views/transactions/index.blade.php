@extends('layouts.app')

@section('title', 'Transaksi Stok')
@section('page-title', 'Transaksi Stok')

@section('content')
    <div x-data="transactionsPage()" x-init="init()" class="space-y-4">

        {{-- Tab status --}}
        <div class="flex items-center gap-1 border-b border-slate-200">
            <template x-for="t in tabs" :key="t.value">
                <button
                    @click="setStatus(t.value)"
                    class="px-4 py-2 text-sm -mb-px border-b-2 transition"
                    :class="statusFilter === t.value ? 'border-slate-900 text-slate-900 font-medium' : 'border-transparent text-slate-500 hover:text-slate-800'"
                    x-text="t.label"
                ></button>
            </template>
        </div>

        {{-- Toolbar filter + action --}}
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-2 flex-wrap">
                <select x-model="typeFilter" @change="fetch()" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua Tipe</option>
                    <option value="in">Barang Masuk</option>
                    <option value="out">Barang Keluar</option>
                </select>
                <input type="date" x-model="startDate" @change="fetch()" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                <span class="text-slate-400 text-xs">s/d</span>
                <input type="date" x-model="endDate" @change="fetch()" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="flex items-center gap-2">
                <button @click="openStockIn()" class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm px-4 py-2 rounded-md">+ Catat Barang Masuk</button>
                <button @click="openStockOut()" class="inline-flex items-center gap-2 bg-orange-600 hover:bg-orange-700 text-white text-sm px-4 py-2 rounded-md">+ Catat Barang Keluar</button>
            </div>
        </div>

        {{-- Tabel --}}
        <div class="bg-white rounded-lg border border-slate-200 overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-xs tracking-wider">
                        <tr>
                            <th class="px-4 py-3 text-left">Referensi</th>
                            <th class="px-4 py-3 text-left">Tipe</th>
                            <th class="px-4 py-3 text-left">Barang</th>
                            <th class="px-4 py-3 text-right">Qty</th>
                            <th class="px-4 py-3 text-left">Tanggal</th>
                            <th class="px-4 py-3 text-left">Dibuat Oleh</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="loading"><tr><td colspan="8" class="px-4 py-6 text-center text-slate-400">Memuat…</td></tr></template>
                        <template x-if="!loading && rows.length === 0"><tr><td colspan="8" class="px-4 py-6 text-center text-slate-400">Belum ada transaksi.</td></tr></template>
                        <template x-for="t in rows" :key="t.id">
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-mono text-xs text-slate-700" x-text="t.reference_code"></td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium"
                                          :class="t.type === 'in' ? 'bg-emerald-50 text-emerald-700' : 'bg-orange-50 text-orange-700'"
                                          x-text="t.type_label"></span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-800" x-text="t.item?.name"></div>
                                    <div class="text-xs text-slate-500" x-text="t.item?.sku"></div>
                                </td>
                                <td class="px-4 py-3 text-right text-slate-700" x-text="t.quantity + ' ' + (t.item?.unit || '')"></td>
                                <td class="px-4 py-3 text-slate-600" x-text="t.transaction_date"></td>
                                <td class="px-4 py-3 text-slate-600" x-text="t.creator?.name || '—'"></td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                                          :class="{
                                              'bg-amber-50 text-amber-700': t.status === 'pending',
                                              'bg-emerald-50 text-emerald-700': t.status === 'approved',
                                              'bg-rose-50 text-rose-700': t.status === 'rejected'
                                          }"
                                          x-text="t.status_label"></span>
                                </td>
                                <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                    <button @click="openDetail(t)" class="text-slate-600 hover:text-slate-900 text-xs underline">Detail</button>
                                    <template x-if="$store.auth.isAdmin && t.status === 'pending'">
                                        <span>
                                            <button @click="approve(t)" class="text-emerald-700 hover:text-emerald-900 text-xs underline">Approve</button>
                                            <button @click="openReject(t)" class="text-rose-600 hover:text-rose-800 text-xs underline">Reject</button>
                                        </span>
                                    </template>
                                    <template x-if="$store.auth.isAdmin && (t.status === 'pending' || t.status === 'rejected')">
                                        <button @click="confirmDelete(t)" class="text-slate-500 hover:text-rose-700 text-xs underline">Hapus</button>
                                    </template>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 flex items-center justify-between text-sm text-slate-500 border-t border-slate-100">
                <div x-text="`Halaman ${meta.current_page} dari ${meta.last_page} · ${meta.total} data`"></div>
                <div class="space-x-2">
                    <button @click="go(meta.current_page - 1)" :disabled="meta.current_page <= 1" class="px-3 py-1 rounded border text-xs disabled:opacity-40">Prev</button>
                    <button @click="go(meta.current_page + 1)" :disabled="meta.current_page >= meta.last_page" class="px-3 py-1 rounded border text-xs disabled:opacity-40">Next</button>
                </div>
            </div>
        </div>

        {{-- Modal: Catat Barang Masuk --}}
        <div x-show="inModal" x-cloak x-transition.opacity class="fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4" @keydown.escape.window="inModal = false">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-lg" @click.outside="inModal = false">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-semibold text-slate-800">Catat Barang Masuk</h3>
                    <button @click="inModal = false" class="text-slate-400 hover:text-slate-700">×</button>
                </div>
                <form @submit.prevent="submitIn" class="px-5 py-4 space-y-3">
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Barang</label>
                        <select x-model="inForm.item_id" required class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                            <option value="">— Pilih Barang —</option>
                            <template x-for="i in items" :key="i.id">
                                <option :value="i.id" x-text="`${i.sku} — ${i.name} (stok ${i.current_stock} ${i.unit})`"></option>
                            </template>
                        </select>
                        <template x-if="errors.item_id"><p class="mt-1 text-xs text-rose-600" x-text="errors.item_id[0]"></p></template>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Supplier</label>
                        <select x-model="inForm.supplier_id" required class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                            <option value="">— Pilih Supplier —</option>
                            <template x-for="s in suppliers" :key="s.id">
                                <option :value="s.id" x-text="s.name"></option>
                            </template>
                        </select>
                        <template x-if="errors.supplier_id"><p class="mt-1 text-xs text-rose-600" x-text="errors.supplier_id[0]"></p></template>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">Kuantitas</label>
                            <input type="number" min="1" x-model.number="inForm.quantity" required class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                            <template x-if="errors.quantity"><p class="mt-1 text-xs text-rose-600" x-text="errors.quantity[0]"></p></template>
                        </div>
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">Tanggal</label>
                            <input type="date" x-model="inForm.transaction_date" required class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Keterangan (opsional)</label>
                        <textarea x-model="inForm.notes" rows="2" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <template x-if="generalError"><div class="rounded bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700" x-text="generalError"></div></template>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="inModal = false" class="px-3 py-2 text-sm text-slate-600">Batal</button>
                        <button type="submit" :disabled="saving" class="px-4 py-2 text-sm bg-emerald-600 hover:bg-emerald-700 text-white rounded-md disabled:opacity-60">
                            <span x-show="!saving">Simpan</span>
                            <span x-show="saving">Menyimpan…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal: Catat Barang Keluar --}}
        <div x-show="outModal" x-cloak x-transition.opacity class="fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4" @keydown.escape.window="outModal = false">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-lg" @click.outside="outModal = false">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-semibold text-slate-800">Catat Barang Keluar</h3>
                    <button @click="outModal = false" class="text-slate-400 hover:text-slate-700">×</button>
                </div>
                <form @submit.prevent="submitOut" class="px-5 py-4 space-y-3">
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Barang</label>
                        <select x-model.number="outForm.item_id" required class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                            <option value="">— Pilih Barang —</option>
                            <template x-for="i in items" :key="i.id">
                                <option :value="i.id" x-text="`${i.sku} — ${i.name}`"></option>
                            </template>
                        </select>
                        <template x-if="selectedOutItem">
                            <div class="mt-2 inline-flex items-center gap-2 px-3 py-1.5 rounded-md bg-slate-50 border border-slate-200 text-xs">
                                <span class="text-slate-500">Sisa stok saat ini:</span>
                                <span class="font-semibold text-slate-800" x-text="`${selectedOutItem.current_stock} ${selectedOutItem.unit}`"></span>
                            </div>
                        </template>
                        <template x-if="errors.item_id"><p class="mt-1 text-xs text-rose-600" x-text="errors.item_id[0]"></p></template>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">Kuantitas</label>
                            <input
                                type="number" min="1"
                                :max="selectedOutItem ? selectedOutItem.current_stock : undefined"
                                x-model.number="outForm.quantity" required
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                                :class="selectedOutItem && outForm.quantity > selectedOutItem.current_stock ? 'border-rose-400' : ''"
                            >
                            <template x-if="selectedOutItem && outForm.quantity > selectedOutItem.current_stock">
                                <p class="mt-1 text-xs text-rose-600" x-text="`Melebihi stok tersedia (${selectedOutItem.current_stock}).`"></p>
                            </template>
                            <template x-if="errors.quantity"><p class="mt-1 text-xs text-rose-600" x-text="errors.quantity[0]"></p></template>
                        </div>
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">Tanggal</label>
                            <input type="date" x-model="outForm.transaction_date" required class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Keterangan</label>
                        <textarea x-model="outForm.notes" rows="2" required class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <template x-if="errors.notes"><p class="mt-1 text-xs text-rose-600" x-text="errors.notes[0]"></p></template>
                    </div>
                    <template x-if="generalError"><div class="rounded bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700" x-text="generalError"></div></template>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="outModal = false" class="px-3 py-2 text-sm text-slate-600">Batal</button>
                        <button type="submit" :disabled="saving" class="px-4 py-2 text-sm bg-orange-600 hover:bg-orange-700 text-white rounded-md disabled:opacity-60">
                            <span x-show="!saving">Simpan</span>
                            <span x-show="saving">Menyimpan…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal: Reject --}}
        <div x-show="rejectModal" x-cloak x-transition.opacity class="fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4" @keydown.escape.window="rejectModal = false">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-md" @click.outside="rejectModal = false">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h3 class="font-semibold text-slate-800">Tolak Transaksi</h3>
                    <p class="text-xs text-slate-500 mt-1" x-text="`Ref: ${rejectTarget?.reference_code}`"></p>
                </div>
                <form @submit.prevent="submitReject" class="px-5 py-4 space-y-3">
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Alasan Penolakan</label>
                        <textarea x-model="rejectReason" rows="3" required minlength="3" maxlength="1000" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                        <template x-if="errors.rejection_reason"><p class="mt-1 text-xs text-rose-600" x-text="errors.rejection_reason[0]"></p></template>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="rejectModal = false" class="px-3 py-2 text-sm text-slate-600">Batal</button>
                        <button type="submit" :disabled="saving" class="px-4 py-2 text-sm bg-rose-600 hover:bg-rose-700 text-white rounded-md disabled:opacity-60">
                            <span x-show="!saving">Tolak</span>
                            <span x-show="saving">Memproses…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal: Detail --}}
        <div x-show="detailModal" x-cloak x-transition.opacity class="fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4" @keydown.escape.window="detailModal = false">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-lg" @click.outside="detailModal = false">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-semibold text-slate-800">Detail Transaksi</h3>
                    <button @click="detailModal = false" class="text-slate-400 hover:text-slate-700">×</button>
                </div>
                <template x-if="detail">
                    <div class="px-5 py-4 space-y-2 text-sm">
                        <div class="font-mono text-xs text-slate-500" x-text="detail.reference_code"></div>
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium"
                                  :class="detail.type === 'in' ? 'bg-emerald-50 text-emerald-700' : 'bg-orange-50 text-orange-700'"
                                  x-text="detail.type_label"></span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                                  :class="{
                                      'bg-amber-50 text-amber-700': detail.status === 'pending',
                                      'bg-emerald-50 text-emerald-700': detail.status === 'approved',
                                      'bg-rose-50 text-rose-700': detail.status === 'rejected'
                                  }"
                                  x-text="detail.status_label"></span>
                        </div>
                        <dl class="grid grid-cols-3 gap-y-1 pt-2 border-t border-slate-100">
                            <dt class="text-slate-500">Barang</dt><dd class="col-span-2 text-slate-800" x-text="`${detail.item?.sku} — ${detail.item?.name}`"></dd>
                            <dt class="text-slate-500">Kuantitas</dt><dd class="col-span-2 text-slate-800" x-text="`${detail.quantity} ${detail.item?.unit}`"></dd>
                            <dt class="text-slate-500">Tanggal Trx</dt><dd class="col-span-2 text-slate-800" x-text="detail.transaction_date"></dd>
                            <template x-if="detail.supplier">
                                <dt class="text-slate-500">Supplier</dt>
                            </template>
                            <template x-if="detail.supplier">
                                <dd class="col-span-2 text-slate-800" x-text="detail.supplier?.name"></dd>
                            </template>
                            <dt class="text-slate-500">Dibuat oleh</dt><dd class="col-span-2 text-slate-800" x-text="detail.creator?.name + ' (' + detail.creator?.role + ')'"></dd>
                            <template x-if="detail.approver">
                                <dt class="text-slate-500">Disetujui/Ditolak oleh</dt>
                            </template>
                            <template x-if="detail.approver">
                                <dd class="col-span-2 text-slate-800" x-text="detail.approver?.name + ' · ' + (detail.approved_at || '-')"></dd>
                            </template>
                            <template x-if="detail.notes">
                                <dt class="text-slate-500">Keterangan</dt>
                            </template>
                            <template x-if="detail.notes">
                                <dd class="col-span-2 text-slate-800" x-text="detail.notes"></dd>
                            </template>
                            <template x-if="detail.rejection_reason">
                                <dt class="text-rose-500">Alasan Penolakan</dt>
                            </template>
                            <template x-if="detail.rejection_reason">
                                <dd class="col-span-2 text-rose-700" x-text="detail.rejection_reason"></dd>
                            </template>
                        </dl>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <script>
        function transactionsPage() {
            const todayIso = new Date().toISOString().slice(0, 10);
            return {
                rows: [], items: [], suppliers: [],
                meta: { current_page: 1, last_page: 1, per_page: 15, total: 0 },
                tabs: [
                    { value: '', label: 'Semua' },
                    { value: 'pending', label: 'Menunggu Approval' },
                    { value: 'approved', label: 'Disetujui' },
                    { value: 'rejected', label: 'Ditolak' },
                ],
                statusFilter: '', typeFilter: '',
                startDate: '', endDate: '',
                loading: false, saving: false,
                inModal: false, outModal: false, rejectModal: false, detailModal: false,
                inForm: { item_id: '', supplier_id: '', quantity: 1, transaction_date: todayIso, notes: '' },
                outForm: { item_id: '', quantity: 1, transaction_date: todayIso, notes: '' },
                rejectTarget: null, rejectReason: '',
                detail: null,
                errors: {}, generalError: '',
                get selectedOutItem() {
                    if (!this.outForm.item_id) return null;
                    return this.items.find(i => i.id === Number(this.outForm.item_id)) || null;
                },
                init() { this.fetchLookups(); this.fetch(); },
                async fetchLookups() {
                    try {
                        const [itemsR, suppliersR] = await Promise.all([
                            window.axios.get('/items', { params: { per_page: 500 } }),
                            window.axios.get('/suppliers', { params: { per_page: 200 } }),
                        ]);
                        this.items = itemsR.data.data.items;
                        this.suppliers = suppliersR.data.data.items;
                    } catch (_) {}
                },
                setStatus(v) { this.statusFilter = v; this.fetch(); },
                async fetch(page = 1) {
                    this.loading = true;
                    try {
                        const params = { page };
                        if (this.statusFilter) params.status = this.statusFilter;
                        if (this.typeFilter) params.type = this.typeFilter;
                        if (this.startDate) params.start_date = this.startDate;
                        if (this.endDate) params.end_date = this.endDate;
                        const { data } = await window.axios.get('/transactions', { params });
                        this.rows = data.data.items;
                        this.meta = data.data.meta;
                    } finally { this.loading = false; }
                },
                go(p) { if (p < 1 || p > this.meta.last_page) return; this.fetch(p); },
                openStockIn() {
                    this.inForm = { item_id: '', supplier_id: '', quantity: 1, transaction_date: todayIso, notes: '' };
                    this.errors = {}; this.generalError = '';
                    this.inModal = true;
                },
                openStockOut() {
                    this.outForm = { item_id: '', quantity: 1, transaction_date: todayIso, notes: '' };
                    this.errors = {}; this.generalError = '';
                    this.outModal = true;
                },
                async submitIn() {
                    this.saving = true; this.errors = {}; this.generalError = '';
                    try {
                        await window.axios.post('/transactions/in', {
                            item_id: Number(this.inForm.item_id),
                            supplier_id: Number(this.inForm.supplier_id),
                            quantity: Number(this.inForm.quantity),
                            transaction_date: this.inForm.transaction_date,
                            notes: this.inForm.notes || null,
                        });
                        this.inModal = false;
                        this.fetch();
                        this.fetchLookups();
                    } catch (e) {
                        this.errors = e.response?.data?.errors || {};
                        this.generalError = e.response?.data?.message || 'Gagal menyimpan.';
                    } finally { this.saving = false; }
                },
                async submitOut() {
                    this.saving = true; this.errors = {}; this.generalError = '';
                    try {
                        await window.axios.post('/transactions/out', {
                            item_id: Number(this.outForm.item_id),
                            quantity: Number(this.outForm.quantity),
                            transaction_date: this.outForm.transaction_date,
                            notes: this.outForm.notes,
                        });
                        this.outModal = false;
                        this.fetch();
                        this.fetchLookups();
                    } catch (e) {
                        this.errors = e.response?.data?.errors || {};
                        this.generalError = e.response?.data?.message || 'Gagal menyimpan.';
                    } finally { this.saving = false; }
                },
                async approve(t) {
                    if (!confirm(`Setujui transaksi ${t.reference_code}?`)) return;
                    try {
                        await window.axios.patch(`/transactions/${t.id}/approve`);
                        this.fetch(this.meta.current_page);
                        this.fetchLookups();
                    } catch (e) {
                        alert(e.response?.data?.message || 'Gagal approve.');
                    }
                },
                openReject(t) { this.rejectTarget = t; this.rejectReason = ''; this.errors = {}; this.rejectModal = true; },
                async submitReject() {
                    this.saving = true; this.errors = {};
                    try {
                        await window.axios.patch(`/transactions/${this.rejectTarget.id}/reject`, { rejection_reason: this.rejectReason });
                        this.rejectModal = false;
                        this.fetch(this.meta.current_page);
                    } catch (e) {
                        this.errors = e.response?.data?.errors || {};
                        alert(e.response?.data?.message || 'Gagal menolak.');
                    } finally { this.saving = false; }
                },
                async openDetail(t) {
                    this.detail = null;
                    this.detailModal = true;
                    try {
                        const { data } = await window.axios.get(`/transactions/${t.id}`);
                        this.detail = data.data;
                    } catch (_) { this.detailModal = false; }
                },
                async confirmDelete(t) {
                    if (!confirm(`Hapus transaksi ${t.reference_code}?`)) return;
                    try {
                        await window.axios.delete(`/transactions/${t.id}`);
                        this.fetch(this.meta.current_page);
                    } catch (e) { alert(e.response?.data?.message || 'Gagal menghapus.'); }
                },
            };
        }
    </script>
@endsection
