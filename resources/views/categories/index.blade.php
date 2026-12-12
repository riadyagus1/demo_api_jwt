@extends('layouts.app')

@section('title', 'Kategori')
@section('page-title', 'Master Kategori')

@section('content')
    <div x-data="categoriesPage()" x-init="init()" class="space-y-4">
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-3 flex-1 min-w-[260px] max-w-md">
                <input
                    type="text"
                    x-model.debounce.400ms="search"
                    @input="fetch()"
                    placeholder="Cari nama kategori…"
                    class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-800"
                >
            </div>

            <template x-if="$store.auth.isAdmin">
                <button
                    @click="openCreate()"
                    class="inline-flex items-center gap-2 bg-slate-900 hover:bg-slate-800 text-white text-sm px-4 py-2 rounded-md"
                >
                    <span>+ Tambah Kategori</span>
                </button>
            </template>
        </div>

        <div class="bg-white rounded-lg border border-slate-200 overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-xs tracking-wider">
                        <tr>
                            <th class="px-4 py-3 text-left">Nama</th>
                            <th class="px-4 py-3 text-left">Deskripsi</th>
                            <th class="px-4 py-3 text-right">Jumlah Barang</th>
                            <template x-if="$store.auth.isAdmin">
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </template>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="loading">
                            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">Memuat…</td></tr>
                        </template>
                        <template x-if="!loading && categories.length === 0">
                            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">Belum ada kategori.</td></tr>
                        </template>
                        <template x-for="category in categories" :key="category.id">
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-medium text-slate-800" x-text="category.name"></td>
                                <td class="px-4 py-3 text-slate-600" x-text="category.description || '—'"></td>
                                <td class="px-4 py-3 text-right text-slate-700" x-text="category.items_count ?? '—'"></td>
                                <template x-if="$store.auth.isAdmin">
                                    <td class="px-4 py-3 text-right space-x-2">
                                        <button @click="openEdit(category)" class="text-slate-700 hover:text-slate-900 text-xs underline">Edit</button>
                                        <button @click="confirmDelete(category)" class="text-rose-600 hover:text-rose-800 text-xs underline">Hapus</button>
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

        {{-- Modal Tambah/Edit --}}
        <div
            x-show="modalOpen"
            x-cloak
            x-transition.opacity
            class="fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4"
            @keydown.escape.window="modalOpen = false"
        >
            <div class="bg-white rounded-lg shadow-xl w-full max-w-md" @click.outside="modalOpen = false">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-semibold text-slate-800" x-text="form.id ? 'Edit Kategori' : 'Tambah Kategori'"></h3>
                    <button @click="modalOpen = false" class="text-slate-400 hover:text-slate-700">×</button>
                </div>
                <form @submit.prevent="save" class="px-5 py-4 space-y-3">
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Nama</label>
                        <input type="text" x-model="form.name" required class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-800">
                        <template x-if="errors.name"><p class="mt-1 text-xs text-rose-600" x-text="errors.name[0]"></p></template>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Deskripsi</label>
                        <textarea x-model="form.description" rows="3" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-800"></textarea>
                    </div>
                    <template x-if="generalError">
                        <div class="rounded bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700" x-text="generalError"></div>
                    </template>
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
        function categoriesPage() {
            return {
                categories: [],
                meta: { current_page: 1, last_page: 1, per_page: 15, total: 0 },
                search: '',
                loading: false,
                modalOpen: false,
                saving: false,
                form: { id: null, name: '', description: '' },
                errors: {},
                generalError: '',
                init() { this.fetch(); },
                async fetch(page = 1) {
                    this.loading = true;
                    try {
                        const { data } = await window.axios.get('/categories', { params: { search: this.search, page } });
                        this.categories = data.data.items;
                        this.meta = data.data.meta;
                    } finally { this.loading = false; }
                },
                go(page) {
                    if (page < 1 || page > this.meta.last_page) return;
                    this.fetch(page);
                },
                openCreate() {
                    this.form = { id: null, name: '', description: '' };
                    this.errors = {}; this.generalError = '';
                    this.modalOpen = true;
                },
                openEdit(c) {
                    this.form = { id: c.id, name: c.name, description: c.description || '' };
                    this.errors = {}; this.generalError = '';
                    this.modalOpen = true;
                },
                async save() {
                    this.saving = true; this.errors = {}; this.generalError = '';
                    try {
                        const payload = { name: this.form.name, description: this.form.description };
                        if (this.form.id) {
                            await window.axios.put(`/categories/${this.form.id}`, payload);
                        } else {
                            await window.axios.post('/categories', payload);
                        }
                        this.modalOpen = false;
                        this.fetch(this.meta.current_page);
                    } catch (e) {
                        this.errors = e.response?.data?.errors || {};
                        this.generalError = e.response?.data?.message || 'Gagal menyimpan.';
                    } finally { this.saving = false; }
                },
                async confirmDelete(c) {
                    if (!confirm(`Hapus kategori "${c.name}"?`)) return;
                    try {
                        await window.axios.delete(`/categories/${c.id}`);
                        this.fetch(this.meta.current_page);
                    } catch (e) {
                        alert(e.response?.data?.message || 'Gagal menghapus kategori.');
                    }
                },
            };
        }
    </script>
@endsection
