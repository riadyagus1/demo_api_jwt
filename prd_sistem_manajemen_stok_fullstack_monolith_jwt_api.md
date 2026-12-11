# Product Requirements Document (PRD): Sistem Manajemen Stok (Inventory System)

## 1. Ringkasan Eksekutif & Arsitektur Teknis

Aplikasi ini adalah sistem manajemen inventaris barang pada **satu lokasi gudang** (*single-warehouse*) yang dibangun dengan arsitektur **Fullstack Monolith** menggunakan **Laravel 13**. 

Meskipun berjalan dalam satu aplikasi monolith, lapisan antarmuka (*Frontend*) dan logika bisnis (*Backend*) dipisahkan secara bersih (*API-first Monolith*):
* **Backend:** Laravel 13 RESTful API (`/api/v1/*`) dengan autentikasi **JWT**.
* **Frontend:** Laravel Blade + **Tailwind CSS** + **Alpine.js** (atau Axios/Fetch API) yang merender tampilan UI dan berinteraksi secara asinkron dengan endpoint API menggunakan token JWT.
* **Database:** MySQL (menggunakan *Soft Deletes* pada seluruh tabel utama).
* **Autentikasi & Kriptografi:** `php-open-source-saver/jwt-auth` dengan algoritma asimetris **RS256** (RSA Signature with SHA-256) menggunakan pasangan kunci RSA 4096-bit serta mekanisme *Refresh Token Rotation* & *Token Blacklisting*.

---

## 2. Peran Pengguna & Matriks Hak Akses (RBAC)

| Modul / Fitur | Admin | Staff | Keterangan | 
| ----- | ----- | ----- | ----- | 
| **Autentikasi** (Login, Refresh, Logout, Profile) | ✅ | ✅ | Menggunakan JWT Bearer Token | 
| **Manajemen User** (CRUD Akun Staff/Admin) | ✅ | ❌ | Hanya Admin (Menu disembunyikan bagi Staff) | 
| **Master Kategori** (CRUD) | ✅ | 👁️ (Read) | Staff hanya melihat daftar untuk referensi | 
| **Master Supplier** (CRUD) | ✅ | 👁️ (Read) | Staff hanya melihat daftar untuk transaksi masuk | 
| **Master Barang / Item** (CRUD) | ✅ | 👁️ (Read) | Staff hanya melihat daftar & jumlah stok terkini | 
| **Input Transaksi (Stock In / Stock Out)** | ✅ | ✅ | Input oleh Staff berstatus `pending`; input Admin langsung `approved` | 
| **Approval Transaksi** (Approve / Reject) | ✅ | ❌ | Stok bertambah/berkurang **hanya setelah** berstatus `approved` | 
| **Riwayat Transaksi & Laporan Stok** | ✅ | ✅ | Staff dapat melihat riwayat transaksi dan stok terkini | 

---

## 3. Alur Bisnis Utama (Core Business Logic)

### A. Alur Barang Masuk (Stock In)

1. Pengguna memilih barang, supplier, kuantitas (`qty > 0`), tanggal transaksi, dan keterangan opsional.
2. Jika diinput oleh **Staff**: status transaksi tersimpan sebagai `pending`. Nilai `current_stock` pada tabel `items` **belum berubah**.
3. **Admin** meninjau transaksi `pending`:
   * **Approve:** Status berubah menjadi `approved`, sistem mencatat `approved_by` dan `approved_at`, lalu mengeksekusi penambahan `current_stock = current_stock + qty` di dalam satu *Database Transaction* (`DB::transaction`).
   * **Reject:** Status berubah menjadi `rejected` (wajib menyertakan alasan penolakan), `current_stock` tetap tidak berubah.
4. Jika diinput langsung oleh **Admin**: status otomatis `approved` dan stok langsung bertambah.

### B. Alur Barang Keluar (Stock Out)

1. Pengguna memilih barang, kuantitas (`qty > 0`), tanggal transaksi, dan catatan keterangan (`notes`).
2. **Validasi Stok:** Sistem memeriksa apakah `qty <= current_stock`. Jika melebihi stok tersedia, API menolak dengan HTTP `422 Unprocessable Entity`.
3. Jika diinput oleh **Staff**: status tersimpan sebagai `pending`.
4. **Saat Admin melakukan Approve:** Sistem wajib melakukan **validasi ulang** ketersediaan stok menggunakan *pessimistic locking* (`lockForUpdate()`) untuk mencegah *race condition* (misalnya dua transaksi keluar disetujui bersamaan sehingga stok menjadi minus). Jika stok masih mencukupi, status menjadi `approved` dan `current_stock = current_stock - qty`.

---

## 4. Spesifikasi Frontend (Monolith UI/UX)

Frontend dirender melalui *Web Routes* (`routes/web.php`) sebagai kerangka halaman (*shell*), sementara seluruh data tabel, formulir, dan aksi tombol dieksekusi secara dinamis memanggil endpoint `/api/v1/*` menggunakan Axios/Fetch.

### A. Struktur Halaman & Navigasi

1. **Halaman Login (`/login`)**
   * Form input `email` dan `password`.
   * Mengirim request ke `POST /api/v1/auth/login`.
   * Menyimpan `access_token` dan data profil (`name`, `role`) untuk otorisasi navigasi UI.
2. **Dashboard Utama (`/dashboard`)**
   * **Kartu Ringkasan (Summary Cards):** Total Jenis Barang, Total Stok Fisik Keseluruhan, Total Transaksi Masuk Bulan Ini, Total Transaksi Keluar Bulan Ini.
   * **Widget Antrean Approval (Khusus Admin):** Menampilkan daftar transaksi berstatus `pending` yang membutuhkan persetujuan cepat dengan tombol aksi langsung (*Approve* / *Reject*).
   * **Tabel Aktivitas Terbaru:** 10 transaksi terakhir beserta badge status (`Pending` kuning, `Approved` hijau, `Rejected` merah).
3. **Halaman Master Barang (`/items`)**
   * Tabel daftar barang dengan fitur pencarian (*live search* berdasarkan SKU/Nama) dan filter Kategori.
   * Menampilkan kolom: SKU, Nama Barang, Kategori, Satuan, dan Stok Saat Ini (`current_stock`).
   * **Aksi Admin:** Tombol `+ Tambah Barang`, `Edit`, dan `Hapus` (menggunakan modal dialog).
   * **Aksi Staff:** Tombol CRUD disembunyikan (*read-only*).
4. **Halaman Master Kategori (`/categories`) & Supplier (`/suppliers`)**
   * Layout tabel standar dengan modal tambah/edit data.
   * **Admin:** Akses penuh CRUD. **Staff:** Hanya dapat melihat daftar data (*read-only*).
5. **Halaman Transaksi Stok (`/transactions`)**
   * **Tab / Filter Status:** Semua, Menunggu Approval (`pending`), Disetujui (`approved`), Ditolak (`rejected`).
   * **Filter Tipe & Tanggal:** Filter berdasarkan `Stock In` / `Stock Out` serta rentang tanggal (`start_date` - `end_date`).
   * **Tombol Aksi Utama (Admin & Staff):**
     * `+ Catat Barang Masuk` (Membuka modal/form input `Stock In`).
     * `+ Catat Barang Keluar` (Membuka modal/form input `Stock Out` dengan indikator sisa stok barang yang dipilih secara *real-time*).
   * **Tombol Verifikasi (Khusus Admin pada baris berstatus `pending`):**
     * Tombol `Approve` (dengan dialog konfirmasi).
     * Tombol `Reject` (membuka modal wajib isi `rejection_reason`).
   * **Detail Transaksi:** Modal detail yang menampilkan informasi lengkap termasuk siapa yang menginput, siapa yang menyetujui/menolak, waktu approval, dan alasan penolakan (jika ada).
6. **Halaman Manajemen User (`/users`) — *Khusus Admin***
   * Tabel daftar pengguna sistem (`name`, `email`, `role`, `is_active`).
   * Form modal tambah user baru, ubah role (`Admin`/`Staff`), reset password, serta *toggle* status aktif/nonaktif akun.

### B. Manajemen Token JWT di Sisi Frontend (Monolith Client)

* **Penyimpanan Token:** Karena berjalan dalam satu domain (*same-origin* Monolith), token dapat disimpan di dalam `HttpOnly; Secure; SameSite=Strict` Cookie (melalui endpoint pembantu atau *interceptor*) atau di dalam memori aplikasi (Alpine.js store / `sessionStorage`) untuk disematkan pada header `Authorization: Bearer <token>`.
* **Axios / Fetch Interceptor:**
  * Otomatis menyisipkan header `Authorization: Bearer <access_token>` dan `Accept: application/json` pada setiap panggilan API.
  * Jika server merespons `401 Unauthorized` (token kedaluwarsa), interceptor secara otomatis memanggil `POST /api/v1/auth/refresh` di latar belakang untuk mendapatkan token baru dan mengulang request yang gagal tanpa memutus aktivitas pengguna.
  * Jika *refresh token* juga kedaluwarsa, pengguna otomatis diarahkan kembali ke halaman `/login`.
* **Proteksi Tampilan Berbasis Role:**
  * Elemen UI seperti menu *Manajemen User* dan tombol *Approve/Reject* dirender secara kondisional berdasarkan klaim `role` pada profil pengguna, sementara validasi keamanan tetap ditegakkan secara ketat di sisi Backend Middleware.

---

## 5. Desain Skema Database (MySQL)

Seluruh tabel menggunakan kolom `deleted_at` (`SoftDeletes`) agar penghapusan data master tidak merusak integritas historis transaksi.

### 1. `users`
* `id` — `BIGINT`, PK, Auto Increment
* `name` — `VARCHAR(100)`
* `email` — `VARCHAR(150)`, Unique
* `password` — `VARCHAR(255)` (hashed dengan Argon2id)
* `role` — `ENUM('admin', 'staff')`, default `'staff'`
* `is_active` — `BOOLEAN`, default `true`
* `created_at`, `updated_at`, `deleted_at` — `TIMESTAMP`, Nullable

### 2. `categories`
* `id` — `BIGINT`, PK, Auto Increment
* `name` — `VARCHAR(100)`, Unique
* `description` — `TEXT`, Nullable
* `created_at`, `updated_at`, `deleted_at` — `TIMESTAMP`, Nullable

### 3. `suppliers`
* `id` — `BIGINT`, PK, Auto Increment
* `name` — `VARCHAR(150)`
* `phone` — `VARCHAR(30)`, Nullable
* `address` — `TEXT`, Nullable
* `created_at`, `updated_at`, `deleted_at` — `TIMESTAMP`, Nullable

### 4. `items`
* `id` — `BIGINT`, PK, Auto Increment
* `category_id` — `BIGINT`, FK -> `categories.id`
* `sku` — `VARCHAR(50)`, Unique
* `name` — `VARCHAR(150)`
* `unit` — `VARCHAR(30)` (contoh: `pcs`, `box`, `unit`, `kg`)
* `current_stock` — `INT UNSIGNED`, default `0`
* `description` — `TEXT`, Nullable
* `created_at`, `updated_at`, `deleted_at` — `TIMESTAMP`, Nullable

### 5. `stock_transactions`
* `id` — `BIGINT`, PK, Auto Increment
* `reference_code` — `VARCHAR(50)`, Unique (contoh: `TRX-IN-20261210-0001`)
* `item_id` — `BIGINT`, FK -> `items.id`
* `supplier_id` — `BIGINT`, FK -> `suppliers.id`, Nullable (wajib diisi jika `type = 'in'`, null jika `type = 'out'`)
* `user_id` — `BIGINT`, FK -> `users.id` (pembuat transaksi)
* `approved_by` — `BIGINT`, FK -> `users.id`, Nullable
* `type` — `ENUM('in', 'out')`
* `quantity` — `INT UNSIGNED`
* `status` — `ENUM('pending', 'approved', 'rejected')`, default `'pending'`
* `notes` — `TEXT`, Nullable (keterangan transaksi)
* `rejection_reason` — `TEXT`, Nullable (diisi Admin jika status `rejected`)
* `transaction_date` — `DATE`
* `approved_at` — `TIMESTAMP`, Nullable
* `created_at`, `updated_at`, `deleted_at` — `TIMESTAMP`, Nullable

---

## 6. Spesifikasi Keamanan & JWT (Cryptographic Standards)

1. **Algoritma Penandatanganan Asimetris (RS256):**
   * Menggunakan pasangan kunci RSA 4096-bit (`private.pem` untuk menandatangani token di server auth, `public.pem` untuk memverifikasi signature). Menghindari kelemahan *symmetric key confusion* yang sering terjadi pada HS256 jika *secret key* terlalu pendek atau bocor.
2. **Siklus Hidup Token (Token Lifecycle):**
   * **Access Token TTL:** 15–30 menit (berisi klaim `sub`, `role`, `iat`, `exp`, `jti`).
   * **Refresh Token TTL:** 7 hari, disertai *blacklist* otomatis (disimpan di Redis atau tabel database cache) saat `logout` atau saat token di-refresh untuk mencegah *replay attack*.
3. **Middleware Otorisasi:**
   * `auth:api` untuk memvalidasi signature dan masa berlaku JWT pada seluruh route `/api/v1/*`.
   * `role:admin` untuk membatasi akses endpoint Master Data, Manajemen User, dan Approval.
4. **Rate Limiting & Password Hashing:**
   * Hashing password menggunakan `PASSWORD_ARGON2ID` di `config/hashing.php`.
   * Pembatasan percobaan login (`throttle:5,1`) pada endpoint `/api/v1/auth/login`.

---

## 7. Spesifikasi Endpoint REST API

Semua endpoint menggunakan prefix `/api/v1` dan mengembalikan respons JSON terstandar (`success`, `message`, `data`, `errors`).

### A. Autentikasi (`/api/v1/auth`)
* `POST /login` — Login dengan email & password, mengembalikan `access_token`, `token_type`, `expires_in`, dan profil user.
* `POST /refresh` — Memperbarui JWT yang hampir kedaluwarsa dan mem-blacklist token lama.
* `POST /logout` — Menginvalidasi token aktif saat ini.
* `GET /me` — Mengambil data user yang sedang login.

### B. Manajemen User (`/api/v1/users`) — *Admin Only*
* `GET /users` — Daftar user (mendukung filter `role`, `is_active`, dan pagination).
* `POST /users` — Membuat akun baru (`admin` atau `staff`).
* `GET /users/{id}` — Detail user.
* `PUT /users/{id}` — Update data/role/status aktif user.
* `DELETE /users/{id}` — Soft delete user.

### C. Master Data — *Read: All Authenticated, Write: Admin Only*
* **Kategori (`/api/v1/categories`):** `GET`, `POST`, `GET /{id}`, `PUT /{id}`, `DELETE /{id}`
* **Supplier (`/api/v1/suppliers`):** `GET`, `POST`, `GET /{id}`, `PUT /{id}`, `DELETE /{id}`
* **Barang (`/api/v1/items`):** `GET` (pencarian by SKU/nama/kategori), `POST`, `GET /{id}`, `PUT /{id}`, `DELETE /{id}` *(Catatan: kolom `current_stock` tidak dapat diubah langsung via `PUT /items/{id}`, hanya berubah melalui transaksi)*.

### D. Transaksi Stok & Approval (`/api/v1/transactions`)
* `GET /transactions` — Daftar riwayat transaksi (filter by `type`, `status`, `item_id`, rentang tanggal).
* `GET /transactions/{id}` — Detail transaksi beserta relasi barang, supplier, pembuat, dan penyetuju.
* `POST /transactions/in` — Mencatat Barang Masuk (wajib `item_id`, `supplier_id`, `quantity`, `transaction_date`, opsional `notes`).
* `POST /transactions/out` — Mencatat Barang Keluar (wajib `item_id`, `quantity`, `transaction_date`, `notes`).
* `PATCH /transactions/{id}/approve` — *(Admin Only)* Menyetujui transaksi `pending` dan memperbarui stok secara atomik.
* `PATCH /transactions/{id}/reject` — *(Admin Only)* Menolak transaksi `pending` dengan body `rejection_reason`.
* `DELETE /transactions/{id}` — *(Admin Only)* Soft delete hanya diizinkan untuk transaksi yang masih berstatus `pending` atau `rejected`.

---

## 8. Standar Format Respons JSON

### Sukses (HTTP 200 / 201)

```json
{
  "success": true,
  "message": "Transaksi barang keluar berhasil dicatat dan menunggu persetujuan Admin.",
  "data": {
    "id": 14,
    "reference_code": "TRX-OUT-20261210-0014",
    "type": "out",
    "quantity": 5,
    "status": "pending",
    "notes": "Pengambilan komponen untuk perbaikan lab"
  }
}
```

### Error Validasi / Stok Tidak Cukup (HTTP 422)

```json
{
  "success": false,
  "message": "Validasi gagal.",
  "errors": {
    "quantity": [
      "Jumlah barang keluar (15) melebihi stok tersedia saat ini (10)."
    ]
  }
}
```