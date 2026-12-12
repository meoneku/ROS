<?php

namespace Database\Seeders;

use App\Enums\ThemePreset;
use App\Models\Branch;
use App\Models\BranchMenuItem;
use App\Models\BrandSetting;
use App\Models\DiningTable;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        BrandSetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'name' => 'Kopi & Dapur Senja',
                'tagline' => 'Racikan Nusantara & Kopi Rumahan',
                'theme_preset' => ThemePreset::Matcha,
                'currency_symbol' => 'Rp',
                'tax_rate' => 10.00,
                'service_charge_rate' => 5.00,
                'footer_note' => 'Terima kasih sudah bersantap. Silakan menuju kasir saat hendak menyelesaikan pembayaran.',
            ]
        );

        $kemang = Branch::query()->updateOrCreate(
            ['slug' => 'kemang'],
            [
                'name' => 'Cabang Kemang',
                'code' => 'KMG',
                'address' => 'Jl. Kemang Raya No. 42, Jakarta Selatan',
                'phone' => '021-7192044',
                'open_time' => '08:00:00',
                'close_time' => '23:00:00',
                'is_active' => true,
                'is_open_override' => true,
                'auto_approve_max_amount' => 500000,
                'auto_approve_max_qty' => 10,
            ]
        );

        $dago = Branch::query()->updateOrCreate(
            ['slug' => 'dago'],
            [
                'name' => 'Cabang Dago Bandung',
                'code' => 'DGO',
                'address' => 'Jl. Ir. H. Juanda No. 118, Bandung',
                'phone' => '022-2508812',
                'open_time' => '09:00:00',
                'close_time' => '22:00:00',
                'is_active' => true,
                'is_open_override' => true,
                'auto_approve_max_amount' => 450000,
                'auto_approve_max_qty' => 8,
                'brand_name_override' => 'Senja Roastery Dago',
                'tagline_override' => 'Seduhan Gunung & Hidangan Hangat',
            ]
        );

        foreach ([$kemang, $dago] as $branch) {
            for ($i = 1; $i <= 6; $i++) {
                $number = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                DiningTable::query()->firstOrCreate(
                    ['branch_id' => $branch->id, 'number' => $number],
                    [
                        'label' => $i <= 4 ? 'Area Indoor' : 'Area Taman',
                        'capacity' => $i === 6 ? 6 : 4,
                        'is_active' => true,
                    ]
                );
            }
        }

        $categories = [
            ['name' => 'Makanan Utama', 'sort_order' => 1],
            ['name' => 'Kopi & Espresso', 'sort_order' => 2],
            ['name' => 'Minuman Segar', 'sort_order' => 3],
            ['name' => 'Camilan', 'sort_order' => 4],
        ];

        $categoryMap = [];
        foreach ($categories as $cat) {
            $record = MenuCategory::query()->updateOrCreate(
                ['slug' => Str::slug($cat['name'])],
                ['name' => $cat['name'], 'sort_order' => $cat['sort_order'], 'is_active' => true]
            );
            $categoryMap[$cat['name']] = $record;
        }

        $menuData = [
            ['Makanan Utama', 'Nasi Goreng Kecombrang', 'Nasi goreng rempah bunga kecombrang, ayam suwir, telur mata sapi, dan acar segar.', 42000, 14],
            ['Makanan Utama', 'Mie Godog Jawa', 'Mie kuning dimasak kuah kaldu ayam kampung dengan kol, tomat, dan bawang goreng.', 38000, 12],
            ['Makanan Utama', 'Ayam Bakar Madu Sambal Matah', 'Paha ayam panggang oles madu hutan disajikan dengan nasi hangat dan sambal matah Bali.', 48000, 18],
            ['Makanan Utama', 'Beef Bowl Teriyaki Rumahan', 'Irisan daging sapi tumis saus teriyaki dengan wijen panggang dan telur setengah matang.', 54000, 15],
            ['Kopi & Espresso', 'Es Kopi Susu Gula Aren', 'Double ristretto house blend dengan susu segar dan gula aren organik.', 28000, 5],
            ['Kopi & Espresso', 'Manual Brew V60 Single Origin', 'Seduhan tuang biji pilihan Gayo atau Flores (tersedia panas maupun dingin).', 32000, 7],
            ['Kopi & Espresso', 'Matcha Oat Latte', 'Bubuk uji matcha murni dikocok dengan susu oat yang lembut tanpa pemanis berlebih.', 36000, 5],
            ['Minuman Segar', 'Teh Tarik Kayu Manis', 'Teh hitam seduh pekat dengan susu evaporasi dan aroma kayu manis hangat.', 24000, 5],
            ['Minuman Segar', 'Jeruk Nipis Sereh Soda', 'Perasan jeruk nipis segar, sirup sereh buatan rumah, dan soda dingin.', 26000, 4],
            ['Camilan', 'Singkong Goreng Bawang Ketumbar', 'Singkong empuk merekah digoreng renyah dengan sambal roa.', 22000, 10],
            ['Camilan', 'Tahu Walik Krispi', 'Tahu pong isi adonan ayam dan daun bawang, disajikan bersama cuka kecap rawit.', 24000, 9],
            ['Camilan', 'Roti Bakar Kaya Mentega', 'Roti tebal panggang garing dengan selai srikaya pandan dan potongan mentega asin.', 25000, 8],
        ];

        foreach ($menuData as $index => [$catName, $name, $desc, $price, $prepMinutes]) {
            $slug = Str::slug($name);
            $item = MenuItem::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'menu_category_id' => $categoryMap[$catName]->id,
                    'name' => $name,
                    'description' => $desc,
                    'base_price' => $price,
                    'image_path' => 'menu/'.$slug.'.jpg',
                    'prep_time_minutes' => $prepMinutes,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );

            BranchMenuItem::query()->updateOrCreate(
                ['branch_id' => $kemang->id, 'menu_item_id' => $item->id],
                ['is_available' => true]
            );

            BranchMenuItem::query()->updateOrCreate(
                ['branch_id' => $dago->id, 'menu_item_id' => $item->id],
                [
                    'is_available' => $slug !== 'beef-bowl-teriyaki-rumahan',
                    'price_override' => $slug === 'es-kopi-susu-gula-aren' ? 26000 : null,
                ]
            );
        }

        $permissionMap = [];
        foreach (PermissionCatalog::all() as $permData) {
            $perm = Permission::query()->updateOrCreate(
                ['key' => $permData['key']],
                [
                    'label' => $permData['label'],
                    'group_name' => $permData['group_name'],
                    'sort_order' => $permData['sort_order'],
                ]
            );
            $permissionMap[$perm->key] = $perm->id;
        }

        $roleMap = [];
        foreach (PermissionCatalog::defaultRoles() as $roleData) {
            $role = Role::query()->updateOrCreate(
                ['slug' => $roleData['slug']],
                [
                    'name' => $roleData['name'],
                    'branch_id' => null,
                    'is_super_admin' => $roleData['is_super_admin'],
                    'description' => $roleData['description'],
                ]
            );
            $ids = array_map(fn (string $key): int => $permissionMap[$key], $roleData['permissions']);
            $role->syncPermissionsByIds($ids);
            $roleMap[$roleData['slug']] = $role;
        }

        $baristaDago = Role::query()->updateOrCreate(
            ['slug' => 'barista-dago'],
            [
                'name' => 'Barista Dago',
                'branch_id' => $dago->id,
                'is_super_admin' => false,
                'description' => 'Contoh jabatan khusus cabang Dago untuk dapur minuman dan stok lokal.',
            ]
        );
        $baristaDago->syncPermissionsByIds([
            $permissionMap['orders.kitchen'],
            $permissionMap['menu.view'],
            $permissionMap['menu.manage_branch'],
        ]);

        $password = Hash::make('password');

        $users = [
            ['name' => 'Pemilik Usaha (Owner)', 'email' => 'admin@ros.test', 'role_id' => $roleMap['owner']->id, 'branch_id' => null],
            ['name' => 'Kasir Kemang', 'email' => 'kasir.kemang@ros.test', 'role_id' => $roleMap['kasir']->id, 'branch_id' => $kemang->id],
            ['name' => 'Pelayan Kemang', 'email' => 'pelayan.kemang@ros.test', 'role_id' => $roleMap['pelayan']->id, 'branch_id' => $kemang->id],
            ['name' => 'Dapur Kemang', 'email' => 'dapur.kemang@ros.test', 'role_id' => $roleMap['dapur']->id, 'branch_id' => $kemang->id],
            ['name' => 'Kasir Dago', 'email' => 'kasir.dago@ros.test', 'role_id' => $roleMap['kasir']->id, 'branch_id' => $dago->id],
        ];

        foreach ($users as $userData) {
            User::query()->updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => $password,
                    'role_id' => $userData['role_id'],
                    'branch_id' => $userData['branch_id'],
                    'is_active' => true,
                ]
            );
        }
    }
}
