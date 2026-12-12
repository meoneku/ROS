# ROS Documentation Index

Panduan teknis dan arsitektur untuk **Restaurant Order System (ROS)**. Dokumentasi ini disusun sebagai acuan lengkap agar pengembangan dapat dilanjutkan dengan cepat pada sesi baru maupun mesin lain.

## Daftar Dokumen

1. [01-architecture-and-security.md](01-architecture-and-security.md) - Arsitektur sistem, alur anti-prank Metode 1, penguncian perangkat, anomaly guard, dan isolasi cabang.
2. [02-database-and-rbac.md](02-database-and-rbac.md) - Skema migrasi MySQL, desain RBAC jabatan kustom + override per staf, katalog permission key, dan akun seeder.
3. [03-ui-ux-and-skeleton.md](03-ui-ux-and-skeleton.md) - Sistem desain Calm Neo-Brutalism, daftar komponen Blade reusable, dan mekanisme Thermal Kitchen Ticket skeleton loader.
4. [04-implementation-log.md](04-implementation-log.md) - Log kronologis pembuatan kode, inventaris berkas penting, dan daftar periksa verifikasi.

## Prasyarat Lingkungan

- PHP 8.3+ dengan ekstensi `pdo_mysql`, `pdo_sqlite`, `mbstring`, `gd`, `openssl`, `xml`, `zip`
- Composer 2.x
- Node.js 22+ & NPM
- MySQL 8+ / MariaDB (untuk produksi/lokal; pengujian PHPUnit memakai SQLite in-memory di `phpunit.xml`)

## Perintah Dasar Setup & Verifikasi

```powershell
composer install
npm install
npm run build
php artisan storage:link
php artisan migrate:fresh --seed
php artisan test
```
