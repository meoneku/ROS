# Log Implementasi & Panduan Lanjut Pengembangan

## Kronologi Fase Pengerjaan

### Fase 1: Bootstrap & Fondasi Data
- Inisialisasi Laravel 13 di `d:\Project\ROS`, instalasi `bacon/bacon-qr-code` (v3.1.1), Tailwind CSS v4, dan Vite 8.
- Konfigurasi `.env` untuk MySQL (`ros_db`, zona waktu `Asia/Jakarta`, lokal `id`) serta `phpunit.xml` untuk SQLite in-memory.
- Pembuatan 10 migrasi awal sistem restoran multi-cabang (`2026_12_12_000001` sampai `000010`) dan enum domain (`OrderStatus`, `TableSessionStatus`, `PaymentMethod`, `ThemePreset`).

### Fase 2: Logika Bisnis & Keamanan Metode 1
- Pembuatan service layer (`BrandConfigService`, `TableSessionService`, `OrderService`, `QrCodeService`).
- Pembuatan controller pelanggan (`Guest\TableOrderController`) dan staf (`DashboardController`, `OrderManagementController`, `SessionController`, `KitchenController`, `DiningTableController`, `MenuController`, `BranchController`, `BrandSettingController`).
- Penambahan rate limiter `guest-order` dan view composer brand di `AppServiceProvider`.

### Fase 3: Calm Neo-Brutalism UI & Thermal Ticket Skeleton
- Pembuatan design tokens & animasi stepped keyframes di `resources/css/app.css`.
- Pembuatan `resources/js/page-transition.js` dan seluruh komponen reusable di `resources/views/components/`.
- Pembuatan halaman pelanggan (`guest/menu`, `guest/orders`) dan seluruh halaman operasional staf (`staff/*`).

### Fase 4: Upgrade RBAC Jabatan Kustom + Override Per Orang
- Penggantian enum statis `UserRole` menjadi sistem RBAC database (`permissions`, `roles`, `role_permission`, `user_permission`) melalui migrasi `2026_12_12_000011_create_rbac_tables.php` dan `app/Support/PermissionCatalog.php`.
- Pembuatan middleware `EnsurePermission`, `SaveRoleRequest`, `Staff\RoleController`, serta pembaruan `Staff\UserController` agar mendukung nama jabatan bebas, pembatasan cabang per jabatan/staf, dan override izin individual (`inherit`, `grant`, `revoke`).
- Pembaruan navigasi `components/layouts/staff.blade.php` agar setiap menu tampil dinamis berdasarkan `hasPermission()`.
- Pembersihan gaya kode (nol em-dash/en-dash, komentar satu baris netral hanya pada bagian khusus) dan penyusunan `AGENTS.md` + `docs/`.
- Penambahan foto menu pada `storage/app/public/menu/*.jpg` beserta komponen `<x-menu.item-image>` dan unggah foto menu pada halaman staf.

### Fase 5: Laporan Transaksi (Harian, Mingguan, Bulanan, Tahunan)
- Penambahan `App\Enums\ReportPeriod`, `App\Services\TransactionReportService`, `App\Http\Controllers\Staff\ReportController`, serta tampilan `staff/reports/index.blade.php`.
- Penambahan permission `reports.view` di `PermissionCatalog` untuk `Owner`, `Manajer Cabang`, dan `Kasir`, dilengkapi filter cabang/semua cabang, grafik batang Neo-Brutalism, rekap metode pembayaran, menu terlaris, cetak, dan ekspor CSV.

## Daftar Periksa Saat Melanjutkan di Mesin Baru / Context Baru

1. Baca `AGENTS.md` terlebih dahulu untuk aturan penulisan kode dan desain.
2. Pastikan service MySQL berjalan dan database `ros_db` tersedia jika ingin menjalankan aplikasi secara penuh (`php artisan migrate:fresh --seed`).
3. Jalankan `npm run build` sebelum mengakses halaman atau menjalankan test apabila folder `public/build` belum ada.
4. Jalankan `php artisan test` untuk memastikan seluruh fitur inti (`GuestOrderSecurityTest`, `MultiBranchAndBrandTest`, `RbacManagementTest`, `TransactionReportTest`, `ExampleTest`) tetap hijau setelah perubahan.
