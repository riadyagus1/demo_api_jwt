# PBL Inventory — Sistem Manajemen Stok

Aplikasi web manajemen stok berbasis Laravel 13 dengan autentikasi JWT (RS256), REST API versioned (`/api/v1`), dan antarmuka monolith menggunakan Blade + Alpine.js.

---

## Fitur Utama

| Modul | Deskripsi |
|---|---|
| **Dashboard** | Ringkasan stok, barang masuk/keluar bulan ini, dan antrean approval |
| **Master Barang** | CRUD barang dengan SKU, satuan, kategori, dan tracking stok |
| **Master Kategori** | Kelola kategori barang |
| **Master Supplier** | Kelola data pemasok/supplier |
| **Transaksi Stok** | Catat barang masuk & keluar, alur approval oleh admin |
| **Manajemen User** | CRUD user, reset password, aktifkan/nonaktifkan akun |
| **Pengaturan API** | Dokumentasi endpoint, token generator JWT, konfigurasi JWT |

### Peran (Role)

| Role | Hak Akses |
|---|---|
| `admin` | Akses penuh — CRUD semua data, approve/reject transaksi, manajemen user |
| `staff` | Baca semua data, catat transaksi (pending approval oleh admin) |

---

## Tech Stack

- **Backend**: Laravel 13, PHP 8.3+
- **Autentikasi**: JWT RS256 via `php-open-source-saver/jwt-auth`
- **Frontend**: Blade, Alpine.js, Tailwind CSS v4, Vite
- **Database**: MySQL (default), dapat diganti SQLite/PostgreSQL
- **Font**: Inter (Google Fonts)

---

## Persyaratan

- PHP >= 8.3
- Composer
- Node.js >= 20 & npm
- MySQL (atau database lain yang didukung Laravel)
- OpenSSL (untuk generate kunci JWT RS256)

---

## Instalasi

### 1. Clone & install dependensi

```bash
git clone https://github.com/riadyagus1/pbl_inventory.git pbl_inventory
cd pbl_inventory

composer install
npm install
```

### 2. Konfigurasi environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` sesuai kebutuhan:

```env
APP_NAME="PBL Inventory"
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pbl_inventory
DB_USERNAME=root
DB_PASSWORD=

JWT_ALGO=RS256
```

### 3. Generate kunci JWT (RS256)

```bash
php artisan jwt:generate-keys
```

Perintah ini akan membuat `storage/jwt/private.pem` dan `storage/jwt/public.pem`.

### 4. Migrasi & seeding database

```bash
php artisan migrate --seed
```

Seeder akan membuat:
- Akun admin: `admin@inventory.test` / `password`
- Akun staff: `staff@inventory.test` / `password`
- Data sampel kategori, supplier, barang, dan transaksi

### 5. Build aset frontend

```bash
npm run build
# atau, untuk development dengan hot-reload:
npm run dev
```

### 6. Jalankan server

```bash
php artisan serve
```

Buka [http://localhost:8000](http://localhost:8000) di browser.

---

## Struktur Direktori Penting

```
app/
├── Enums/
│   ├── TransactionStatus.php   # pending | approved | rejected
│   ├── TransactionType.php     # in | out
│   └── UserRole.php            # admin | staff
├── Http/
│   ├── Controllers/Api/V1/     # Controller API versioned
│   ├── Middleware/             # JwtAuth, RoleMiddleware
│   └── Requests/               # Form Request validation
├── Models/
│   ├── Category.php
│   ├── Item.php
│   ├── StockTransaction.php
│   ├── Supplier.php
│   └── User.php
└── Services/                   # Business logic layer

resources/views/
├── admin/
│   └── api-settings.blade.php  # Halaman Pengaturan API
├── auth/login.blade.php
├── categories/index.blade.php
├── dashboard.blade.php
├── items/index.blade.php
├── layouts/app.blade.php       # Layout utama dengan sidebar
├── suppliers/index.blade.php
├── transactions/index.blade.php
└── users/index.blade.php
```

---

## API Reference

**Base URL**: `http://localhost:8000/api/v1`

Semua endpoint (kecuali login) memerlukan header:
```
Authorization: Bearer <jwt_token>
Content-Type: application/json
```

Format respons standar:
```json
{
  "success": true,
  "message": "...",
  "data": { ... }
}
```

### Autentikasi

| Method | Endpoint | Auth | Keterangan |
|---|---|---|---|
| `POST` | `/auth/login` | — | Login, dapatkan token JWT |
| `GET` | `/auth/me` | JWT | Profil user aktif |
| `POST` | `/auth/refresh` | JWT | Perbarui token |
| `POST` | `/auth/logout` | JWT | Logout & invalidasi token |

### Master Data

| Method | Endpoint | Role | Keterangan |
|---|---|---|---|
| `GET` | `/categories` | — | Daftar kategori |
| `POST` | `/categories` | admin | Tambah kategori |
| `PUT` | `/categories/{id}` | admin | Update kategori |
| `DELETE` | `/categories/{id}` | admin | Hapus kategori |
| `GET` | `/suppliers` | — | Daftar supplier |
| `POST/PUT/DELETE` | `/suppliers/{id}` | admin | CRUD supplier |
| `GET` | `/items` | — | Daftar barang |
| `POST/PUT/DELETE` | `/items/{id}` | admin | CRUD barang |

### Transaksi Stok

| Method | Endpoint | Role | Keterangan |
|---|---|---|---|
| `GET` | `/transactions` | — | Daftar transaksi |
| `POST` | `/transactions/in` | — | Catat barang masuk |
| `POST` | `/transactions/out` | — | Catat barang keluar |
| `PATCH` | `/transactions/{id}/approve` | admin | Setujui transaksi |
| `PATCH` | `/transactions/{id}/reject` | admin | Tolak transaksi |
| `DELETE` | `/transactions/{id}` | admin | Hapus transaksi |

### Manajemen User (Admin Only)

| Method | Endpoint | Keterangan |
|---|---|---|
| `GET` | `/users` | Daftar user |
| `POST` | `/users` | Buat user baru |
| `PUT` | `/users/{id}` | Update user |
| `DELETE` | `/users/{id}` | Hapus user |
| `PATCH` | `/users/{id}/toggle-active` | Aktifkan/nonaktifkan |
| `PATCH` | `/users/{id}/reset-password` | Reset password |

> Dokumentasi lengkap beserta contoh cURL dan token generator tersedia di halaman `/admin/api-settings` setelah login sebagai admin.

---

## Alur Transaksi Stok

```
Staff catat barang masuk/keluar
        ↓
  Status: PENDING
        ↓
Admin review di Dashboard / halaman Transaksi
        ↓
  ┌─────────────┬──────────────┐
  ↓             ↓              ↓
APPROVE       REJECT        (biarkan)
  ↓
Stok barang otomatis diperbarui
```

---

## Konfigurasi JWT

| Parameter | Nilai |
|---|---|
| Algoritma | RS256 |
| Token TTL | 60 menit |
| Refresh TTL | 2 minggu |
| Kunci | `storage/jwt/private.pem` & `storage/jwt/public.pem` |

---

## Development

### Menjalankan tes

```bash
php artisan test
# atau spesifik:
php artisan test --filter=NamaTest
```

### Format kode PHP

```bash
vendor/bin/pint
```

### Perintah Artisan berguna

```bash
php artisan route:list --except-vendor   # Lihat semua route
php artisan tinker                        # REPL interaktif
php artisan migrate:fresh --seed         # Reset & seed ulang database
```

---

## Lisensi

Proyek ini dibuat untuk keperluan Praktik Berbasis Lahan (PBL) dan bersifat non-komersial.
