<?php

namespace App\Http\Controllers\Staff;

use App\Enums\OrderStatus;
use App\Http\Controllers\Concerns\AuthorizesBranchAccess;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderManagementController extends Controller
{
    use AuthorizesBranchAccess;

    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function approve(Request $request, Order $order): RedirectResponse
    {
        $order->loadMissing('branch');
        $this->authorizeBranch($request, $order->branch);
        abort_unless($request->user()->hasPermission('orders.verify'), 403);

        $this->orderService->approveOrder($order, $request->user());

        return back()->with('status', 'Pesanan #'.$order->order_number.' disetujui dan dikirim ke dapur.');
    }

    public function reject(Request $request, Order $order): RedirectResponse
    {
        $order->loadMissing('branch');
        $this->authorizeBranch($request, $order->branch);
        abort_unless($request->user()->hasPermission('orders.verify'), 403);

        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:200'],
        ]);

        $reason = $validated['rejection_reason'] ?? 'Tamu tidak ditemukan di meja / order tidak valid';
        $this->orderService->rejectOrder($order, $request->user(), $reason);

        return back()->with('status', 'Pesanan #'.$order->order_number.' ditolak.');
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $order->loadMissing('branch');
        $this->authorizeBranch($request, $order->branch);
        abort_unless($request->user()->hasAnyPermission('orders.kitchen', 'orders.verify'), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ]);

        $nextStatus = OrderStatus::from($validated['status']);
        $this->orderService->advanceKitchenStatus($order, $nextStatus);

        return back()->with('status', 'Status #'.$order->order_number.' diperbarui ke '.$nextStatus->label().'.');
    }
}
