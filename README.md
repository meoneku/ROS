# ROS (Restaurant Order System)

ROS adalah aplikasi web pemesanan dine-in (bayar di akhir) untuk kafe dan restoran menggunakan stiker QR statis di meja. Aplikasi ini membantu pelanggan memesan langsung dari ponsel tanpa mengantre, sekaligus melindungi dapur dan kasir dari pesanan iseng dari luar lokasi restoran.

## Fitur Utama

- **Pemesanan QR Meja Anti-Iseng**:
  - Stiker QR di meja tetap statis dan mudah dicetak.
  - Pesanan pertama dari meja baru akan ditahan di layar **Kasir** untuk dikonfirmasi staf bahwa tamu benar-benar duduk di meja tersebut.
  - Setelah disetujui, perangkat tamu otomatis terverifikasi sehingga pesanan tambahan berikutnya langsung masuk ke dapur, sedangkan pesanan dari perangkat asing atau nominal/porsi tidak wajar tetap ditahan untuk dicek.
- **Multi-Cabang & Kustomisasi Brand**:
  - Nama restoran/kafe, slogan, logo, pajak, biaya layanan, serta tema warna dapat diubah sendiri dan dipakai untuk banyak cabang sekaligus.
  - Tiap cabang dapat memiliki nama tampilan khusus, jam buka-tutup sendiri, serta pengaturan stok dan harga menu masing-masing.
- **Kasir, Layar Dapur & Pelacak Tamu Otomatis**:
  - Pesanan masuk dari meja, pembaruan status masak di **Layar Dapur**, dan status pesanan di ponsel tamu diperbarui secara otomatis tanpa perlu refresh halaman.
- **Pembayaran Fleksibel & Hitung Kembalian**:
  - Mendukung pembayaran **Tunai** (lengkap dengan hitung kembalian otomatis dan pencatatan uang diterima), **QRIS**, **Kartu Debit**, dan **Transfer Bank**.
- **Meja & Cetak Stiker QR**:
  - Setiap meja memiliki tautan QR acak yang sulit ditebak dan dilengkapi halaman siap cetak serta tombol rotasi kode QR bila stiker rusak atau disalahgunakan.
- **Jabatan Kustom & Hak Akses**:
  - Nama jabatan dapat dibuat bebas (misalnya Kasir, Pelayan, Dapur, Manajer Cabang, atau jabatan baru lainnya), lengkap dengan checklist hak akses per jabatan maupun penyesuaian izin per orang dan per cabang.
- **Laporan Transaksi**:
  - Rekap transaksi **Harian**, **Mingguan**, **Bulanan**, dan **Tahunan** lengkap dengan grafik pendapatan, metode pembayaran, menu terlaris, cetak laporan, dan unduh file CSV.

## Alur Singkat Penggunaan

1. **Tamu duduk dan scan QR meja**: Tamu memilih menu (lengkap dengan foto dan harga) lalu mengirim pesanan.
2. **Staf mengonfirmasi pesanan pertama**: Pesanan muncul di halaman **Kasir**. Staf memastikan tamu berada di meja lalu klik **Setujui & Kirim ke Dapur**.
3. **Dapur menyiapkan hidangan**: Tiket tampil di **Layar Dapur** dan statusnya diperbarui dari `Masuk Dapur` -> `Sedang Dimasak` -> `Siap Saji` -> `Sudah Disajikan`.
4. **Pembayaran di akhir**: Saat tamu selesai bersantap, kasir membuka tagihan meja, memilih metode bayar (serta input uang diterima jika tunai), lalu klik **Bayar**. Sesi meja tertutup dan perangkat tamu sebelumnya tidak lagi terhubung ke meja tersebut.

---

## Kebutuhan Sistem

- PHP 8.3 atau lebih baru (dengan ekstensi `pdo_mysql`, `pdo_sqlite`, `mbstring`, `gd`, `openssl`, `xml`, `zip`)
- Composer
- Node.js (v20+ / v22+) dan NPM
- MySQL 8+ atau MariaDB (misalnya via WAMP, XAMPP, Laragon, atau instalasi MySQL mandiri)

## Cara Pemasangan & Migrasi Database

### 1. Siapkan Database MySQL
Nyalakan layanan MySQL Anda, lalu buat database kosong bernama `ros_db` (bisa melalui phpMyAdmin atau MySQL CLI):

```sql
CREATE DATABASE ros_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. Konfigurasi File `.env`
Jika file `.env` belum ada, salin dari `.env.example`:

```powershell
copy .env.example .env
```

Buka `.env` dan pastikan pengaturan koneksi MySQL sudah sesuai dengan server lokal Anda:

```env
APP_NAME="ROS Order System"
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ros_db
DB_USERNAME=root
DB_PASSWORD=
```

### 3. Pasang Dependensi & Bangun Aset

```powershell
composer install
php artisan key:generate
npm install
npm run build
php artisan storage:link
```

### 4. Jalankan Migrasi & Data Awal (Seeder)
Untuk pemasangan pertama kali (membuat seluruh tabel di `ros_db` beserta data brand, 2 cabang contoh, 12 menu berfoto, jabatan, dan akun demo):

```powershell
php artisan migrate:fresh --seed
```

Jika aplikasi sudah berjalan dan Anda hanya memperbarui kode tanpa ingin menghapus data transaksi yang sudah ada, jalankan:

```powershell
php artisan migrate
```

### 5. Jalankan Aplikasi

```powershell
php artisan serve
```

Buka browser dan kunjungi `http://127.0.0.1:8000` (halaman utama memuat tautan contoh QR meja dan tombol menuju portal staf di `/staff/login`).

---

## Akun Demo Bawaan Seeder

Seluruh akun bawaan menggunakan kata sandi: `password`

- **Owner (Akses Penuh Lintas Cabang)**: `admin@ros.test`
- **Kasir Cabang Kemang**: `kasir.kemang@ros.test`
- **Pelayan Cabang Kemang**: `pelayan.kemang@ros.test`
- **Dapur Cabang Kemang**: `dapur.kemang@ros.test`
- **Kasir Cabang Dago**: `kasir.dago@ros.test`

## Pengujian & Dokumentasi Lanjutan

- Menjalankan seluruh pengujian otomatis (menggunakan SQLite in-memory sesuai `phpunit.xml` agar tidak mengganggu database MySQL):
  ```powershell
  php artisan test
  ```
- Dokumentasi teknis lengkap (arsitektur keamanan, skema tabel, RBAC, dan log implementasi) tersedia di [docs/README.md](docs/README.md).
