# BOSFEST Sport Management — STM CUP 2026

Sistem manajemen turnamen futsal end-to-end berbasis **Laravel 12**, **Livewire 4**, **Tailwind CSS 4**, **Spatie Laravel Permission**, dan **DomPDF**.

## Fitur Utama

- **Portal Publik Penonton:** Skor langsung (auto-refresh), jadwal & hasil resmi, bagan knockout interaktif 36 besar (pan/zoom/search/road-to-final), klasemen Best Supporter, berita & galeri, serta self-service booking tiket fisik dengan pelacakan kode `BOS-...`.
- **Panel Operasional Panitia (`/admin`) dengan RBAC Server-Side:**
  - `super_admin`: Seluruh modul, manajemen akun & penugasan operator, pengaturan kompetisi, audit log, dan ekspor backup JSON.
  - `admin`: Manajemen jadwal (tunggal & massal dengan deteksi bentrok venue), tim/roster 12 pemain + 3 ofisial, Best Supporter, verifikasi tiket fisik, serta berita & galeri.
  - `match_commissioner`: Pengesahan skor resmi, koreksi skor, penguncian laporan (`is_locked`), serta cetak & unduh PDF Laporan Pertandingan A4 Landscape.
  - `operator_live_match`: Kontrol timer lapangan, babak, pencatatan & pembatalan (undo) kejadian pertandingan (gol, kartu kuning/merah dengan pelacakan sanksi lintas laga, pergantian, pelanggaran, time-out, penalti) khusus laga yang ditugaskan.

## Instalasi Lokal

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

> **Catatan Produksi:** Gunakan `.env.production.example` sebagai acuan, atur `APP_TIMEZONE=Asia/Jakarta`, `FILESYSTEM_DISK=local`, `TRUSTED_PROXIES`, dan `SEED_ADMIN_PASSWORD` yang kuat sebelum menjalankan `deploy/aapanel/deploy.sh --first-install`. Lihat panduan lengkap di `deploy/aapanel/README.md`.

## Pengujian & Code Style

```bash
php artisan test
./vendor/bin/pint --test
```
