<?php

namespace Tests\Feature;

use App\Enums\ThemePreset;
use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Services\BrandConfigService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MultiBranchAndBrandTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $cashierKemang;

    private Branch $kemang;

    private Branch $dago;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->superAdmin = User::query()->where('email', 'admin@ros.test')->firstOrFail();
        $this->cashierKemang = User::query()->where('email', 'kasir.kemang@ros.test')->firstOrFail();
        $this->kemang = Branch::query()->where('slug', 'kemang')->firstOrFail();
        $this->dago = Branch::query()->where('slug', 'dago')->firstOrFail();
    }

    public function test_brand_customization_and_branch_brand_override_work_correctly(): void
    {
        $this->actingAs($this->superAdmin)
            ->put(route('staff.settings.brand.update'), [
                'name' => 'Kedai Nusantara Baru',
                'tagline' => 'Selera Setiap Meja',
                'theme_preset' => ThemePreset::Terracotta->value,
                'currency_symbol' => 'IDR',
                'tax_rate' => 11,
                'service_charge_rate' => 5,
                'footer_note' => 'Terima kasih.',
            ])
            ->assertRedirect();

        $kemangTable = DiningTable::query()->where('branch_id', $this->kemang->id)->firstOrFail();
        $dagoTable = DiningTable::query()->where('branch_id', $this->dago->id)->firstOrFail();

        // Kemang has no override -> inherits updated global brand & terracotta theme
        $kemangPage = $this->get(route('guest.table.menu', ['branch' => $this->kemang->slug, 'qrToken' => $kemangTable->qr_token]));
        $kemangPage->assertOk();
        $kemangPage->assertSee('Kedai Nusantara Baru');
        $kemangPage->assertSee('data-theme="terracotta"', false);

        // Dago has brand_name_override ("Senja Roastery Dago") -> displays override
        $dagoPage = $this->get(route('guest.table.menu', ['branch' => $this->dago->slug, 'qrToken' => $dagoTable->qr_token]));
        $dagoPage->assertOk();
        $dagoPage->assertSee('Senja Roastery Dago');
        $dagoPage->assertSee('data-theme="terracotta"', false);
    }

    public function test_per_branch_menu_availability_blocks_sold_out_item_only_on_that_branch(): void
    {
        // Seeder marks beef-bowl-teriyaki-rumahan unavailable in Dago, available in Kemang
        $beefBowl = MenuItem::query()->where('slug', 'beef-bowl-teriyaki-rumahan')->firstOrFail();
        $kemangTable = DiningTable::query()->where('branch_id', $this->kemang->id)->firstOrFail();
        $dagoTable = DiningTable::query()->where('branch_id', $this->dago->id)->firstOrFail();

        $dagoRes = $this->post(route('guest.table.order', ['branch' => $this->dago->slug, 'qrToken' => $dagoTable->qr_token]), [
            'items' => [['menu_item_id' => $beefBowl->id, 'quantity' => 1]],
        ]);
        $dagoRes->assertSessionHasErrors('items');

        $kemangRes = $this->post(route('guest.table.order', ['branch' => $this->kemang->slug, 'qrToken' => $kemangTable->qr_token]), [
            'items' => [['menu_item_id' => $beefBowl->id, 'quantity' => 1]],
        ]);
        $kemangRes->assertRedirect();
        $this->assertSame(1, Order::query()->count());
    }

    public function test_qr_token_rotation_invalidates_old_url_and_activates_new_url(): void
    {
        $table = DiningTable::query()->where('branch_id', $this->kemang->id)->firstOrFail();
        $oldToken = $table->qr_token;

        $this->actingAs($this->superAdmin)
            ->post(route('staff.tables.regenerate', $table))
            ->assertRedirect();

        $table->refresh();
        $this->assertNotSame($oldToken, $table->qr_token);

        $this->get(route('guest.table.menu', ['branch' => $this->kemang->slug, 'qrToken' => $oldToken]))
            ->assertNotFound();

        $this->get(route('guest.table.menu', ['branch' => $this->kemang->slug, 'qrToken' => $table->qr_token]))
            ->assertOk();
    }

    public function test_branch_staff_cannot_approve_orders_belonging_to_another_branch(): void
    {
        $dagoTable = DiningTable::query()->where('branch_id', $this->dago->id)->firstOrFail();
        $coffee = MenuItem::query()->where('slug', 'es-kopi-susu-gula-aren')->firstOrFail();

        $this->post(route('guest.table.order', ['branch' => $this->dago->slug, 'qrToken' => $dagoTable->qr_token]), [
            'items' => [['menu_item_id' => $coffee->id, 'quantity' => 1]],
        ]);

        $dagoOrder = Order::query()->firstOrFail();

        $this->actingAs($this->cashierKemang)
            ->post(route('staff.orders.approve', $dagoOrder))
            ->assertForbidden();
    }

    public function test_brand_config_service_rehydrates_cleanly_from_serialized_database_cache(): void
    {
        config(['cache.default' => 'database']);
        Cache::forgetDriver('database');

        $service = app(BrandConfigService::class);
        $first = $service->get();
        $second = $service->get();

        $this->assertSame('Kopi & Dapur Senja', $first->name);
        $this->assertSame('Kopi & Dapur Senja', $second->name);
        $this->assertSame(ThemePreset::Matcha, $second->theme_preset);
    }

    public function test_seeded_menu_images_exist_and_staff_can_upload_menu_photo(): void
    {
        $items = MenuItem::query()->get();
        $this->assertCount(12, $items);

        foreach ($items as $item) {
            $this->assertNotNull($item->image_path);
            $this->assertFileExists(storage_path('app/public/'.$item->image_path));
        }

        $kemangTable = DiningTable::query()->where('branch_id', $this->kemang->id)->firstOrFail();
        $guestMenu = $this->get(route('guest.table.menu', ['branch' => $this->kemang->slug, 'qrToken' => $kemangTable->qr_token]));
        $guestMenu->assertOk();
        $guestMenu->assertSee('storage/menu/nasi-goreng-kecombrang.jpg');

        Storage::fake('public');
        $category = MenuCategory::query()->firstOrFail();
        $file = UploadedFile::fake()->image('pisang-goreng.jpg', 640, 480);

        $this->actingAs($this->superAdmin)
            ->post(route('staff.menu.items.store'), [
                'menu_category_id' => $category->id,
                'name' => 'Pisang Goreng Gula Palem',
                'description' => 'Pisang kepok renyah.',
                'base_price' => 24000,
                'prep_time_minutes' => 8,
                'is_active' => true,
                'image' => $file,
            ])
            ->assertRedirect();

        $created = MenuItem::query()->where('name', 'Pisang Goreng Gula Palem')->firstOrFail();
        $this->assertNotNull($created->image_path);
        Storage::disk('public')->assertExists($created->image_path);
    }
}
