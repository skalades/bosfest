# Panduan Deployment Production — VPS aaPanel

Aplikasi **BOSFEST Sport Management (Laravel 12)** ini dirancang agar siap langsung live di **VPS Linux dengan aaPanel** (Nginx + PHP 8.2/8.3 + MySQL 8 + Redis).

---

## 1. Prasyarat di aaPanel App Store
Pastikan paket berikut terpasang melalui **aaPanel → App Store**:
- **Nginx** (1.22+)
- **PHP 8.2** atau **PHP 8.3** dengan ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `bcmath`, `curl`, `redis`
  - *Penting*: Di **PHP Settings → Disabled Functions**, hapus fungsi `proc_open`, `putenv`, `symlink`, `exec` agar Composer & Artisan berjalan lancar.
- **MySQL 8.0** (atau MariaDB 10.6+)
- **Redis** *(direkomendasikan untuk cache & session saat trafik tinggi di hari H)*
- **Supervisor Manager** *(opsional untuk queue worker)*
- **Node.js 20/22 LTS** *(via aaPanel Node Version Manager atau build lokal)*

---

## 2. Buat Website & Database di aaPanel
1. Masuk ke **Website → Add Site**:
   - Domain: `stmcup.domainanda.com` (atau domain utama)
   - Root Directory: `/www/wwwroot/bosfest`
   - Database: **MySQL** (catat `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`)
   - PHP Version: **PHP-8.2** / **PHP-8.3**
2. Masuk ke pengaturan situs (**Settings → Site Directory**):
   - Ubah **Running Directory** menjadi `/public`
   - Matikan **Anti-XSS attack (open_basedir)** jika terjadi error symlink/storage, atau pastikan `/public` & `/storage` diizinkan.
3. Masuk ke **Settings → URL Rewrite**:
   - Pilih template **laravel5** (atau salin isi `deploy/aapanel/nginx-bosfest.conf`).
4. Masuk ke **Settings → SSL → Let's Encrypt**:
   - Aktifkan SSL HTTPS & centang **Force HTTPS**.

---

## 3. Upload / Clone Kode & Konfigurasi `.env`
```bash
cd /www/wwwroot/bosfest
cp .env.production.example .env
nano .env
```
Sesuaikan variabel penting di `.env`:
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://stmcup.domainanda.com`
- `DB_CONNECTION=mysql`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `SESSION_DRIVER=redis` (atau `database`) dan `CACHE_STORE=redis` (atau `database`)

Jalankan instalasi pertama kali:
```bash
chmod +x deploy/aapanel/deploy.sh
./deploy/aapanel/deploy.sh --first-install
```

---

## 4. Permission Folder (Wajib di aaPanel)
```bash
chown -R www:www /www/wwwroot/bosfest
chmod -R 755 /www/wwwroot/bosfest
chmod -R 775 /www/wwwroot/bosfest/storage /www/wwwroot/bosfest/bootstrap/cache
```

---

## 5. Cron Job & Backup Otomatis (aaPanel → Cron)
1. **Laravel Scheduler** (setiap 1 menit):
   ```bash
   * * * * * cd /www/wwwroot/bosfest && /www/server/php/82/bin/php artisan schedule:run >> /dev/null 2>&1
   ```
2. **Backup Database Harian**:
   - Tambahkan task **Backup Database** di menu **aaPanel → Cron** (pilih database BOSFEST, jalankan setiap hari pukul 02:00 WIB, simpan 7–14 salinan terbaru).

---

## 6. Akun Awal Panitia (Wajib Ganti Password Setelah Live!)
Seeder awal membuat 4 akun demo dengan password default `Bosfest#2026`:
- Super Admin: `superadmin@bosfest.local`
- Admin: `admin@bosfest.local`
- Match Commissioner: `commissioner@bosfest.local`
- Operator Live Match: `operator@bosfest.local`

Segera ubah password seluruh akun tersebut atau buat akun panitia resmi di menu **Akun & Hak Akses** sebelum hari H!
