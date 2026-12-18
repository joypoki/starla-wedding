# Panduan Deployment, Konfigurasi Produksi, dan Backup/Restore STARLA Wedding Organizer

## 1. Spesifikasi Kebutuhan Server & Framework
- **Framework**: Laravel 13 (`v13.45.0`)
- **PHP**: `>= 8.3` (teruji pada `PHP 8.3.16`)
- **Ekstensi PHP Wajib**: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd` (**wajib untuk re-encoding aman seluruh unggahan gambar**), `hash`, `mbstring`, `openssl`, `pdo`, `pdo_mysql`, `session`, `tokenizer`, `xml`, `zip`
- **Database**: MySQL 8.0+ / MariaDB 10.6+
- **Node.js / Vite**: Diperlukan saat build aset frontend (`npm ci && npm run build`)

---

## 2. Konfigurasi Target Produksi (`.env` pada Hosting)
Jangan pernah menyalin `.env` development ke server produksi. Gunakan `.env.example` sebagai templat dan sesuaikan nilai produksi secara langsung di server:

```dotenv
APP_NAME="STARLA Wedding Organizer"
APP_ENV=production
APP_KEY=<hasil php artisan key:generate>
APP_DEBUG=false
APP_URL=https://domain-anda
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FALLBACK_LOCALE=id

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=<host-db-internal>
DB_PORT=3306
DB_DATABASE=<nama-db-produksi>
DB_USERNAME=<user-db-hak-minimum>
DB_PASSWORD=<password-kuat>

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

QUEUE_CONNECTION=database
CACHE_STORE=database
FILESYSTEM_DISK=local

# Jika memakai Cloudflare / Load Balancer SSL termination:
# TRUSTED_PROXIES=*
```

> **Catatan**: Atur akun **Super Admin** dan informasi rekening bank melalui variabel `SUPER_ADMIN_*` serta `PAYMENT_BANK_NAME`, `PAYMENT_ACCOUNT_NUMBER`, `PAYMENT_ACCOUNT_HOLDER` pada `.env` server sebelum menjalankan seeder pertama kali.

---

## 3. Keamanan Webroot & Storage
1. Arahkan *DocumentRoot* web server (Nginx / Apache) **hanya ke folder `public/`**, bukan root proyek.
2. Pastikan `.env`, `storage/`, `vendor/`, dan `database/` berada di luar akses web publik.
3. Buat symlink storage publik:
   ```bash
   php artisan storage:link
   ```
4. Folder `storage/app/payment-proofs` berada pada disk `local` (`storage/app`) dan hanya dilayani melalui controller berotorisasi (`payments.proof`). Tidak ada URL publik permanen.
5. Pastikan izin folder writable minimal (`storage/` dan `bootstrap/cache/` dapat ditulis oleh user PHP-FPM/web server, bukan `777`).

---

## 4. Langkah Deployment ke Hosting
1. Unggah kode aplikasi ke server (tanpa `.env` lokal).
2. Install dependency produksi tanpa paket dev:
   ```bash
   composer install --no-dev --optimize-autoloader --no-interaction
   ```
3. Build aset produksi:
   ```bash
   npm ci && npm run build
   ```
4. Buat `.env` produksi, generate key (jika belum ada):
   ```bash
   php artisan key:generate --force
   ```
5. Jalankan migrasi & seeder dasar (role & Super Admin):
   ```bash
   php artisan migrate --force
   php artisan db:seed --force
   php artisan storage:link
   ```
6. Aktifkan cache konfigurasi produksi:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan event:cache
   ```
7. Siapkan **Queue Worker** (Supervisor) & **Scheduler** (Cron `* * * * * php /path/to/starla/artisan schedule:run >> /dev/null 2>&1`):
   ```bash
   php artisan queue:work --sleep=3 --tries=3 --max-time=3600
   ```

---

## 5. Prosedur Backup & Restore Terisolasi

### A. Prosedur Backup (Simpan di luar webroot / penyimpanan terpisah)
1. **Database** (tanpa memblokir transaksi):
   ```bash
   mysqldump --defaults-extra-file=/path/aman/my.cnf --single-transaction --routines --triggers starla_wedding > /path/backup/db_$(date +%F).sql
   ```
2. **Media Publik** (`storage/app/public`):
   Kompres seluruh direktori `storage/app/public/` (`packages`, `services`, `vendors`, `portfolios`).
3. **Bukti Pembayaran Privat** (`storage/app/payment-proofs`):
   Kompres seluruh direktori `storage/app/payment-proofs/` dan simpan dengan akses terbatas (izin owner-only).
4. **Konfigurasi**: Simpan salinan `.env` produksi secara terenkripsi di brankas rahasia / password manager terpisah (bukan di arsip bersama kode).

### B. Prosedur Restore (Uji selalu di lingkungan terpisah sebelum produksi)
1. Siapkan database target kosong:
   ```sql
   CREATE DATABASE starla_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. Impor dump SQL:
   ```bash
   mysql --defaults-extra-file=/path/aman/my.cnf starla_restore < /path/backup/db_YYYY-MM-DD.sql
   ```
3. Ekstrak kembali direktori `storage/app/public` dan `storage/app/payment-proofs` sesuai struktur aslinya, lalu jalankan `php artisan storage:link`.
4. Verifikasi jumlah tabel (`SHOW TABLES`), constraint foreign key, baris transaksi inti (`bookings`, `invoices`, `payments`, `events`), serta buka file media & bukti pembayaran melalui endpoint berotorisasi.

---

## 6. Checklist Pengujian Browser Manual (Pra-Go-Live)
Lakukan inspeksi langsung di browser pada ukuran layar **Desktop (1366px)**, **Laptop (1280px)**, **Tablet (768px)**, dan **Smartphone (390px)** untuk memastikan:
- [ ] Halaman publik: Login, Katalog Vendor Publik (`/catalog/vendors`), Detail Vendor, Galeri Portofolio (`/catalog/portfolios`), Detail Portofolio.
- [ ] Alur Customer: Dashboard, Katalog Paket, Buat Booking, Detail Invoice, Unggah Bukti Pembayaran, Riwayat Pembayaran, Wedding Journey & Cetak Rundown.
- [ ] Alur Wedding Planner: Dashboard, Event Saya, Checklist, Timeline, Rundown, Vendor Event Saya, Laporan Event Saya (pastikan tidak ada menu/akses keuangan).
- [ ] Alur Admin & Super Admin: Dashboard Statistik & Grafik, Filter Periode, Manajemen Pengguna, Paket, Layanan, Verifikasi Booking/Pembayaran, Event, Vendor, Portofolio, Laporan Terpadu, Cetak Laporan & Export CSV.
- [ ] Verifikasi bebas horizontal overflow, seluruh grafik SVG & gambar tampil proporsional, dan pesan error/empty state terbaca jelas.
