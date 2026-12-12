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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestOrderSecurityTest extends TestCase
{
    use RefreshDatabase;

    private Branch $kemang;

    private DiningTable $table01;

    private MenuItem $coffee;

    private User $cashierKemang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->kemang = Branch::query()->where('slug', 'kemang')->firstOrFail();
        $this->table01 = DiningTable::query()
            ->where('branch_id', $this->kemang->id)
            ->where('number', '01')
            ->firstOrFail();
        $this->coffee = MenuItem::query()->where('slug', 'es-kopi-susu-gula-aren')->firstOrFail();
        $this->cashierKemang = User::query()->where('email', 'kasir.kemang@ros.test')->firstOrFail();
    }

    public function test_first_order_requires_staff_approval_and_approval_binds_guest_device(): void
    {
        $guestToken = str_repeat('g', 40);

        $response = $this->withCookie(TableSessionService::DEVICE_COOKIE_NAME, $guestToken)
            ->post(route('guest.table.order', ['branch' => $this->kemang->slug, 'qrToken' => $this->table01->qr_token]), [
                'guest_name' => 'Andi',
                'items' => [
                    ['menu_item_id' => $this->coffee->id, 'quantity' => 2],
                ],
            ]);

        $response->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame(OrderStatus::PendingApproval, $order->status);
        $this->assertFalse($order->is_different_device);

        $session = $order->tableSession;
        $this->assertSame(TableSessionStatus::PendingVerification, $session->status);
        $this->assertNull($session->verified_device_hash);

        // Staff approves first order -> sent to kitchen & locks session to guest's device hash
        $this->actingAs($this->cashierKemang)
            ->post(route('staff.orders.approve', $order))
            ->assertRedirect();

        $order->refresh();
        $session->refresh();

        $this->assertSame(OrderStatus::SentToKitchen, $order->status);
        $this->assertSame(TableSessionStatus::Active, $session->status);
        $this->assertSame($order->device_hash, $session->verified_device_hash);

        // Subsequent order from SAME verified device goes straight to kitchen
        $this->withCookie(TableSessionService::DEVICE_COOKIE_NAME, $guestToken)
            ->post(route('guest.table.order', ['branch' => $this->kemang->slug, 'qrToken' => $this->table01->qr_token]), [
                'items' => [
                    ['menu_item_id' => $this->coffee->id, 'quantity' => 1],
                ],
            ])
            ->assertRedirect();

        $secondOrder = Order::query()->latest('id')->firstOrFail();
        $this->assertSame(OrderStatus::SentToKitchen, $secondOrder->status);
        $this->assertFalse($secondOrder->is_different_device);
    }

    public function test_anomaly_guard_forces_approval_even_for_verified_device(): void
    {
        $guestToken = str_repeat('v', 40);

        $this->withCookie(TableSessionService::DEVICE_COOKIE_NAME, $guestToken)
            ->post(route('guest.table.order', ['branch' => $this->kemang->slug, 'qrToken' => $this->table01->qr_token]), [
                'items' => [['menu_item_id' => $this->coffee->id, 'quantity' => 1]],
            ]);

        $firstOrder = Order::query()->firstOrFail();
        $this->actingAs($this->cashierKemang)->post(route('staff.orders.approve', $firstOrder));

        // Kemang max qty = 10; ordering 12 must trigger anomaly review
        $this->withCookie(TableSessionService::DEVICE_COOKIE_NAME, $guestToken)
            ->post(route('guest.table.order', ['branch' => $this->kemang->slug, 'qrToken' => $this->table01->qr_token]), [
                'items' => [['menu_item_id' => $this->coffee->id, 'quantity' => 12]],
            ])
            ->assertRedirect();

        $anomalyOrder = Order::query()->latest('id')->firstOrFail();
        $this->assertSame(OrderStatus::PendingApproval, $anomalyOrder->status);
        $this->assertTrue($anomalyOrder->requires_anomaly_review);
    }

    public function test_different_device_is_flagged_held_and_cannot_snoop_active_table_bill(): void
    {
        $guestToken = str_repeat('a', 40);
        $outsiderToken = str_repeat('z', 40);

        $this->withCookie(TableSessionService::DEVICE_COOKIE_NAME, $guestToken)
            ->post(route('guest.table.order', ['branch' => $this->kemang->slug, 'qrToken' => $this->table01->qr_token]), [
                'guest_name' => 'Tamu Sah',
                'items' => [['menu_item_id' => $this->coffee->id, 'quantity' => 1]],
            ]);

        $firstOrder = Order::query()->firstOrFail();
        $this->actingAs($this->cashierKemang)->post(route('staff.orders.approve', $firstOrder));

        // Simulate separate browser session for the outsider device
        $this->flushSession();

        // Outsider on another device tries to view table's bill tracker -> must NOT see Tamu Sah's order
        $tracker = $this->withCookie(TableSessionService::DEVICE_COOKIE_NAME, $outsiderToken)
            ->get(route('guest.table.orders', ['branch' => $this->kemang->slug, 'qrToken' => $this->table01->qr_token]));

        $tracker->assertOk();
        $tracker->assertDontSee($firstOrder->order_number);
        $tracker->assertSee('Meja Sedang Digunakan oleh Perangkat Lain');

        // Outsider submits prank order -> held in pending_approval & flagged is_different_device
        $this->withCookie(TableSessionService::DEVICE_COOKIE_NAME, $outsiderToken)
            ->post(route('guest.table.order', ['branch' => $this->kemang->slug, 'qrToken' => $this->table01->qr_token]), [
                'items' => [['menu_item_id' => $this->coffee->id, 'quantity' => 2]],
            ])
            ->assertRedirect();

        $prankOrder = Order::query()->latest('id')->firstOrFail();
        $this->assertSame(OrderStatus::PendingApproval, $prankOrder->status);
        $this->assertTrue($prankOrder->is_different_device);
    }

    public function test_rejecting_prank_first_order_closes_pending_session(): void
    {
        $outsiderToken = str_repeat('p', 40);

        $this->withCookie(TableSessionService::DEVICE_COOKIE_NAME, $outsiderToken)
            ->post(route('guest.table.order', ['branch' => $this->kemang->slug, 'qrToken' => $this->table01->qr_token]), [
                'items' => [['menu_item_id' => $this->coffee->id, 'quantity' => 1]],
            ]);

        $order = Order::query()->firstOrFail();

        $this->actingAs($this->cashierKemang)
            ->post(route('staff.orders.reject', $order), [
                'rejection_reason' => 'Meja kosong / order iseng',
            ])
            ->assertRedirect();

        $order->refresh();
        $session = $order->tableSession->fresh();

        $this->assertSame(OrderStatus::Rejected, $order->status);
        $this->assertSame(TableSessionStatus::Closed, $session->status);
        $this->assertNull($session->verified_device_hash);
    }

    public function test_closing_table_session_invalidates_previous_verified_device(): void
    {
        $guestToken = str_repeat('c', 40);

        $this->withCookie(TableSessionService::DEVICE_COOKIE_NAME, $guestToken)
            ->post(route('guest.table.order', ['branch' => $this->kemang->slug, 'qrToken' => $this->table01->qr_token]), [
                'items' => [['menu_item_id' => $this->coffee->id, 'quantity' => 1]],
            ]);

        $firstOrder = Order::query()->firstOrFail();
        $this->actingAs($this->cashierKemang)->post(route('staff.orders.approve', $firstOrder));

        $session = $firstOrder->tableSession->fresh();
        $this->actingAs($this->cashierKemang)
            ->post(route('staff.sessions.close', $session), [
                'payment_method' => PaymentMethod::Qris->value,
                'paid_amount' => $session->totalBill(),
            ])
            ->assertRedirect(route('staff.dashboard'));

        $session->refresh();
        $this->assertSame(TableSessionStatus::Closed, $session->status);
        $this->assertNull($session->verified_device_hash);

        // Same device scanning again later must start a fresh pending_verification order
        $this->withCookie(TableSessionService::DEVICE_COOKIE_NAME, $guestToken)
            ->post(route('guest.table.order', ['branch' => $this->kemang->slug, 'qrToken' => $this->table01->qr_token]), [
                'items' => [['menu_item_id' => $this->coffee->id, 'quantity' => 1]],
            ])
            ->assertRedirect();

        $newOrder = Order::query()->latest('id')->firstOrFail();
        $this->assertNotSame($session->id, $newOrder->table_session_id);
        $this->assertSame(OrderStatus::PendingApproval, $newOrder->status);
    }

    public function test_closed_branch_blocks_guest_order_submission(): void
    {
        $this->kemang->update(['is_open_override' => false]);

        $response = $this->post(route('guest.table.order', ['branch' => $this->kemang->slug, 'qrToken' => $this->table01->qr_token]), [
            'items' => [['menu_item_id' => $this->coffee->id, 'quantity' => 1]],
        ]);

        $response->assertSessionHasErrors('order');
        $this->assertSame(0, Order::query()->count());
    }

    public function test_live_partial_endpoints_sync_updates_without_full_page_reload(): void
    {
        $guestToken = str_repeat('s', 40);
        $kitchenKemang = User::query()->where('email', 'dapur.kemang@ros.test')->firstOrFail();

        $this->withCookie(TableSessionService::DEVICE_COOKIE_NAME, $guestToken)
            ->post(route('guest.table.order', ['branch' => $this->kemang->slug, 'qrToken' => $this->table01->qr_token]), [
                'guest_name' => 'Rina',
                'items' => [['menu_item_id' => $this->coffee->id, 'quantity' => 2]],
            ])
            ->assertRedirect();

        $order = Order::query()->firstOrFail();

        // Staff dashboard live partial returns 200 with order card & digest header, then 204 when unchanged
        $dashPartial = $this->actingAs($this->cashierKemang)->get(route('staff.dashboard.live'));
        $dashPartial->assertOk();
        $dashPartial->assertSee($order->order_number);
        $dashDigest = $dashPartial->headers->get('X-ROS-Digest');
        $this->assertNotEmpty($dashDigest);

        $this->actingAs($this->cashierKemang)
            ->withHeader('X-ROS-Digest', $dashDigest)
            ->get(route('staff.dashboard.live'))
            ->assertNoContent();

        // Approve order -> Kitchen live partial and Guest orders live partial reflect new state
        $this->actingAs($this->cashierKemang)->post(route('staff.orders.approve', $order));

        $kdsPartial = $this->actingAs($kitchenKemang)->get(route('staff.kitchen.live'));
        $kdsPartial->assertOk();
        $kdsPartial->assertSee($order->order_number);
        $kdsDigest = $kdsPartial->headers->get('X-ROS-Digest');

        $this->actingAs($kitchenKemang)
            ->withHeader('X-ROS-Digest', $kdsDigest)
            ->get(route('staff.kitchen.live'))
            ->assertNoContent();

        $guestPartial = $this->withCookie(TableSessionService::DEVICE_COOKIE_NAME, $guestToken)
            ->get(route('guest.table.orders-live', ['branch' => $this->kemang->slug, 'qrToken' => $this->table01->qr_token]));
        $guestPartial->assertOk();
        $guestPartial->assertSee('Masuk Dapur');
        $guestDigest = $guestPartial->headers->get('X-ROS-Digest');

        $this->withCookie(TableSessionService::DEVICE_COOKIE_NAME, $guestToken)
            ->withHeader('X-ROS-Digest', $guestDigest)
            ->get(route('guest.table.orders-live', ['branch' => $this->kemang->slug, 'qrToken' => $this->table01->qr_token]))
            ->assertNoContent();
    }

    public function test_cash_payment_calculates_change_and_rejects_underpayment(): void
    {
        $guestToken = str_repeat('m', 40);

        $this->withCookie(TableSessionService::DEVICE_COOKIE_NAME, $guestToken)
            ->post(route('guest.table.order', ['branch' => $this->kemang->slug, 'qrToken' => $this->table01->qr_token]), [
                'items' => [['menu_item_id' => $this->coffee->id, 'quantity' => 1]],
            ]);

        $order = Order::query()->firstOrFail();
        $this->actingAs($this->cashierKemang)->post(route('staff.orders.approve', $order));

        $session = $order->tableSession->fresh();
        $bill = $session->totalBill();

        $showPage = $this->actingAs($this->cashierKemang)->get(route('staff.sessions.show', $session));
        $showPage->assertOk();
        $showPage->assertSee('Bayar');
        $showPage->assertSee('Kembalian');

        // Underpayment in Cash must fail validation
        $this->actingAs($this->cashierKemang)
            ->post(route('staff.sessions.close', $session), [
                'payment_method' => PaymentMethod::Cash->value,
                'paid_amount' => $bill - 1000,
            ])
            ->assertSessionHasErrors('paid_amount');

        // Overpayment (e.g. Rp 100.000) records net paid_amount = bill, cash_received = 100000, change_amount = 100000 - bill
        $tendered = 100000;
        $expectedChange = $tendered - $bill;

        $payRes = $this->actingAs($this->cashierKemang)
            ->post(route('staff.sessions.close', $session), [
                'payment_method' => PaymentMethod::Cash->value,
                'paid_amount' => $tendered,
            ]);

        $payRes->assertRedirect(route('staff.dashboard'));
        $payRes->assertSessionHas('status', function (string $msg) use ($expectedChange): bool {
            return str_contains($msg, 'Kembalian: Rp '.number_format($expectedChange, 0, ',', '.'));
        });

        $session->refresh();
        $this->assertSame($bill, $session->paid_amount);
        $this->assertSame($tendered, $session->cash_received);
        $this->assertSame($expectedChange, $session->change_amount);

        $closedPage = $this->actingAs($this->cashierKemang)->get(route('staff.sessions.show', $session));
        $closedPage->assertOk();
        $closedPage->assertSee('Uang Diterima: Rp '.number_format($tendered, 0, ',', '.'));
        $closedPage->assertSee('Kembalian: Rp '.number_format($expectedChange, 0, ',', '.'));
    }
}
