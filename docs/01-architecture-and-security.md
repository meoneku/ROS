# Arsitektur Sistem & Keamanan Anti-Prank (Metode 1)

## Ringkasan Masalah & Solusi

Aplikasi ROS menggunakan sistem QR stiker statis di setiap meja untuk restoran dine-in bayar di akhir. Karena QR statis dapat difoto atau disebar oleh pihak luar, URL QR meja (`m/{branch:slug}/{qrToken}`) hanya berfungsi sebagai penunjuk meja, bukan izin langsung ke dapur.

Keamanan diterapkan secara berlapis di sisi server (`app/Services/OrderService.php`, `app/Services/TableSessionService.php`, `app/Http/Controllers/Guest/TableOrderController.php`):

## Lapisan 1: Token QR Acak Non-Sekuensial

- Kolom `dining_tables.qr_token` berisi 16 karakter acak alfanumerik (bukan ID berurutan `1, 2, 3`).
- Jika stiker QR meja rusak atau disalahgunakan, staf dapat memicu rotasi token (`POST staff/tables/{table}/regenerate-qr`) sehingga URL lama langsung menghasilkan `404`.

## Lapisan 2: Metode 1 (First-Order Approval + Device Verified Session Lock)

Identitas perangkat tamu disimpan pada cookie `HttpOnly` bernama `ros_device_token` (`SameSite=Lax`, durasi 12 jam) dan di-hash di server menggunakan `HMAC-SHA256` dengan `APP_KEY`.

Alur keputusan saat tamu mengirim pesanan di `OrderService::placeGuestOrder`:

1. **Meja Belum Memiliki Sesi Terbuka (`pending_verification`)**:
   - Sistem membuat `TableSession` baru berstatus `pending_verification`.
   - Pesanan pertama berstatus `pending_approval` dan masuk ke antrean konfirmasi staf (`DashboardController`).
   - Dapur (`KitchenController`) tidak melihat pesanan ini.
2. **Staf Menekan Setujui (`OrderService::approveOrder`)**:
   - Pesanan berpindah ke `sent_to_kitchen`.
   - `TableSession` naik menjadi `active` dan kolom `verified_device_hash` diisi dengan hash perangkat pemesan pertama.
3. **Pesanan Tambahan dari Perangkat Terverifikasi**:
   - Jika `device_hash` cocok dengan `verified_device_hash` dan berada di bawah batas `auto_approve_max_amount` serta `auto_approve_max_qty` milik cabang, pesanan langsung berstatus `sent_to_kitchen`.
4. **Anomaly Guard (Batas Kewajaran)**:
   - Meski berasal dari perangkat terverifikasi, jika total nominal atau total porsi melebihi batas cabang, pesanan ditahan ke `pending_approval` dengan flag `requires_anomaly_review = true`.
5. **Deteksi Perangkat Berbeda (Outsider Guard)**:
   - Jika meja sudah `active` dan ada perangkat lain memesan ke meja tersebut, pesanan ditahan ke `pending_approval` dengan flag `is_different_device = true`.
   - Pada halaman pelacak tagihan tamu (`TableOrderController::orders`), perangkat luar tidak dapat melihat rincian pesanan/tagihan milik tamu yang sedang duduk.
6. **Penutupan Meja (`TableSessionService::closeSession`)**:
   - Setelah tamu membayar di kasir, status sesi berubah ke `closed` dan `verified_device_hash` dikosongkan. Perangkat tamu sebelumnya otomatis kehilangan hak auto-send.
7. **Penolakan Order Iseng (`OrderService::rejectOrder`)**:
   - Jika order pertama ditolak staf dan tidak ada order sah lain pada sesi `pending_verification`, sesi otomatis ditutup agar status meja kembali kosong.

## Lapisan 3: Jam Operasional & Rate Limiting

- `Branch::isCurrentlyOpen()` mendukung jam normal maupun lewat tengah malam (overnight window) serta `is_open_override` (`true` paksa buka, `false` paksa tutup, `null` ikuti jadwal).
- Saat cabang tutup, halaman menu tamu masuk mode View-Only dan `OrderService` menolak pengiriman order.
- Route `POST m/{branch:slug}/{qrToken}/order` dilindungi rate limiter `guest-order` (10 permintaan per menit per kombinasi IP dan `qrToken`).

## Lapisan 4: Isolasi Multi-Cabang

- Middleware `ResolveActiveBranch` mengunci staf cabang pada `effectiveBranchId()` (`users.branch_id ?? roles.branch_id`).
- Pengguna dengan akses global (`is_super_admin` atau tanpa batasan cabang) dapat berpindah cabang aktif melalui `POST staff/switch-branch`.
- Seluruh aksi mutasi pada order, sesi, meja, dan cabang diverifikasi melalui `AuthorizesBranchAccess::authorizeBranch()`.
