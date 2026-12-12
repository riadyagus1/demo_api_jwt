# Panduan Deploy PBL Inventory ke VPS

Panduan ini menggunakan **Ubuntu 24.04 LTS** dengan stack:
- PHP 8.4 + PHP-FPM
- Nginx
- MySQL 8
- Node.js 22 (hanya untuk build aset)
- Let's Encrypt / Certbot (SSL)

---

## Daftar Isi

1. [Persiapan VPS](#1-persiapan-vps)
2. [Install PHP 8.4](#2-install-php-84)
3. [Install MySQL 8](#3-install-mysql-8)
4. [Install Node.js 22](#4-install-nodejs-22)
5. [Install Composer](#5-install-composer)
6. [Install Nginx](#6-install-nginx)
7. [Deploy Aplikasi](#7-deploy-aplikasi)
8. [Konfigurasi Nginx](#8-konfigurasi-nginx)
9. [SSL dengan Let's Encrypt](#9-ssl-dengan-lets-encrypt)
10. [Queue Worker](#10-queue-worker)
11. [Cron Job](#11-cron-job)
12. [Perintah Maintenance](#12-perintah-maintenance)
13. [Update Aplikasi](#13-update-aplikasi)
14. [Troubleshooting](#14-troubleshooting)

---

## 1. Persiapan VPS

Login sebagai root lalu buat user baru untuk keamanan:

```bash
# Update sistem
apt update && apt upgrade -y

# Buat user deploy (ganti "deploy" sesuai preferensi)
adduser deploy
usermod -aG sudo deploy

# (Opsional) Copy SSH key agar bisa login tanpa password
rsync --archive --chown=deploy:deploy ~/.ssh /home/deploy
```

Lanjutkan semua langkah berikutnya sebagai user `deploy` atau dengan `sudo`.

---

## 2. Install PHP 8.4

Ubuntu 24.04 belum menyertakan PHP 8.4 di repo default. Gunakan PPA dari Ondřej Surý:

```bash
sudo apt install -y software-properties-common
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update

sudo apt install -y \
  php8.4 \
  php8.4-fpm \
  php8.4-cli \
  php8.4-mysql \
  php8.4-mbstring \
  php8.4-xml \
  php8.4-curl \
  php8.4-zip \
  php8.4-bcmath \
  php8.4-intl \
  php8.4-tokenizer \
  php8.4-ctype \
  php8.4-fileinfo \
  php8.4-openssl
```

Verifikasi:

```bash
php8.4 -v
# PHP 8.4.x (cli) ...
```

### Konfigurasi PHP-FPM

```bash
sudo nano /etc/php/8.4/fpm/php.ini
```

Sesuaikan nilai berikut:

```ini
upload_max_filesize = 20M
post_max_size = 25M
memory_limit = 256M
max_execution_time = 60
opcache.enable = 1
opcache.memory_consumption = 128
opcache.max_accelerated_files = 10000
opcache.revalidate_freq = 60
```

Restart PHP-FPM:

```bash
sudo systemctl restart php8.4-fpm
sudo systemctl enable php8.4-fpm
```

---

## 3. Install MySQL 8

```bash
sudo apt install -y mysql-server
sudo systemctl start mysql
sudo systemctl enable mysql

# Jalankan wizard keamanan
sudo mysql_secure_installation
```

Buat database dan user untuk aplikasi:

```bash
sudo mysql -u root -p
```

```sql
CREATE DATABASE pbl_inventory CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'pbl_user'@'localhost' IDENTIFIED BY 'ganti_password_kuat';
GRANT ALL PRIVILEGES ON pbl_inventory.* TO 'pbl_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

> **Penting:** Gunakan password yang kuat. Simpan di tempat aman — akan dipakai di `.env`.

---

## 4. Install Node.js 22

Node.js hanya dibutuhkan untuk build aset frontend satu kali di server.

```bash
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs

node -v   # v22.x.x
npm -v    # 10.x.x
```

---

## 5. Install Composer

```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
composer --version
```

---

## 6. Install Nginx

```bash
sudo apt install -y nginx
sudo systemctl start nginx
sudo systemctl enable nginx
```

---

## 7. Deploy Aplikasi

### 7.1 Clone repositori

```bash
# Direktori web — sesuaikan dengan domain Anda
sudo mkdir -p /var/www/pbl-inventory
sudo chown deploy:deploy /var/www/pbl-inventory

cd /var/www/pbl-inventory
git clone <URL-repositori> .
```

### 7.2 Install dependensi PHP

```bash
composer install --no-dev --optimize-autoloader
```

### 7.3 Konfigurasi environment

```bash
cp .env.example .env
nano .env
```

Isi variabel berikut:

```env
APP_NAME="PBL Inventory"
APP_ENV=production
APP_KEY=                     # akan di-generate di langkah berikut
APP_DEBUG=false
APP_URL=https://nama-domain.com

LOG_CHANNEL=stack
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pbl_inventory
DB_USERNAME=pbl_user
DB_PASSWORD=ganti_password_kuat

QUEUE_CONNECTION=database
CACHE_STORE=database

JWT_ALGO=RS256
```

Generate application key:

```bash
php artisan key:generate
```

### 7.4 Generate kunci JWT (RS256)

```bash
php artisan jwt:generate-keys
```

Perintah ini membuat:
- `storage/jwt/private.pem`
- `storage/jwt/public.pem`

> File kunci **jangan pernah** di-commit ke git. Pastikan `storage/jwt/` sudah ada di `.gitignore`.

### 7.5 Migrasi database

```bash
php artisan migrate --force

# Seed data awal (jalankan hanya sekali)
php artisan db:seed --force
```

> Seeder membuat akun admin: `admin@inventory.test` / `password`. **Ganti password segera setelah login pertama.**

### 7.6 Build aset frontend

```bash
npm install
npm run build
```

### 7.7 Atur permission file

```bash
# Kepemilikan
sudo chown -R deploy:www-data /var/www/pbl-inventory

# Permission direktori dan file
sudo find /var/www/pbl-inventory -type d -exec chmod 755 {} \;
sudo find /var/www/pbl-inventory -type f -exec chmod 644 {} \;

# Storage & cache harus writable oleh web server
sudo chmod -R 775 /var/www/pbl-inventory/storage
sudo chmod -R 775 /var/www/pbl-inventory/bootstrap/cache

# Kunci JWT: private key hanya bisa dibaca owner
sudo chmod 640 /var/www/pbl-inventory/storage/jwt/private.pem
sudo chmod 644 /var/www/pbl-inventory/storage/jwt/public.pem
```

### 7.8 Optimize untuk production

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

---

## 8. Konfigurasi Nginx

```bash
sudo nano /etc/nginx/sites-available/pbl-inventory
```

Isi dengan konfigurasi berikut (ganti `nama-domain.com`):

```nginx
server {
    listen 80;
    listen [::]:80;

    server_name nama-domain.com www.nama-domain.com;

    # Aktifkan redirect ini setelah SSL terpasang (langkah 9)
    # return 301 https://$host$request_uri;

    root /var/www/pbl-inventory/public;
    index index.php;

    charset utf-8;

    # Gzip compression
    gzip on;
    gzip_types text/plain text/css application/json application/javascript
               text/xml application/xml application/xml+rss text/javascript;
    gzip_min_length 256;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    add_header X-XSS-Protection "1; mode=block";
    add_header Referrer-Policy "strict-origin-when-cross-origin";

    # Logging
    access_log /var/log/nginx/pbl-inventory.access.log;
    error_log  /var/log/nginx/pbl-inventory.error.log;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Aset frontend — cache panjang karena Vite pakai hashed filename
    location ~* \.(css|js|woff2?|ttf|eot|svg|png|jpg|jpeg|gif|ico|webp|avif)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        access_log off;
    }

    location = /favicon.ico { log_not_found off; access_log off; }
    location = /robots.txt  { log_not_found off; access_log off; }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 60;
    }

    # Blokir akses ke file sensitif
    location ~ /\.(env|git|htaccess) {
        deny all;
    }

    location ~ ^/(storage/jwt|bootstrap/cache|vendor)/ {
        deny all;
    }
}
```

Aktifkan dan reload Nginx:

```bash
sudo ln -s /etc/nginx/sites-available/pbl-inventory /etc/nginx/sites-enabled/
sudo nginx -t          # harus menampilkan "syntax is ok"
sudo systemctl reload nginx
```

---

## 9. SSL dengan Let's Encrypt

```bash
sudo apt install -y certbot python3-certbot-nginx

sudo certbot --nginx -d nama-domain.com -d www.nama-domain.com
```

Certbot akan otomatis mengubah konfigurasi Nginx dan mengaktifkan redirect HTTPS.

Verifikasi renewal otomatis:

```bash
sudo certbot renew --dry-run
```

Setelah SSL aktif, uncomment baris redirect di konfigurasi Nginx:

```bash
sudo nano /etc/nginx/sites-available/pbl-inventory
# Hapus tanda # dari baris: return 301 https://$host$request_uri;
sudo systemctl reload nginx
```

---

## 10. Queue Worker

Aplikasi menggunakan `QUEUE_CONNECTION=database`. Worker diperlukan untuk memproses job background.

Buat service systemd:

```bash
sudo nano /etc/systemd/system/pbl-inventory-worker.service
```

```ini
[Unit]
Description=PBL Inventory Queue Worker
After=network.target

[Service]
User=deploy
Group=www-data
WorkingDirectory=/var/www/pbl-inventory
ExecStart=/usr/bin/php8.4 artisan queue:work database --sleep=3 --tries=3 --max-time=3600
Restart=on-failure
RestartSec=5s
StandardOutput=append:/var/log/pbl-inventory-worker.log
StandardError=append:/var/log/pbl-inventory-worker.log

[Install]
WantedBy=multi-user.target
```

Aktifkan dan jalankan:

```bash
sudo systemctl daemon-reload
sudo systemctl enable pbl-inventory-worker
sudo systemctl start pbl-inventory-worker
sudo systemctl status pbl-inventory-worker
```

---

## 11. Cron Job

Laravel scheduler memerlukan cron job yang berjalan setiap menit:

```bash
crontab -e -u deploy
```

Tambahkan baris:

```cron
* * * * * cd /var/www/pbl-inventory && php8.4 artisan schedule:run >> /dev/null 2>&1
```

---

## 12. Perintah Maintenance

### Mode maintenance

```bash
# Aktifkan — site tampilkan halaman 503
php artisan down --retry=60

# Nonaktifkan
php artisan up
```

### Bersihkan cache

```bash
php artisan optimize:clear   # bersihkan semua cache sekaligus
```

### Cache ulang

```bash
php artisan optimize         # config + route + view sekaligus
```

### Lihat log

```bash
# Log Laravel
tail -f /var/www/pbl-inventory/storage/logs/laravel.log

# Log Nginx
tail -f /var/log/nginx/pbl-inventory.error.log

# Log queue worker
tail -f /var/log/pbl-inventory-worker.log
```

---

## 13. Update Aplikasi

Jalankan langkah berikut setiap kali ada perubahan kode:

```bash
cd /var/www/pbl-inventory

# 1. Aktifkan maintenance mode
php artisan down

# 2. Pull perubahan terbaru
git pull origin main

# 3. Update dependensi PHP (jika composer.json berubah)
composer install --no-dev --optimize-autoloader

# 4. Update & build frontend (jika ada perubahan JS/CSS)
npm install
npm run build

# 5. Jalankan migrasi baru (jika ada)
php artisan migrate --force

# 6. Rebuild cache
php artisan optimize

# 7. Restart queue worker
sudo systemctl restart pbl-inventory-worker

# 8. Nonaktifkan maintenance mode
php artisan up
```

---

## 14. Troubleshooting

### Error 500 / halaman putih

```bash
# Lihat log error terbaru
tail -50 /var/www/pbl-inventory/storage/logs/laravel.log

# Pastikan APP_DEBUG=false di .env production
# Cek permission storage
ls -la /var/www/pbl-inventory/storage
```

### Error 502 Bad Gateway

```bash
# PHP-FPM mungkin tidak berjalan
sudo systemctl status php8.4-fpm
sudo systemctl restart php8.4-fpm

# Cek log Nginx
tail -20 /var/log/nginx/pbl-inventory.error.log
```

### JWT: "Could not load private key"

```bash
# Pastikan file kunci ada
ls -la /var/www/pbl-inventory/storage/jwt/

# Jika belum ada, generate ulang
php artisan jwt:generate-keys

# Perbaiki permission
chmod 640 /var/www/pbl-inventory/storage/jwt/private.pem
chmod 644 /var/www/pbl-inventory/storage/jwt/public.pem
chown deploy:www-data /var/www/pbl-inventory/storage/jwt/*.pem
```

### Database: "Connection refused"

```bash
# Pastikan MySQL berjalan
sudo systemctl status mysql

# Verifikasi kredensial dari .env
mysql -u pbl_user -p pbl_inventory
```

### Permission denied pada storage

```bash
sudo chown -R deploy:www-data /var/www/pbl-inventory/storage
sudo chmod -R 775 /var/www/pbl-inventory/storage
sudo chmod -R 775 /var/www/pbl-inventory/bootstrap/cache
```

### Cache lama setelah update

```bash
php artisan optimize:clear
php artisan optimize
```

---

## Ringkasan Port & Service

| Service | Port / Socket | Keterangan |
|---|---|---|
| Nginx | 80, 443 | Web server |
| PHP-FPM | `/var/run/php/php8.4-fpm.sock` | FastCGI processor |
| MySQL | 3306 (lokal) | Database — jangan expose ke publik |
| SSH | 22 | Akses remote |

### Firewall (UFW)

```bash
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw enable
sudo ufw status
```
