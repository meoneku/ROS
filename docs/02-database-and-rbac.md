# Struktur Database MySQL & Sistem RBAC Kustom

Untuk kompatibilitas MySQL/MariaDB di lingkungan seperti WAMP (menghindari batas indeks 1000 byte pada MyISAM dan utf8mb4), `config/database.php` menetapkan `'engine' => 'InnoDB'` pada koneksi `mysql` dan `mariadb`, serta `AppServiceProvider::boot()` memanggil `Schema::defaultStringLength(191)`.

## Daftar Migrasi MySQL (`database/migrations/`)

1. `2026_12_12_000001_create_brand_settings_table.php` - Identitas brand global (`name`, `tagline`, `logo_path`, `theme_preset`, `currency_symbol`, `tax_rate`, `service_charge_rate`, `footer_note`).
2. `2026_12_12_000002_create_branches_table.php` - Data cabang (`name`, `slug`, `code`, `open_time`, `close_time`, `is_active`, `is_open_override`, `auto_approve_max_amount`, `auto_approve_max_qty`, `brand_name_override`, `tagline_override`).
3. `2026_12_12_000003_add_role_and_branch_to_users_table.php` - Menambahkan kolom cabang dan status aktif pada `users`.
4. `2026_12_12_000004_create_dining_tables_table.php` - Meja per cabang dengan `qr_token` unik (`unique(branch_id, number)`).
5. `2026_12_12_000005_create_menu_categories_table.php` - Kategori menu global.
6. `2026_12_12_000006_create_menu_items_table.php` - Katalog menu global dengan `base_price` dan `prep_time_minutes`.
7. `2026_12_12_000007_create_branch_menu_items_table.php` - Pivot ketersediaan stok (`is_available`) dan harga khusus cabang (`price_override`).
8. `2026_12_12_000008_create_table_sessions_table.php` - Sesi meja (`pending_verification`, `active`, `closed`), `verified_device_hash`, data pembayaran.
9. `2026_12_12_000009_create_orders_table.php` - Pesanan tamu dengan flag keamanan (`is_different_device`, `requires_anomaly_review`), rincian subtotal/pajak/layanan/total.
10. `2026_12_12_000010_create_order_items_table.php` - Item pesanan snapshot harga saat pemesanan.
11. `2026_12_12_000011_create_rbac_tables.php` - Tabel RBAC: `permissions`, `roles`, `role_permission`, `user_permission`, serta relasi `users.role_id`.
12. `2026_12_12_000012_add_cash_change_to_table_sessions_table.php` - Menambahkan `cash_received` dan `change_amount` untuk pencatatan kembalian tunai.

## Desain RBAC Jabatan Kustom & Override Per Orang

Sumber daftar izin berada pada `app/Support/PermissionCatalog.php`.

### Alur Resolusi Izin (`User::hasPermission`)

1. Jika `! $user->is_active`: seluruh izin ditolak (`false`).
2. Jika `$user->role?->is_super_admin === true`: seluruh izin otomatis diberikan (`true`).
3. Ambil daftar izin bawaan dari jabatan (`roles -> role_permission -> permissions`).
4. Terapkan penyesuaian individual pada tabel `user_permission` (`user_id`, `permission_id`, `is_granted`):
   - `inherit` (tidak ada baris di `user_permission`): mengikuti jabatan.
   - `grant` (`is_granted = true`): mengizinkan akses walaupun jabatan tidak memilikinya.
   - `revoke` (`is_granted = false`): mencabut akses walaupun jabatan memilikinya.

### Cakupan Cabang Jabatan & Staf

- `roles.branch_id`: bernilai `NULL` untuk template jabatan global, atau terisi ID cabang untuk jabatan khusus satu cabang (misal `Barista Dago`).
- `User::effectiveBranchId()`: mengambil `$user->branch_id ?? $user->role?->branch_id`.
- Jika `effectiveBranchId()` bernilai `NULL` (atau Super Admin), pengguna memiliki akses lintas cabang. Jika terisi ID cabang, pengguna hanya dapat mengakses data cabang tersebut.

## Katalog Permission Key (`PermissionCatalog`)

| Grup | Permission Key | Fungsi |
| :--- | :--- | :--- |
| Operasional & Pesanan | `orders.view` | Lihat antrean konfirmasi dan grid meja |
| Operasional & Pesanan | `orders.verify` | Setujui / tolak pesanan tamu |
| Operasional & Pesanan | `orders.kitchen` | Operasikan Layar Dapur |
| Operasional & Pesanan | `sessions.view` | Lihat rincian tagihan meja |
| Operasional & Pesanan | `sessions.close` | Tandai lunas & tutup sesi meja |
| Laporan & Analitik | `reports.view` | Lihat laporan transaksi & unduh CSV |
| Meja & Stiker QR | `tables.view` | Lihat daftar meja dan token QR |
| Meja & Stiker QR | `tables.manage` | Tambah, edit, dan rotasi token QR |
| Meja & Stiker QR | `tables.print_qr` | Buka halaman cetak stiker QR |
| Menu & Stok | `menu.view` | Lihat daftar menu dan status stok |
| Menu & Stok | `menu.manage_branch` | Ubah ketersediaan stok & harga cabang |
| Menu & Stok | `menu.manage_global` | Tambah/ubah kategori dan menu global |
| Cabang & Pengaturan | `branches.view` | Lihat daftar dan jam cabang |
| Cabang & Pengaturan | `branches.manage` | Kelola cabang dan status buka/tutup |
| Cabang & Pengaturan | `brand.manage` | Ubah nama brand, logo, pajak, tema |
| Jabatan & Staf | `roles.manage` | Kelola jabatan kustom & checklist izin |
| Jabatan & Staf | `users.manage` | Kelola akun staf & izin per orang |

## Akun Bawaan Seeder (`DatabaseSeeder`)

Password seluruh akun demo: `password`

- `admin@ros.test` | Jabatan: `Owner` (Super Admin, lintas cabang)
- `kasir.kemang@ros.test` | Jabatan: `Kasir` (Cabang Kemang)
- `pelayan.kemang@ros.test` | Jabatan: `Pelayan` (Cabang Kemang)
- `dapur.kemang@ros.test` | Jabatan: `Dapur` (Cabang Kemang)
- `kasir.dago@ros.test` | Jabatan: `Kasir` (Cabang Dago)
