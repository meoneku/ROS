<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\TableSessionStatus;
use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\TableSession;
use App\Models\User;
use App\Services\TableSessionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NoNPlusOneQueriesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Branch $kemang;

    private DiningTable $table01;

    private MenuItem $coffee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        Model::preventLazyLoading(true);

        $this->owner = User::query()->where('email', 'admin@ros.test')->firstOrFail();
        $this->kemang = Branch::query()->where('slug', 'kemang')->firstOrFail();
        $this->table01 = DiningTable::query()
            ->where('branch_id', $this->kemang->id)
            ->where('number', '01')
            ->firstOrFail();
        $this->coffee = MenuItem::query()->where('slug', 'es-kopi-susu-gula-aren')->firstOrFail();
    }

    public function test_all_guest_and_staff_pages_render_without_lazy_loading_violations(): void
    {
        $guestToken = str_repeat('n', 40);

        $this->withCookie(TableSessionService::DEVICE_COOKIE_NAME, $guestToken)
            ->post(route('guest.table.order', ['branch' => $this->kemang->slug, 'qrToken' => $this->table01->qr_token]), [
                'guest_name' => 'Andi',
                'items' => [['menu_item_id' => $this->coffee->id, 'quantity' => 2]],
            ])
            ->assertRedirect();

        $pendingOrder = Order::query()->firstOrFail();
        $session = $pendingOrder->tableSession;

        // Also seed a second kitchen-ready order & a closed session so all loops execute
        $table02 = DiningTable::query()->where('branch_id', $this->kemang->id)->where('number', '02')->firstOrFail();
        $this->createOrderForTable($table02, OrderStatus::SentToKitchen, TableSessionStatus::Active);

        $table03 = DiningTable::query()->where('branch_id', $this->kemang->id)->where('number', '03')->firstOrFail();
        $closedSession = $this->createOrderForTable($table03, OrderStatus::Served, TableSessionStatus::Closed);
        $closedSession->update([
            'payment_method' => PaymentMethod::Cash,
            'paid_amount' => 32200,
            'cash_received' => 50000,
            'change_amount' => 17800,
            'closed_at' => now(),
            'closed_by' => $this->owner->id,
        ]);

        // Guest routes
        $this->get(route('home'))->assertOk();
        $this->withCookie(TableSessionService::DEVICE_COOKIE_NAME, $guestToken)
            ->get(route('guest.table.menu', ['branch' => $this->kemang->slug, 'qrToken' => $this->table01->qr_token]))
            ->assertOk();
        $this->withCookie(TableSessionService::DEVICE_COOKIE_NAME, $guestToken)
            ->get(route('guest.table.orders', ['branch' => $this->kemang->slug, 'qrToken' => $this->table01->qr_token]))
            ->assertOk();
        $this->withCookie(TableSessionService::DEVICE_COOKIE_NAME, $guestToken)
            ->get(route('guest.table.orders-live', ['branch' => $this->kemang->slug, 'qrToken' => $this->table01->qr_token]))
            ->assertOk();

        // Staff routes
        $staffRoutes = [
            route('staff.dashboard'),
            route('staff.dashboard.live'),
            route('staff.sessions.show', $session),
            route('staff.kitchen.index'),
            route('staff.kitchen.live'),
            route('staff.tables.index'),
            route('staff.tables.print'),
            route('staff.tables.print-single', $this->table01),
            route('staff.menu.index'),
            route('staff.branches.index'),
            route('staff.roles.index'),
            route('staff.users.index'),
            route('staff.reports.index'),
            route('staff.settings.brand.edit'),
        ];

        foreach ($staffRoutes as $url) {
            $this->actingAs($this->owner)
                ->withSession(['active_branch_id' => $this->kemang->id])
                ->get($url)
                ->assertOk();
        }
    }

    public function test_dashboard_and_kitchen_query_count_remains_constant_as_orders_grow(): void
    {
        app(\App\Services\BrandConfigService::class)->get();

        $this->createOrderForTable($this->table01, OrderStatus::PendingApproval, TableSessionStatus::PendingVerification);
        $this->createOrderForTable($this->table01, OrderStatus::SentToKitchen, TableSessionStatus::Active);

        // Warm user permission relations on $this->owner before comparing 1-order vs 5-order queries
        $this->owner->loadMissing(['role.permissions', 'permissionOverrides']);

        [$dashQueriesWithOne, $dashLogOne] = $this->countQueries(
            fn () => $this->actingAs($this->owner)
                ->withSession(['active_branch_id' => $this->kemang->id])
                ->get(route('staff.dashboard'))
                ->assertOk()
                ->assertSee('Tamu 01')
        );
        [$kdsQueriesWithOne, $kdsLogOne] = $this->countQueries(
            fn () => $this->actingAs($this->owner)
                ->withSession(['active_branch_id' => $this->kemang->id])
                ->get(route('staff.kitchen.index'))
                ->assertOk()
                ->assertSee('Tamu 01')
        );

        // Add 4 more tables with pending + kitchen orders
        $tables = DiningTable::query()->where('branch_id', $this->kemang->id)->where('number', '!=', '01')->limit(4)->get();
        foreach ($tables as $t) {
            $this->createOrderForTable($t, OrderStatus::PendingApproval, TableSessionStatus::PendingVerification);
            $this->createOrderForTable($t, OrderStatus::SentToKitchen, TableSessionStatus::Active);
        }

        [$dashQueriesWithFive, $dashLogFive] = $this->countQueries(
            fn () => $this->actingAs($this->owner)
                ->withSession(['active_branch_id' => $this->kemang->id])
                ->get(route('staff.dashboard'))
                ->assertOk()
                ->assertSee('Tamu 05')
        );
        [$kdsQueriesWithFive, $kdsLogFive] = $this->countQueries(
            fn () => $this->actingAs($this->owner)
                ->withSession(['active_branch_id' => $this->kemang->id])
                ->get(route('staff.kitchen.index'))
                ->assertOk()
                ->assertSee('Tamu 05')
        );

        $this->assertSame($dashQueriesWithOne, $dashQueriesWithFive, json_encode(['one' => $dashLogOne, 'five' => $dashLogFive]));
        $this->assertSame($kdsQueriesWithOne, $kdsQueriesWithFive, json_encode(['one' => $kdsLogOne, 'five' => $kdsLogFive]));
    }

    private function createOrderForTable(DiningTable $table, OrderStatus $orderStatus, TableSessionStatus $sessionStatus): TableSession
    {
        $session = TableSession::query()->create([
            'branch_id' => $table->branch_id,
            'dining_table_id' => $table->id,
            'status' => $sessionStatus,
            'verified_device_hash' => $sessionStatus === TableSessionStatus::Active ? hash('sha256', 'dev-'.$table->id) : null,
            'guest_name' => 'Tamu '.$table->number,
            'opened_at' => now(),
        ]);

        $order = Order::query()->create([
            'branch_id' => $table->branch_id,
            'dining_table_id' => $table->id,
            'table_session_id' => $session->id,
            'status' => $orderStatus,
            'device_hash' => hash('sha256', 'dev-'.$table->id),
            'subtotal' => 28000,
            'tax_amount' => 2800,
            'service_charge_amount' => 1400,
            'total_amount' => 32200,
        ]);

        $order->items()->create([
            'menu_item_id' => $this->coffee->id,
            'item_name' => $this->coffee->name,
            'unit_price' => 28000,
            'quantity' => 1,
            'line_total' => 28000,
        ]);

        return $session;
    }

    private function countQueries(callable $callback): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $callback();
        $queries = array_column(DB::getQueryLog(), 'query');
        DB::disableQueryLog();

        return [count($queries), $queries];
    }
}
