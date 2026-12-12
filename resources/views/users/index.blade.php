@extends('layouts.app')

@section('title', 'Manajemen User')
@section('page-title', 'Manajemen User')

@section('content')
    <div x-data="usersPage()" x-init="init()" class="space-y-4">
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-2 flex-wrap">
                <input type="text" x-model.debounce.400ms="search" @input="fetch()" placeholder="Cari nama / email…" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                <select x-model="roleFilter" @change="fetch()" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua Role</option>
                    <option value="admin">Admin</option>
                    <option value="staff">Staff</option>
                </select>
                <select x-model="activeFilter" @change="fetch()" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua Status</option>
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
            <button @click="openCreate()" class="inline-flex items-center gap-2 bg-slate-900 hover:bg-slate-800 text-white text-sm px-4 py-2 rounded-md">+ Tambah User</button>
        </div>

        <div class="bg-white rounded-lg border border-slate-200 overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-xs tracking-wider">
                        <tr>
                            <th class="px-4 py-3 text-left">Nama</th>
                            <th class="px-4 py-3 text-left">Email</th>
                            <th class="px-4 py-3 text-left">Role</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="loading"><tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">Memuat…</td></tr></template>
                        <template x-if="!loading && users.length === 0"><tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">Belum ada pengguna.</td></tr></template>
                        <template x-for="u in users" :key="u.id">
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-medium text-slate-800" x-text="u.name"></td>
                                <td class="px-4 py-3 text-slate-600" x-text="u.email"></td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium"
                                          :class="u.role === 'admin' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-700'"
                                          x-text="u.role_label"></span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                                          :class="u.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
                                          x-text="u.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                </td>
                                <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                    <button @click="openEdit(u)" class="text-slate-700 hover:text-slate-900 text-xs underline">Edit</button>
                                    <button @click="openReset(u)" class="text-indigo-700 hover:text-indigo-900 text-xs underline">Reset Password</button>
                                    <template x-if="u.id !== $store.auth.user?.id">
                                        <button
                                            @click="toggleActive(u)"
                                            class="text-xs underline"
                                            :class="u.is_active ? 'text-amber-700 hover:text-amber-900' : 'text-emerald-700 hover:text-emerald-900'"
                                            x-text="u.is_active ? 'Nonaktifkan' : 'Aktifkan'"
                                        ></button>
                                    </template>
                                    <template x-if="u.id !== $store.auth.user?.id">
                                        <button @click="confirmDelete(u)" class="text-rose-600 hover:text-rose-800 text-xs underline">Hapus</button>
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

        {{-- Modal: Create / Edit --}}
        <div x-show="modalOpen" x-cloak x-transition.opacity class="fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4" @keydown.escape.window="modalOpen = false">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-md" @click.outside="modalOpen = false">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-semibold text-slate-800" x-text="form.id ? 'Edit User' : 'Tambah User'"></h3>
                    <button @click="modalOpen = false" class="text-slate-400 hover:text-slate-700">×</button>
                </div>
                <form @submit.prevent="save" class="px-5 py-4 space-y-3">
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Nama</label>
                        <input type="text" x-model="form.name" required maxlength="100" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <template x-if="errors.name"><p class="mt-1 text-xs text-rose-600" x-text="errors.name[0]"></p></template>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Email</label>
                        <input type="email" x-model="form.email" required maxlength="150" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <template x-if="errors.email"><p class="mt-1 text-xs text-rose-600" x-text="errors.email[0]"></p></template>
                    </div>
                    <template x-if="!form.id">
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">Password</label>
                            <input type="password" x-model="form.password" required minlength="8" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                            <template x-if="errors.password"><p class="mt-1 text-xs text-rose-600" x-text="errors.password[0]"></p></template>
                        </div>
                    </template>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">Role</label>
                            <select x-model="form.role" required class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                <option value="admin">Admin</option>
                                <option value="staff">Staff</option>
                            </select>
                            <template x-if="errors.role"><p class="mt-1 text-xs text-rose-600" x-text="errors.role[0]"></p></template>
                        </div>
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">Status</label>
                            <select x-model.number="form.is_active" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                <option :value="1">Aktif</option>
                                <option :value="0">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <template x-if="generalError"><div class="rounded bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700" x-text="generalError"></div></template>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalOpen = false" class="px-3 py-2 text-sm text-slate-600">Batal</button>
                        <button type="submit" :disabled="saving" class="px-4 py-2 text-sm bg-slate-900 hover:bg-slate-800 text-white rounded-md disabled:opacity-60">
                            <span x-show="!saving">Simpan</span>
                            <span x-show="saving">Menyimpan…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal: Reset Password --}}
        <div x-show="resetModal" x-cloak x-transition.opacity class="fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4" @keydown.escape.window="resetModal = false">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-md" @click.outside="resetModal = false">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h3 class="font-semibold text-slate-800">Reset Password</h3>
                    <p class="text-xs text-slate-500 mt-1" x-text="resetTarget?.name + ' (' + resetTarget?.email + ')'"></p>
                </div>
                <form @submit.prevent="submitReset" class="px-5 py-4 space-y-3">
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Password Baru</label>
                        <input type="password" x-model="resetForm.password" required minlength="8" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <template x-if="errors.password"><p class="mt-1 text-xs text-rose-600" x-text="errors.password[0]"></p></template>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Konfirmasi Password</label>
                        <input type="password" x-model="resetForm.password_confirmation" required minlength="8" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="resetModal = false" class="px-3 py-2 text-sm text-slate-600">Batal</button>
                        <button type="submit" :disabled="saving" class="px-4 py-2 text-sm bg-indigo-600 hover:bg-indigo-700 text-white rounded-md disabled:opacity-60">
                            <span x-show="!saving">Reset</span>
                            <span x-show="saving">Memproses…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function usersPage() {
            return {
                users: [], meta: { current_page: 1, last_page: 1, per_page: 15, total: 0 },
                search: '', roleFilter: '', activeFilter: '',
                loading: false, saving: false,
                modalOpen: false, resetModal: false,
                form: { id: null, name: '', email: '', password: '', role: 'staff', is_active: 1 },
                resetTarget: null, resetForm: { password: '', password_confirmation: '' },
                errors: {}, generalError: '',
                init() { this.fetch(); },
                async fetch(page = 1) {
                    this.loading = true;
                    try {
                        const params = { page };
                        if (this.search) params.search = this.search;
                        if (this.roleFilter) params.role = this.roleFilter;
                        if (this.activeFilter !== '') params.is_active = this.activeFilter;
                        const { data } = await window.axios.get('/users', { params });
                        this.users = data.data.items;
                        this.meta = data.data.meta;
                    } finally { this.loading = false; }
                },
                go(p) { if (p < 1 || p > this.meta.last_page) return; this.fetch(p); },
                openCreate() {
                    this.form = { id: null, name: '', email: '', password: '', role: 'staff', is_active: 1 };
                    this.errors = {}; this.generalError = '';
                    this.modalOpen = true;
                },
                openEdit(u) {
                    this.form = { id: u.id, name: u.name, email: u.email, role: u.role, is_active: u.is_active ? 1 : 0 };
                    this.errors = {}; this.generalError = '';
                    this.modalOpen = true;
                },
                async save() {
                    this.saving = true; this.errors = {}; this.generalError = '';
                    try {
                        const payload = {
                            name: this.form.name,
                            email: this.form.email,
                            role: this.form.role,
                            is_active: Boolean(Number(this.form.is_active)),
                        };
                        if (this.form.id) {
                            await window.axios.put(`/users/${this.form.id}`, payload);
                        } else {
                            await window.axios.post('/users', { ...payload, password: this.form.password });
                        }
                        this.modalOpen = false;
                        this.fetch(this.meta.current_page);
                    } catch (e) {
                        this.errors = e.response?.data?.errors || {};
                        this.generalError = e.response?.data?.message || 'Gagal menyimpan.';
                    } finally { this.saving = false; }
                },
                openReset(u) {
                    this.resetTarget = u;
                    this.resetForm = { password: '', password_confirmation: '' };
                    this.errors = {};
                    this.resetModal = true;
                },
                async submitReset() {
                    this.saving = true; this.errors = {};
                    try {
                        await window.axios.patch(`/users/${this.resetTarget.id}/reset-password`, this.resetForm);
                        this.resetModal = false;
                        alert('Password berhasil direset.');
                    } catch (e) {
                        this.errors = e.response?.data?.errors || {};
                        alert(e.response?.data?.message || 'Gagal reset password.');
                    } finally { this.saving = false; }
                },
                async toggleActive(u) {
                    const action = u.is_active ? 'nonaktifkan' : 'aktifkan';
                    if (!confirm(`${action.charAt(0).toUpperCase() + action.slice(1)} akun ${u.name}?`)) return;
                    try {
                        await window.axios.patch(`/users/${u.id}/toggle-active`);
                        this.fetch(this.meta.current_page);
                    } catch (e) {
                        alert(e.response?.data?.message || 'Gagal mengubah status.');
                    }
                },
                async confirmDelete(u) {
                    if (!confirm(`Hapus user ${u.name}?`)) return;
                    try {
                        await window.axios.delete(`/users/${u.id}`);
                        this.fetch(this.meta.current_page);
                    } catch (e) {
                        alert(e.response?.data?.message || 'Gagal menghapus.');
                    }
                },
            };
        }
    </script>
@endsection
