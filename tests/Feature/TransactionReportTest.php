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
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionReportTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $kasirKemang;

    private User $dapurKemang;

    private Branch $kemang;

    private Branch $dago;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->owner = User::query()->where('email', 'admin@ros.test')->firstOrFail();
        $this->kasirKemang = User::query()->where('email', 'kasir.kemang@ros.test')->firstOrFail();
        $this->dapurKemang = User::query()->where('email', 'dapur.kemang@ros.test')->firstOrFail();
        $this->kemang = Branch::query()->where('slug', 'kemang')->firstOrFail();
        $this->dago = Branch::query()->where('slug', 'dago')->firstOrFail();
    }

    public function test_daily_weekly_monthly_and_yearly_reports_aggregate_only_paid_sessions(): void
    {
        $coffee = MenuItem::query()->where('slug', 'es-kopi-susu-gula-aren')->firstOrFail();
        $nasi = MenuItem::query()->where('slug', 'nasi-goreng-kecombrang')->firstOrFail();

        $kemangTable = DiningTable::query()->where('branch_id', $this->kemang->id)->firstOrFail();
        $dagoTable = DiningTable::query()->where('branch_id', $this->dago->id)->firstOrFail();

        $today = CarbonImmutable::create(2026, 6, 15, 13, 0, 0, config('app.timezone'));
        $sameWeek = CarbonImmutable::create(2026, 6, 17, 15, 0, 0, config('app.timezone'));
        $sameMonthOtherWeek = CarbonImmutable::create(2026, 6, 25, 19, 0, 0, config('app.timezone'));
        $sameYearOtherMonth = CarbonImmutable::create(2026, 3, 10, 12, 0, 0, config('app.timezone'));
        $lastYear = CarbonImmutable::create(2025, 6, 15, 13, 0, 0, config('app.timezone'));

        $this->createPaidSession($this->kemang, $kemangTable, $this->kasirKemang, $coffee, 2, 100000, PaymentMethod::Qris, $today);
        $this->createPaidSession($this->kemang, $kemangTable, $this->kasirKemang, $nasi, 1, 50000, PaymentMethod::Cash, $sameWeek);
        $this->createPaidSession($this->kemang, $kemangTable, $this->kasirKemang, $coffee, 3, 150000, PaymentMethod::Debit, $sameMonthOtherWeek);
        $this->createPaidSession($this->kemang, $kemangTable, $this->kasirKemang, $nasi, 4, 200000, PaymentMethod::Transfer, $sameYearOtherMonth);
        $this->createPaidSession($this->kemang, $kemangTable, $this->kasirKemang, $coffee, 1, 80000, PaymentMethod::Cash, $lastYear);

        // Rejected / closed session without payment must not count as revenue
        TableSession::query()->create([
            'branch_id' => $this->kemang->id,
            'dining_table_id' => $kemangTable->id,
            'status' => TableSessionStatus::Closed,
            'payment_method' => null,
            'paid_amount' => null,
            'opened_at' => $today->subMinutes(10),
            'closed_at' => $today,
            'closed_by' => $this->kasirKemang->id,
        ]);

        // Separate Dago transaction on $today for branch isolation checks
        $this->createPaidSession($this->dago, $dagoTable, $this->owner, $nasi, 2, 120000, PaymentMethod::Qris, $today);

        // Daily (2026-06-15) for Kemang = 100.000
        $daily = $this->actingAs($this->kasirKemang)->get(route('staff.reports.index', [
            'period' => 'daily',
            'date' => '2026-06-15',
            'scope' => 'all', // Branch-bound user must stay locked to Kemang
        ]));
        $daily->assertOk();
        $daily->assertSee('Rp 100.000');
        $daily->assertDontSee('Rp 120.000');

        // Weekly (2026-06-15 .. 2026-06-21) for Kemang = 150.000
        $weekly = $this->actingAs($this->kasirKemang)->get(route('staff.reports.index', [
            'period' => 'weekly',
            'date' => '2026-06-15',
        ]));
        $weekly->assertOk();
        $weekly->assertSee('Rp 150.000');

        // Monthly (2026-06) for Kemang = 300.000
        $monthly = $this->actingAs($this->kasirKemang)->get(route('staff.reports.index', [
            'period' => 'monthly',
            'month' => '2026-06',
        ]));
        $monthly->assertOk();
        $monthly->assertSee('Rp 300.000');

        // Yearly (2026) for Kemang = 500.000 (excludes 2025's 80.000)
        $yearly = $this->actingAs($this->kasirKemang)->get(route('staff.reports.index', [
            'period' => 'yearly',
            'year' => '2026',
        ]));
        $yearly->assertOk();
        $yearly->assertSee('Rp 500.000');

        // Global Owner with scope=all on daily (2026-06-15) = Kemang 100.000 + Dago 120.000 = 220.000
        $allBranches = $this->actingAs($this->owner)->get(route('staff.reports.index', [
            'period' => 'daily',
            'date' => '2026-06-15',
            'scope' => 'all',
        ]));
        $allBranches->assertOk();
        $allBranches->assertSee('Rp 220.000');
    }

    public function test_csv_export_downloads_settled_transactions_and_rbac_blocks_unauthorized_roles(): void
    {
        $coffee = MenuItem::query()->where('slug', 'es-kopi-susu-gula-aren')->firstOrFail();
        $kemangTable = DiningTable::query()->where('branch_id', $this->kemang->id)->firstOrFail();
        $today = CarbonImmutable::create(2026, 7, 1, 14, 30, 0, config('app.timezone'));

        $session = $this->createPaidSession($this->kemang, $kemangTable, $this->kasirKemang, $coffee, 2, 75000, PaymentMethod::Qris, $today);

        $export = $this->actingAs($this->kasirKemang)->get(route('staff.reports.export', [
            'period' => 'daily',
            'date' => '2026-07-01',
        ]));
        $export->assertOk();
        $export->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $content = $export->streamedContent();
        $this->assertStringContainsString($session->session_code, $content);
        $this->assertStringContainsString('75000', $content);

        // Kitchen staff without reports.view gets 403
        $this->actingAs($this->dapurKemang)->get(route('staff.reports.index'))->assertForbidden();
        $this->actingAs($this->dapurKemang)->get(route('staff.reports.export'))->assertForbidden();
    }

    private function createPaidSession(
        Branch $branch,
        DiningTable $table,
        User $staff,
        MenuItem $menuItem,
        int $qty,
        int $paidAmount,
        PaymentMethod $method,
        CarbonImmutable $closedAt,
    ): TableSession {
        $session = TableSession::query()->create([
            'branch_id' => $branch->id,
            'dining_table_id' => $table->id,
            'status' => TableSessionStatus::Closed,
            'payment_method' => $method,
            'paid_amount' => $paidAmount,
            'opened_at' => $closedAt->subMinutes(30),
            'verified_at' => $closedAt->subMinutes(28),
            'verified_by' => $staff->id,
            'closed_at' => $closedAt,
            'closed_by' => $staff->id,
        ]);

        $order = Order::query()->create([
            'branch_id' => $branch->id,
            'dining_table_id' => $table->id,
            'table_session_id' => $session->id,
            'status' => OrderStatus::Served,
            'device_hash' => hash('sha256', 'test-device'),
            'subtotal' => (int) round($paidAmount / 1.15),
            'tax_amount' => (int) round($paidAmount * 0.1 / 1.15),
            'service_charge_amount' => $paidAmount - (int) round($paidAmount / 1.15) - (int) round($paidAmount * 0.1 / 1.15),
            'total_amount' => $paidAmount,
            'approved_by' => $staff->id,
            'approved_at' => $closedAt->subMinutes(28),
        ]);

        $order->items()->create([
            'menu_item_id' => $menuItem->id,
            'item_name' => $menuItem->name,
            'unit_price' => (int) round($paidAmount / $qty),
            'quantity' => $qty,
            'line_total' => $paidAmount,
        ]);

        return $session;
    }
}
