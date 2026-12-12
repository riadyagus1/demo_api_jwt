@extends('layouts.app')

@section('title', 'Barang')
@section('page-title', 'Master Barang')

@section('content')
    <div x-data="itemsPage()" x-init="init()" class="space-y-4">
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-3 flex-1 min-w-[260px]">
                <input
                    type="text"
                    x-model.debounce.400ms="search"
                    @input="fetch()"
                    placeholder="Cari SKU / Nama barang…"
                    class="w-64 rounded-md border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-800"
                >
                <select
                    x-model="categoryFilter"
                    @change="fetch()"
                    class="rounded-md border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-800"
                >
                    <option value="">Semua Kategori</option>
                    <template x-for="c in categories" :key="c.id">
                        <option :value="c.id" x-text="c.name"></option>
                    </template>
                </select>
            </div>
            <template x-if="$store.auth.isAdmin">
                <button @click="openCreate()" class="inline-flex items-center gap-2 bg-slate-900 hover:bg-slate-800 text-white text-sm px-4 py-2 rounded-md">+ Tambah Barang</button>
            </template>
        </div>

        <div class="bg-white rounded-lg border border-slate-200 overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-xs tracking-wider">
                        <tr>
                            <th class="px-4 py-3 text-left">SKU</th>
                            <th class="px-4 py-3 text-left">Nama Barang</th>
                            <th class="px-4 py-3 text-left">Kategori</th>
                            <th class="px-4 py-3 text-left">Satuan</th>
                            <th class="px-4 py-3 text-right">Stok Saat Ini</th>
                            <template x-if="$store.auth.isAdmin"><th class="px-4 py-3 text-right">Aksi</th></template>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="loading"><tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">Memuat…</td></tr></template>
                        <template x-if="!loading && items.length === 0"><tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">Belum ada barang.</td></tr></template>
                        <template x-for="item in items" :key="item.id">
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-mono text-xs text-slate-700" x-text="item.sku"></td>
                                <td class="px-4 py-3 font-medium text-slate-800" x-text="item.name"></td>
                                <td class="px-4 py-3 text-slate-600" x-text="item.category?.name || '—'"></td>
                                <td class="px-4 py-3 text-slate-600" x-text="item.unit"></td>
                                <td class="px-4 py-3 text-right">
                                    <span
                                        class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                                        :class="item.current_stock > 10 ? 'bg-emerald-50 text-emerald-700' : item.current_stock > 0 ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700'"
                                        x-text="item.current_stock"
                                    ></span>
                                </td>
                                <template x-if="$store.auth.isAdmin">
                                    <td class="px-4 py-3 text-right space-x-2">
                                        <button @click="openEdit(item)" class="text-slate-700 hover:text-slate-900 text-xs underline">Edit</button>
                                        <button @click="confirmDelete(item)" class="text-rose-600 hover:text-rose-800 text-xs underline">Hapus</button>
                                    </td>
                                </template>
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

        <div x-show="modalOpen" x-cloak x-transition.opacity class="fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4" @keydown.escape.window="modalOpen = false">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-lg" @click.outside="modalOpen = false">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-semibold text-slate-800" x-text="form.id ? 'Edit Barang' : 'Tambah Barang'"></h3>
                    <button @click="modalOpen = false" class="text-slate-400 hover:text-slate-700">×</button>
                </div>
                <form @submit.prevent="save" class="px-5 py-4 space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">SKU</label>
                            <input type="text" x-model="form.sku" required maxlength="50" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-800 font-mono">
                            <template x-if="errors.sku"><p class="mt-1 text-xs text-rose-600" x-text="errors.sku[0]"></p></template>
                        </div>
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">Satuan</label>
                            <input type="text" x-model="form.unit" required maxlength="30" placeholder="pcs, box, kg, …" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-800">
                            <template x-if="errors.unit"><p class="mt-1 text-xs text-rose-600" x-text="errors.unit[0]"></p></template>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Nama Barang</label>
                        <input type="text" x-model="form.name" required maxlength="150" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-800">
                        <template x-if="errors.name"><p class="mt-1 text-xs text-rose-600" x-text="errors.name[0]"></p></template>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Kategori</label>
                        <select x-model="form.category_id" required class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-800">
                            <option value="">— Pilih Kategori —</option>
                            <template x-for="c in categories" :key="c.id">
                                <option :value="c.id" x-text="c.name"></option>
                            </template>
                        </select>
                        <template x-if="errors.category_id"><p class="mt-1 text-xs text-rose-600" x-text="errors.category_id[0]"></p></template>
                    </div>
                    <template x-if="!form.id">
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">Stok Awal</label>
                            <input type="number" min="0" x-model.number="form.current_stock" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-800">
                            <p class="text-xs text-slate-400 mt-1">Hanya saat tambah barang. Perubahan stok berikutnya harus lewat modul Transaksi.</p>
                        </div>
                    </template>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Deskripsi</label>
                        <textarea x-model="form.description" rows="2" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-800"></textarea>
                    </div>
                    <template x-if="generalError"><div class="rounded bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700" x-text="generalError"></div></template>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalOpen = false" class="px-3 py-2 text-sm text-slate-600 hover:text-slate-900">Batal</button>
                        <button type="submit" :disabled="saving" class="px-4 py-2 text-sm bg-slate-900 hover:bg-slate-800 text-white rounded-md disabled:opacity-60">
                            <span x-show="!saving">Simpan</span>
                            <span x-show="saving">Menyimpan…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function itemsPage() {
            return {
                items: [], categories: [], meta: { current_page: 1, last_page: 1, per_page: 15, total: 0 },
                search: '', categoryFilter: '',
                loading: false, modalOpen: false, saving: false,
                form: { id: null, sku: '', name: '', unit: '', category_id: '', current_stock: 0, description: '' },
                errors: {}, generalError: '',
                init() { this.fetchCategories(); this.fetch(); },
                async fetchCategories() {
                    try {
                        const { data } = await window.axios.get('/categories', { params: { per_page: 100 } });
                        this.categories = data.data.items;
                    } catch (_) {}
                },
                async fetch(page = 1) {
                    this.loading = true;
                    try {
                        const params = { search: this.search, page };
                        if (this.categoryFilter) params.category_id = this.categoryFilter;
                        const { data } = await window.axios.get('/items', { params });
                        this.items = data.data.items;
                        this.meta = data.data.meta;
                    } finally { this.loading = false; }
                },
                go(page) { if (page < 1 || page > this.meta.last_page) return; this.fetch(page); },
                openCreate() { this.form = { id: null, sku: '', name: '', unit: '', category_id: '', current_stock: 0, description: '' }; this.errors = {}; this.generalError = ''; this.modalOpen = true; },
                openEdit(i) { this.form = { id: i.id, sku: i.sku, name: i.name, unit: i.unit, category_id: i.category_id, description: i.description || '' }; this.errors = {}; this.generalError = ''; this.modalOpen = true; },
                async save() {
                    this.saving = true; this.errors = {}; this.generalError = '';
                    try {
                        const base = {
                            category_id: Number(this.form.category_id),
                            sku: this.form.sku,
                            name: this.form.name,
                            unit: this.form.unit,
                            description: this.form.description || null,
                        };
                        if (this.form.id) {
                            await window.axios.put(`/items/${this.form.id}`, base);
                        } else {
                            await window.axios.post('/items', { ...base, current_stock: Number(this.form.current_stock) || 0 });
                        }
                        this.modalOpen = false;
                        this.fetch(this.meta.current_page);
                    } catch (e) {
                        this.errors = e.response?.data?.errors || {};
                        this.generalError = e.response?.data?.message || 'Gagal menyimpan.';
                    } finally { this.saving = false; }
                },
                async confirmDelete(i) {
                    if (!confirm(`Hapus barang "${i.name}" (${i.sku})?`)) return;
                    try {
                        await window.axios.delete(`/items/${i.id}`);
                        this.fetch(this.meta.current_page);
                    } catch (e) { alert(e.response?.data?.message || 'Gagal menghapus.'); }
                },
            };
        }
    </script>
@endsection
