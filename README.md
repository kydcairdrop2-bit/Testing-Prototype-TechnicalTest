# ABC Commerce — Flash Sale Management (Laravel + Filament)

Aplikasi technical test dengan framework **Laravel 12**, **Filament 5.12.7**, Livewire 4, PHP 8.4, tema Amber dan Poppins lokal. Ada data fiktif, bukan data bisnis asli.

## Fitur
- Native Filament Admin Panel, dashboard stats, tabel dengan pencarian nama, filter status dan tanggal, detail, duplikasi, pembatalan beralasan serta audit log.
- Wizard tiga langkah untuk membuat jadwal, pilih SKU dari katalog atau paste tiga kolom Excel, hitung harga promo, simpan draft / publish.
- Validasi server: periode dan overlap, tepat 6 SKU aktif unik, diskon, harga minimum, kuota serta ATP. Harga snapshot disimpan bersama jadwal.
- Preview Home (1 flash sale berlangsung + maksimal 3 terjadwal). PRD tetap tersedia pada `/requirements/index.html`.
- Eloquent + SQL. SQLite untuk lokal, PostgreSQL eksternal untuk deployment. Login Filament; tidak ada registrasi publik atau kredensial bawaan.

## 1. Jalankan lokal
Persyaratan: PHP 8.4 beserta ext-intl, mbstring, zip, sqlite3/pdo_sqlite, XML, cURL dan Composer 2.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan make:filament-user
php artisan serve
```

Windows PowerShell: gunakan `Copy-Item .env.example .env` dan `New-Item database/database.sqlite -ItemType File` jika file belum ada.

Masuk di http://127.0.0.1:8000/admin dengan akun yang baru dibuat. PRD ada di root. 
Untuk menguji seluruh fitur, waktu simulasi dibekukan pada 29 Desember 2026 10:00 WIB (`FLASH_SALE_DEMO_NOW`). Jadwal kosong mulai 2 Januari 2027. Atur atau kosongkan setting tersebut untuk waktu sebenarnya. Stock contoh tersedia, gunakan kuota kecil ketika membuat jadwal baru. 

```bash
php artisan test
```

## 2. Hosting di Vercel (container)

Tidak sama dengan upload ZIP HTML statis: Laravel membutuhkan server PHP dan basis data persisten. Paket ini menyertakan Dockerfile FrankenPHP PHP 8.4, Caddyfile, dan vercel.json berdasarkan panduan container Laravel Vercel (https://vercel.com/kb/guide/laravel-php-with-docker). Container harus tersedia pada akun Vercel; periksa kuota Hobby dan persyaratan penyedia database. Biaya eksternal tidak dijamin nol.

1. Ekstrak ZIP ini; push isi folder ke repository GitHub milik Anda (jangan sertakan .env, database lokal, vendor, atau cache). Import repo sebagai **proyek baru** di Vercel. Jangan mengganti prototype statis sampai aplikasi baru teruji.
2. Buat database PostgreSQL eksternal dari layanan yang Anda pilih. Ambil koneksi PostgreSQL (contoh format `postgresql://user:password@host:5432/database?sslmode=require`). Jangan bagikan password database atau APP_KEY.
3. Pada Vercel Project Settings → Environment Variables, isi Environment Production seperti di bawah:
   - `APP_KEY`: generate sendiri melalui `php artisan key:generate --show`
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_NAME=ABC Commerce`
   - `APP_URL=https://NAMA-PROYEK.vercel.app` (ganti domain sebenarnya)
   - `DB_CONNECTION=pgsql`, `DB_URL`: URL PostgreSQL milik Anda
   - `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true`, `CACHE_STORE=database`, `LOG_CHANNEL=stderr`, `QUEUE_CONNECTION=sync`
   - `FLASH_SALE_DEMO_NOW=2026-12-29 10:00:00` (waktu demo)
4. Dari terminal lokal dengan database production yang sama (gunakan environment variables secara aman atau .env lokal yang tidak dikomit), jalankan sekali:
   ```bash
   php artisan migrate --force
   php artisan db:seed --force
   php artisan make:filament-user
   ```
   Jangan jalankan migrasi saat setiap container mulai.
5. Deploy di Vercel (atau `vercel deploy --prod` dari project directory setelah autentikasi). Pastikan konfigurasi container dipakai, bukan preset static. Uji `/up` dan `/admin`.
6. Berikan akses akun demo secara terpisah kepada recruiter jika mereka perlu menjalankan fitur admin. Gunakan basis data demo saja.

Dokumentasi: https://filamentphp.com/docs/5.x/introduction/installation dan https://vercel.com/kb/guide/laravel-php-with-docker.

**Status verifikasi:** aplikasi native PHP/Filament dipasang dan diuji di lingkungan lokal menggunakan PHP 8.4 dan SQLite. Container dan akses PostgreSQL/Vercel live belum diuji pada akun pengguna. Mode scheduling/deployment adalah simulasi tanpa integrasi checkout, event penjualan real-time, worker antrean atau cron produksi. Penerbitan dan perubahan admin ditulis di database.
