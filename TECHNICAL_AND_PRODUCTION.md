# Detail Teknis & Panduan Production — Repository Kampus

Dokumen ini merangkum arsitektur teknis, komponen sistem, serta daftar persiapan dan konfigurasi yang diperlukan untuk menjalankan **Repository Kampus (Laravel 12)** pada lingkungan *production*.

---

## 1. Arsitektur & Komponen Teknis

| Komponen | Implementasi | Keterangan |
| :--- | :--- | :--- |
| **Core & UI** | Laravel 12 (PHP 8.3/8.4), Livewire 4 (`livewire/livewire`), Tailwind CSS v4, Vite 6 | Antarmuka ringan dengan interaksi multi-bab tanpa reload halaman. |
| **Basis Data** | PostgreSQL (Production) / SQLite (Lokal) | Menyimpan metadata karya, pengguna, berkas bab, nomor surat berurutan (`letter_sequences`), sertifikat, pengaturan API & portal. |
| **Otorisasi (RBAC)** | `spatie/laravel-permission` + Laravel Policies | Peran: `mahasiswa`, `dosen`, `petugas_perpus`, `super_admin`. Kebijakan granular per bab pada `SubmissionPolicy`, `DocumentFilePolicy`, dan `CertificatePolicy`. |
| **Integrasi API Kampus** | `App\Services\AcademicApiService` | Autentikasi & pencarian civitas dengan *timeout*, *retry*, cache 24 jam, serta *fallback* snapshot lokal di tabel `users`. |
| **Antrean (Queue)** | Redis + Laravel Horizon (`config/horizon.php`) | Menangani antrean `default` (notifikasi email) dan `media` (`ProcessDocumentFileJob`). |
| **Penyimpanan Privat** | Disk `private` (`config/filesystems.php`) | Seluruh PDF asli, halaman WebP hasil render, dan PDF Surat Keterangan disimpan di luar direktori `public/` (mendukung lokal `storage/app/private` atau MinIO/S3). |
| **Keamanan Upload** | `App\Services\PdfSecurityValidator` | Validasi *magic bytes* (`%PDF-`), deteksi MIME `application/pdf` via `finfo`, batas ukuran (`max_pdf_size_kb`), dan penamaan file UUID acak. |
| **Secure Viewer** | `DocumentRenderingService` + `DocumentViewerController` | Konversi PDF ke WebP via Poppler (`pdftoppm` & `pdfinfo`) + GD, watermark diagonal dinamis via Signed URL berumur 60 detik, serta viewer `<canvas>` anti-cetak/anti-salin. |
| **Surat & QR Code** | `barryvdh/laravel-dompdf` + `simplesoftwareio/simple-qrcode` | Penerbitan otomatis PDF Surat Keterangan ber-QR Code dengan penguncian baris database (`lockForUpdate()`) dan halaman verifikasi publik `/verify/{uuid}`. |
| **Indeksasi Akademik** | Meta tags Google Scholar & `OaiPmhController` | Menyisipkan tag `citation_*` (termasuk `citation_pdf_url` khusus file berstatus `public`) dan endpoint XML OAI-PMH 2.0 di `/oai-pmh`. |
| **Audit Trail & Backup** | `spatie/laravel-activitylog` & `spatie/laravel-backup` | Mencatat perubahan status, perubahan level akses, konfigurasi API, akses dokumen `staff_only`, serta backup harian database & penyimpanan privat. |

---

## 2. Alur Otomatis & Scheduler (`routes/console.php`)

Pastikan Laravel Scheduler berjalan setiap menit di server agar tugas terjadwal berikut dieksekusi:
- `00:05` harian — `repository:release-embargoes` (`ReleaseEmbargoesCommand`): membuka otomatis `access_level` bab menjadi `public` ketika `embargo_until` telah terlewati dan mencatatnya ke `activity_log`.
- `01:00` harian — `backup:clean`: membersihkan arsip backup lama sesuai kebijakan retensi di `config/backup.php`.
- `01:30` harian — `backup:run`: membackup database dan direktori `storage/app/private` ke disk `backups` (atau penyimpanan eksternal).

---

## 3. Persiapan Server Production (Linux VPS 2–4 vCPU, 4 GB RAM)

### 3.1 Kebutuhan PHP & Paket Sistem
- **PHP `8.3` atau `8.4`** dengan ekstensi aktif:
  - `pdo_pgsql` (atau `pdo_mysql` jika memakai MySQL)
  - `gd` (wajib aktif dukungan **WebP** dan **FreeType** untuk pembubuhan watermark)
  - `fileinfo` (validasi MIME & *magic bytes* PDF)
  - `pcntl` & `posix` (wajib untuk **Laravel Horizon**)
  - `mbstring`, `openssl`, `curl`, `xml`, `zip`, `bcmath`
  - `redis` (atau `predis/predis` yang sudah terpasang di `composer.json`)
- **Paket OS**:
  - `poppler-utils` (menyediakan `pdftoppm` dan `pdfinfo`)
  - `postgresql-client` (menyediakan `pg_dump` untuk `spatie/laravel-backup`)
  - `ghostscript` (opsional, untuk kompresi PDF tambahan di latar belakang)

### 3.2 Konfigurasi `.env` Production
Sesuaikan variabel berikut pada `.env` server:
```env
APP_NAME="Repository Kampus"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://repository.uvers.ac.id
APP_LOCALE=id

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=repository_kampus
DB_USERNAME=repo_user
DB_PASSWORD=strong_password

CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379

FILESYSTEM_DISK=local
REPOSITORY_PRIVATE_DISK=private
REPOSITORY_PRIVATE_DRIVER=local
REPOSITORY_MAX_PDF_KB=20480
BACKUP_DISK=backups

PDFTOPPM_BIN=pdftoppm
PDFINFO_BIN=pdfinfo
GHOSTSCRIPT_BIN=gs

MAIL_MAILER=smtp
MAIL_HOST=smtp.kampus.ac.id
MAIL_PORT=587
MAIL_USERNAME=noreply@uvers.ac.id
MAIL_PASSWORD=mail_password
MAIL_FROM_ADDRESS="noreply@uvers.ac.id"
MAIL_FROM_NAME="${APP_NAME}"

ACADEMIC_API_MODE=live
ACADEMIC_API_URL=https://ais.uvers.ac.id/api/v1/integration/repository
ACADEMIC_API_TOKEN=token_rahasia_integrasi
ACADEMIC_API_TIMEOUT=5
```
*(Jika menggunakan **MinIO / S3** untuk penyimpanan privat, ubah `REPOSITORY_PRIVATE_DRIVER=s3` dan isi `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_BUCKET`, `AWS_ENDPOINT`, serta `AWS_USE_PATH_STYLE_ENDPOINT=true`.)*

### 3.3 Langkah Build & Deployment Awal
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --class=RoleAndPermissionSeeder --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
> **Keamanan Akun**: Jika menjalankan `DatabaseSeeder` penuh saat instalasi awal, segera **hapus akun dummy mahasiswa/dosen** dan **ganti kata sandi** akun `admin@kampus.ac.id` serta `perpus@kampus.ac.id` (atau hubungkan autentikasi dengan sistem akademik `https://ais.uvers.ac.id/`).

### 3.4 Supervisor (Horizon) & Cron Scheduler
1. Konfigurasi **Supervisor** untuk menjalankan Laravel Horizon agar antrean `default` dan `media` selalu aktif:
   ```ini
   [program:repository-horizon]
   process_name=%(program_name)s
   command=php /var/www/repository/artisan horizon
   autostart=true
   autorestart=true
   user=www-data
   redirect_stderr=true
   stdout_logfile=/var/www/repository/storage/logs/horizon.log
   stopwaitsecs=3600
   ```
2. Tambahkan **Cron** untuk Laravel Scheduler:
   ```cron
   * * * * * cd /var/www/repository && php artisan schedule:run >> /dev/null 2>&1
   ```

### 3.5 Web Server (Nginx), HTTPS & Reverse Proxy
- Arahkan `root` Nginx ke `/var/www/repository/public` agar `storage/app/private` dan `.env` tidak pernah dapat diakses secara langsung melalui URL.
- Sesuaikan batas ukuran unggahan agar mendukung PDF hingga `20 MB` (`config/livewire.php` dan `config/repository.php`):
  - Nginx: `client_max_body_size 25M;`
  - `php.ini`: `upload_max_filesize = 25M` dan `post_max_size = 25M`
- Gunakan **HTTPS** penuh (TLS) agar *temporary signed URL* (`URL::temporarySignedRoute`) dan cookie sesi aman berjalan konsisten.
- Jika server berada di belakang **Cloudflare** atau reverse proxy/load balancer, konfigurasi *trusted proxies* di `bootstrap/app.php` agar pencatatan IP pada watermark viewer, rate limiter (`AppServiceProvider`), dan `activity_log` membaca IP asli pengguna.
