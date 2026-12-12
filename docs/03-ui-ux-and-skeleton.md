# Sistem Desain UI/UX & Thermal Skeleton Loader

## Prinsip Calm Neo-Brutalism

Desain antarmuka dibangun di `resources/css/app.css` dengan aturan ketat:
- **Palet Warna Kalem**: latar kertas hangat (`#F6F3EC`), kartu `#FFFDF8`, batu hangat `#EAE4D7`, border & teks arang `#1C1917`.
- **Tiga Preset Tema Brand** (dapat dipilih Owner dari halaman `staff/settings/brand`):
  - `matcha`: `#5F7A61` (Sage Matcha)
  - `terracotta`: `#B85A3A` (Terracotta Hangat)
  - `coastal`: `#3B6E75` (Coastal Slate)
- **Larangan Keras**: tidak ada warna ungu/violet/indigo/fuchsia, dan tidak ada CSS gradient.
- **Tipografi**: `Space Grotesk` (UI & heading) dan `JetBrains Mono` (harga, kode order, nomor meja) melalui `vite.config.js` Bunny Fonts.
- **Primitif UI**: `.nb-card`, `.nb-card-sm`, `.nb-card-flat`, `.nb-btn` (efek tekan offset 2px), `.nb-input`, `.nb-badge`.

## Katalog Komponen Blade Reusable (`resources/views/components/`)

- `layouts/app.blade.php` - Kerangka HTML dasar, tema dinamis `data-theme`, slot Vite, dan overlay skeleton.
- `layouts/guest.blade.php` - Kerangka halaman QR pelanggan (header brand, nomor meja, tab Menu / Pesanan Saya).
- `layouts/staff.blade.php` - Kerangka portal staf dengan navigasi otomatis berdasarkan `hasPermission()` dan switcher cabang.
- `ui/card.blade.php`, `ui/button.blade.php`, `ui/badge.blade.php`, `ui/input.blade.php`, `ui/select.blade.php`, `ui/textarea.blade.php`, `ui/modal.blade.php`, `ui/empty-state.blade.php`, `ui/toast.blade.php`.
- `ui/page-skeleton.blade.php` - Overlay animasi skeleton perpindahan halaman dengan 3 varian (`guest`, `staff`, `kitchen`).
- `order/ticket-card.blade.php` - Komponen kartu tiket pesanan tunggal yang dipakai bersama di Antrean Konfirmasi Staf, Detail Sesi Tagihan, Layar Dapur, dan Pelacak Pesanan Tamu.
- `table/qr-card.blade.php` - Kartu QR meja yang dipakai bersama di Manajemen Meja dan Lembar Cetak Stiker QR.
- `menu/item-image.blade.php` - Kartu foto menu 4:3 / thumbnail kotak dengan status `Habis` dan fallback monogram saat tanpa foto.
- `rbac/permission-checklist.blade.php` - Checklist grup hak akses untuk formulir buat/edit jabatan.
- `rbac/user-permission-matrix.blade.php` - Matriks izin individual 3 status (`Ikut Jabatan`, `Izinkan`, `Cabut`) untuk formulir staf.

## Animasi Skeleton Khusus ("Thermal Kitchen Ticket Feed")

- Komponen: `resources/views/components/ui/page-skeleton.blade.php`
- Gaya animasi (`resources/css/app.css`): `ros-ink-step`, `ros-ticket-slide`, `ros-plate-tick`, dan `ros-segment-fill` memakai `steps(...)` agar terasa seperti printer tiket dapur termal tanpa shimmer halus atau gradasi.
- Pengendali JS (`resources/js/page-transition.js`):
  - Mencegat klik tautan internal `<a>` (mengabaikan tab baru, modifier key, anchor hash, `download`, atau `data-no-skeleton`) dan submit `<form>` non-blank untuk langsung menampilkan overlay skeleton.
  - Menyembunyikan overlay saat `DOMContentLoaded` dan `pageshow` (aman untuk tombol Back/Forward bfcache browser).
  - Menyediakan fungsi global `window.rosShowSkeleton()` dan `window.rosHideSkeleton()`.

## Sinkronisasi Otomatis Tanpa Refresh (`resources/js/live-sync.js`)

- Elemen dengan atribut `data-live-url`, `data-live-digest`, dan `data-live-interval` otomatis melakukan sinkronisasi parsial di latar belakang menggunakan header `X-ROS-Digest`.
- Jika status server belum berubah, endpoint mengembalikan `204 No Content`. Jika ada pesanan baru atau perubahan status, HTML parsial langsung diperbarui di tempat tanpa reload halaman (kecuali staf sedang mengetik di dalam input/textarea).
- Digunakan di `staff/dashboard.blade.php` (`staff.dashboard.live`), `staff/kitchen/index.blade.php` (`staff.kitchen.live`), dan `guest/orders.blade.php` (`guest.table.orders-live`).
