<?php

namespace App\Support;

class PermissionCatalog
{
    public static function all(): array
    {
        return [
            [
                'key' => 'orders.view',
                'label' => 'Lihat Antrean Pesanan & Status Meja',
                'group_name' => 'Operasional & Pesanan',
                'sort_order' => 10,
            ],
            [
                'key' => 'orders.verify',
                'label' => 'Verifikasi / Tolak Pesanan Tamu',
                'group_name' => 'Operasional & Pesanan',
                'sort_order' => 20,
            ],
            [
                'key' => 'orders.kitchen',
                'label' => 'Operasikan Layar Dapur',
                'group_name' => 'Operasional & Pesanan',
                'sort_order' => 30,
            ],
            [
                'key' => 'sessions.view',
                'label' => 'Lihat Rincian Tagihan Meja',
                'group_name' => 'Operasional & Pesanan',
                'sort_order' => 40,
            ],
            [
                'key' => 'sessions.close',
                'label' => 'Proses Pembayaran & Tutup Meja',
                'group_name' => 'Operasional & Pesanan',
                'sort_order' => 50,
            ],
            [
                'key' => 'reports.view',
                'label' => 'Lihat Laporan Transaksi & Unduh CSV',
                'group_name' => 'Laporan & Analitik',
                'sort_order' => 55,
            ],
            [
                'key' => 'tables.view',
                'label' => 'Lihat Daftar Meja & Token QR',
                'group_name' => 'Meja & Stiker QR',
                'sort_order' => 60,
            ],
            [
                'key' => 'tables.manage',
                'label' => 'Tambah, Edit & Rotasi Token QR Meja',
                'group_name' => 'Meja & Stiker QR',
                'sort_order' => 70,
            ],
            [
                'key' => 'tables.print_qr',
                'label' => 'Cetak Lembar Stiker QR Meja',
                'group_name' => 'Meja & Stiker QR',
                'sort_order' => 80,
            ],
            [
                'key' => 'menu.view',
                'label' => 'Lihat Katalog Menu & Stok Cabang',
                'group_name' => 'Menu & Stok',
                'sort_order' => 90,
            ],
            [
                'key' => 'menu.manage_branch',
                'label' => 'Atur Stok & Harga Khusus Cabang',
                'group_name' => 'Menu & Stok',
                'sort_order' => 100,
            ],
            [
                'key' => 'menu.manage_global',
                'label' => 'Tambah & Edit Menu / Kategori Global',
                'group_name' => 'Menu & Stok',
                'sort_order' => 110,
            ],
            [
                'key' => 'branches.view',
                'label' => 'Lihat Daftar & Jam Operasional Cabang',
                'group_name' => 'Cabang & Pengaturan',
                'sort_order' => 120,
            ],
            [
                'key' => 'branches.manage',
                'label' => 'Kelola Cabang & Status Buka/Tutup',
                'group_name' => 'Cabang & Pengaturan',
                'sort_order' => 130,
            ],
            [
                'key' => 'brand.manage',
                'label' => 'Ubah Nama Brand, Logo, Pajak & Tema',
                'group_name' => 'Cabang & Pengaturan',
                'sort_order' => 140,
            ],
            [
                'key' => 'roles.manage',
                'label' => 'Kelola Jabatan Kustom & Hak Akses',
                'group_name' => 'Jabatan & Staf',
                'sort_order' => 150,
            ],
            [
                'key' => 'users.manage',
                'label' => 'Kelola Akun Staf & Akses Per Orang',
                'group_name' => 'Jabatan & Staf',
                'sort_order' => 160,
            ],
        ];
    }

    public static function keys(): array
    {
        return array_column(self::all(), 'key');
    }

    public static function defaultRoles(): array
    {
        return [
            [
                'name' => 'Owner',
                'slug' => 'owner',
                'is_super_admin' => true,
                'description' => 'Akses penuh lintas cabang, brand, jabatan, dan seluruh operasional.',
                'permissions' => self::keys(),
            ],
            [
                'name' => 'Manajer Cabang',
                'slug' => 'manajer-cabang',
                'is_super_admin' => false,
                'description' => 'Mengelola operasional meja, stok cabang, staf, dan jabatan pada cabangnya.',
                'permissions' => [
                    'orders.view', 'orders.verify', 'orders.kitchen',
                    'sessions.view', 'sessions.close', 'reports.view',
                    'tables.view', 'tables.manage', 'tables.print_qr',
                    'menu.view', 'menu.manage_branch', 'menu.manage_global',
                    'branches.view', 'branches.manage',
                    'roles.manage', 'users.manage',
                ],
            ],
            [
                'name' => 'Kasir',
                'slug' => 'kasir',
                'is_super_admin' => false,
                'description' => 'Memverifikasi pesanan masuk, memantau meja, dan memproses pembayaran.',
                'permissions' => [
                    'orders.view', 'orders.verify', 'sessions.view', 'sessions.close', 'reports.view',
                ],
            ],
            [
                'name' => 'Pelayan',
                'slug' => 'pelayan',
                'is_super_admin' => false,
                'description' => 'Memverifikasi kehadiran tamu di meja dan memantau status pesanan.',
                'permissions' => [
                    'orders.view', 'orders.verify', 'sessions.view',
                ],
            ],
            [
                'name' => 'Dapur',
                'slug' => 'dapur',
                'is_super_admin' => false,
                'description' => 'Mengelola tiket pesanan pada Layar Dapur.',
                'permissions' => [
                    'orders.kitchen',
                ],
            ],
        ];
    }
}
