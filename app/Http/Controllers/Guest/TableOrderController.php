<?php

namespace App\Http\Controllers\Guest;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\PlaceGuestOrderRequest;
use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\MenuCategory;
use App\Models\Order;
use App\Models\TableSession;
use App\Services\BrandConfigService;
use App\Services\OrderService;
use App\Services\TableSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class TableOrderController extends Controller
{
    public function __construct(
        private readonly BrandConfigService $brandConfig,
        private readonly TableSessionService $tableSessions,
        private readonly OrderService $orders,
    ) {}

    public function show(Request $request, Branch $branch, string $qrToken): Response
    {
        $table = $this->resolveTable($branch, $qrToken);
        $device = $this->tableSessions->resolveDeviceHash($request);
        $session = $this->tableSessions->findOpenSession($table);
        $isVerifiedDevice = $this->tableSessions->isDeviceVerifiedForSession($session, $device['hash']);

        $categories = MenuCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->with([
                'items' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
                'items.branchSettings' => fn ($q) => $q->where('branch_id', $branch->id),
            ])
            ->get()
            ->filter(fn (MenuCategory $cat): bool => $cat->items->isNotEmpty())
            ->values();

        $visibleOrdersCount = $this->visibleSessionOrders($session, $device['hash'])->count();

        $response = response()->view('guest.menu', [
            'brand' => $this->brandConfig->resolveForBranch($branch),
            'branch' => $branch,
            'table' => $table,
            'session' => $session,
            'isOpen' => $branch->isCurrentlyOpen(),
            'isVerifiedDevice' => $isVerifiedDevice,
            'categories' => $categories,
            'visibleOrdersCount' => $visibleOrdersCount,
        ]);

        return $device['isNew']
            ? $response->withCookie($this->tableSessions->makeDeviceCookie($device['rawToken']))
            : $response;
    }

    public function storeOrder(PlaceGuestOrderRequest $request, Branch $branch, string $qrToken): RedirectResponse
    {
        $table = $this->resolveTable($branch, $qrToken);
        $device = $this->tableSessions->resolveDeviceHash($request);

        $order = $this->orders->placeGuestOrder(
            branch: $branch,
            table: $table,
            deviceHash: $device['hash'],
            requestedItems: $request->validated('items'),
            guestName: $request->validated('guest_name'),
            customerNote: $request->validated('customer_note'),
        );

        $message = $order->status === OrderStatus::SentToKitchen
            ? 'Pesanan #'.$order->order_number.' langsung diteruskan ke dapur.'
            : 'Pesanan #'.$order->order_number.' diterima dan sedang menunggu konfirmasi staf.';

        $redirect = redirect()
            ->route('guest.table.orders', ['branch' => $branch->slug, 'qrToken' => $table->qr_token])
            ->with('status', $message);

        return $device['isNew']
            ? $redirect->withCookie($this->tableSessions->makeDeviceCookie($device['rawToken']))
            : $redirect;
    }

    public function orders(Request $request, Branch $branch, string $qrToken): Response
    {
        $payload = $this->buildOrdersViewData($request, $branch, $qrToken);

        $response = response()->view('guest.orders', $payload['view']);

        return $payload['device']['isNew']
            ? $response->withCookie($this->tableSessions->makeDeviceCookie($payload['device']['rawToken']))
            : $response;
    }

    public function ordersLivePartial(Request $request, Branch $branch, string $qrToken): Response
    {
        $payload = $this->buildOrdersViewData($request, $branch, $qrToken);
        $digest = $payload['view']['digest'];

        if ($request->header('X-ROS-Digest') === $digest) {
            return response()->noContent();
        }

        return response()
            ->view('guest._orders-live', $payload['view'])
            ->header('X-ROS-Digest', $digest);
    }

    private function buildOrdersViewData(Request $request, Branch $branch, string $qrToken): array
    {
        $table = $this->resolveTable($branch, $qrToken);
        $device = $this->tableSessions->resolveDeviceHash($request);
        $session = $this->tableSessions->findOpenSession($table);
        $isVerifiedDevice = $this->tableSessions->isDeviceVerifiedForSession($session, $device['hash']);
        $visibleOrders = $this->visibleSessionOrders($session, $device['hash']);
        $billSummary = $this->summarizeVisibleBill($visibleOrders, $isVerifiedDevice ? $session : null);

        $digest = sha1(implode('|', [
            $session?->status?->value ?? 'none',
            $isVerifiedDevice ? '1' : '0',
            $visibleOrders->map(fn (Order $o): string => $o->id.':'.$o->status->value)->implode(','),
            $billSummary['total'],
        ]));

        return [
            'device' => $device,
            'view' => [
                'brand' => $this->brandConfig->resolveForBranch($branch),
                'branch' => $branch,
                'table' => $table,
                'session' => $session,
                'isVerifiedDevice' => $isVerifiedDevice,
                'orders' => $visibleOrders,
                'billSummary' => $billSummary,
                'hasForeignActiveSession' => $session !== null && ! $isVerifiedDevice && $visibleOrders->isEmpty(),
                'digest' => $digest,
            ],
        ];
    }

    private function resolveTable(Branch $branch, string $qrToken): DiningTable
    {
        abort_unless($branch->is_active, 404);

        return DiningTable::query()
            ->where('branch_id', $branch->id)
            ->where('qr_token', $qrToken)
            ->where('is_active', true)
            ->firstOrFail();
    }

    private function visibleSessionOrders(?TableSession $session, string $deviceHash): Collection
    {
        if (! $session) {
            return collect();
        }

        $query = $session->orders()->with('items');

        // Restrict bill visibility so unverified devices cannot inspect an active table bill.
        if (! $this->tableSessions->isDeviceVerifiedForSession($session, $deviceHash)) {
            $query->where('device_hash', $deviceHash);
        }

        $orders = $query->get();
        $orders->each->setRelation('tableSession', $session);

        return $orders;
    }

    private function summarizeVisibleBill(Collection $orders, ?TableSession $verifiedSession): array
    {
        if ($verifiedSession) {
            return [
                'subtotal' => $verifiedSession->subtotalBill(),
                'tax' => $verifiedSession->taxBill(),
                'service' => $verifiedSession->serviceChargeBill(),
                'total' => $verifiedSession->totalBill(),
            ];
        }

        $billable = $orders->filter(fn (Order $o): bool => $o->status->isBillable());

        return [
            'subtotal' => (int) $billable->sum('subtotal'),
            'tax' => (int) $billable->sum('tax_amount'),
            'service' => (int) $billable->sum('service_charge_amount'),
            'total' => (int) $billable->sum('total_amount'),
        ];
    }
}
