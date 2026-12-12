import axios from 'axios';
import Alpine from 'alpinejs';

const STORAGE_KEY = 'pbl_inventory_auth';
const API_BASE = '/api/v1';

function loadAuth() {
    try {
        const raw = sessionStorage.getItem(STORAGE_KEY);
        if (!raw) return null;
        return JSON.parse(raw);
    } catch (e) {
        return null;
    }
}

function saveAuth(payload) {
    sessionStorage.setItem(STORAGE_KEY, JSON.stringify(payload));
}

function clearAuth() {
    sessionStorage.removeItem(STORAGE_KEY);
}

const api = axios.create({
    baseURL: API_BASE,
    headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
    },
});

api.interceptors.request.use((config) => {
    const auth = loadAuth();
    if (auth?.access_token) {
        config.headers.Authorization = `Bearer ${auth.access_token}`;
    }
    return config;
});

let refreshing = null;

api.interceptors.response.use(
    (response) => response,
    async (error) => {
        const original = error.config;
        const status = error.response?.status;

        if (status !== 401 || original?._retried || original?.url?.includes('/auth/login') || original?.url?.includes('/auth/refresh')) {
            return Promise.reject(error);
        }

        original._retried = true;

        try {
            if (!refreshing) {
                refreshing = api.post('/auth/refresh').finally(() => {
                    refreshing = null;
                });
            }
            const { data } = await refreshing;
            const payload = data?.data;
            if (payload?.access_token) {
                const existing = loadAuth() || {};
                saveAuth({ ...existing, ...payload });
                original.headers.Authorization = `Bearer ${payload.access_token}`;
                return api.request(original);
            }
        } catch (e) {
            clearAuth();
            if (!window.location.pathname.startsWith('/login')) {
                window.location.href = '/login';
            }
            return Promise.reject(e);
        }

        clearAuth();
        if (!window.location.pathname.startsWith('/login')) {
            window.location.href = '/login';
        }
        return Promise.reject(error);
    }
);

window.axios = api;

document.addEventListener('alpine:init', () => {
    Alpine.store('auth', {
        init() {
            const stored = loadAuth();
            this.token = stored?.access_token || null;
            this.user = stored?.user || null;
        },
        token: null,
        user: null,
        get isAuthenticated() {
            return !!this.token;
        },
        get isAdmin() {
            return this.user?.role === 'admin';
        },
        get isStaff() {
            return this.user?.role === 'staff';
        },
        async login(email, password) {
            const { data } = await api.post('/auth/login', { email, password });
            const payload = data?.data;
            saveAuth(payload);
            this.token = payload.access_token;
            this.user = payload.user;
            return payload.user;
        },
        async logout() {
            try {
                await api.post('/auth/logout');
            } catch (_) {
                // ignore, still clear local
            }
            clearAuth();
            this.token = null;
            this.user = null;
            window.location.href = '/login';
        },
        async refreshProfile() {
            const { data } = await api.get('/auth/me');
            this.user = data?.data;
            const existing = loadAuth() || {};
            saveAuth({ ...existing, user: this.user });
            return this.user;
        },
    });
});

window.Alpine = Alpine;
Alpine.start();
