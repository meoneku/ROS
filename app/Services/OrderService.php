<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\TableSessionStatus;
use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\TableSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly BrandConfigService $brandConfig,
        private readonly TableSessionService $tableSessions,
    ) {}

    public function placeGuestOrder(
        Branch $branch,
        DiningTable $table,
        string $deviceHash,
        array $requestedItems,
        ?string $guestName = null,
        ?string $customerNote = null,
    ): Order {
        if (! $branch->isCurrentlyOpen()) {
            throw ValidationException::withMessages([
                'order' => 'Restoran sedang di luar jam operasional. Pemesanan ditutup sementara.',
            ]);
        }

        if (! $table->is_active || $table->branch_id !== $branch->id) {
            throw ValidationException::withMessages([
                'order' => 'Meja tidak aktif atau tidak ditemukan di cabang ini.',
            ]);
        }

        return DB::transaction(function () use ($branch, $table, $deviceHash, $requestedItems, $guestName, $customerNote): Order {
            $itemIds = collect($requestedItems)->pluck('menu_item_id')->unique()->all();
            $menuItems = MenuItem::query()
                ->with(['branchSettings' => fn ($q) => $q->where('branch_id', $branch->id)])
                ->whereIn('id', $itemIds)
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            $totalQty = 0;
            $lineRows = [];

            foreach ($requestedItems as $entry) {
                $itemId = (int) $entry['menu_item_id'];
                $qty = (int) $entry['quantity'];
                $menuItem = $menuItems->get($itemId);

                if (! $menuItem || ! $menuItem->isAvailableForBranch($branch)) {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu menu yang dipilih sedang habis atau tidak tersedia di cabang ini.',
                    ]);
                }

                $unitPrice = $menuItem->effectivePriceForBranch($branch);
                $lineTotal = $unitPrice * $qty;

                $subtotal += $lineTotal;
                $totalQty += $qty;

                $lineRows[] = [
                    'menu_item_id' => $menuItem->id,
                    'item_name' => $menuItem->name,
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'line_total' => $lineTotal,
                    'notes' => isset($entry['notes']) ? trim((string) $entry['notes']) ?: null : null,
                ];
            }

            if ($lineRows === []) {
                throw ValidationException::withMessages([
                    'items' => 'Pilih minimal 1 menu sebelum mengirim pesanan.',
                ]);
            }

            $brand = $this->brandConfig->get();
            $taxAmount = (int) round($subtotal * ((float) $brand->tax_rate / 100));
            $serviceAmount = (int) round($subtotal * ((float) $brand->service_charge_rate / 100));
            $totalAmount = $subtotal + $taxAmount + $serviceAmount;

            $session = $this->tableSessions->findOpenSession($table);
            if (! $session) {
                $session = TableSession::query()->create([
                    'branch_id' => $branch->id,
                    'dining_table_id' => $table->id,
                    'status' => TableSessionStatus::PendingVerification,
                    'guest_name' => filled($guestName) ? trim($guestName) : null,
                    'opened_at' => now(),
                ]);
            } elseif (filled($guestName) && blank($session->guest_name)) {
                $session->update(['guest_name' => trim($guestName)]);
            }

            // Metode 1: verified device within limits skips manual review; others wait for staff approval.
            $isDifferentDevice = false;
            $requiresAnomalyReview = false;
            $reviewReason = null;

            if ($session->status === TableSessionStatus::Active) {
                if ($this->tableSessions->isDeviceVerifiedForSession($session, $deviceHash)) {
                    $exceedsAmount = $totalAmount > $branch->auto_approve_max_amount;
                    $exceedsQty = $totalQty > $branch->auto_approve_max_qty;

                    if ($exceedsAmount || $exceedsQty) {
                        $status = OrderStatus::PendingApproval;
                        $requiresAnomalyReview = true;
                        $reviewReason = 'Anomali order: melebihi batas otomatis cabang (nominal/jumlah porsi)';
                    } else {
                        $status = OrderStatus::SentToKitchen;
                    }
                } else {
                    $status = OrderStatus::PendingApproval;
                    $isDifferentDevice = true;
                    $reviewReason = 'Perangkat berbeda memesan saat sesi meja sedang aktif';
                }
            } else {
                $status = OrderStatus::PendingApproval;
                $reviewReason = 'Pesanan pertama meja - verifikasi keberadaan tamu di lokasi';
            }

            $order = Order::query()->create([
                'branch_id' => $branch->id,
                'dining_table_id' => $table->id,
                'table_session_id' => $session->id,
                'status' => $status,
                'device_hash' => $deviceHash,
                'is_different_device' => $isDifferentDevice,
                'requires_anomaly_review' => $requiresAnomalyReview,
                'review_reason' => $reviewReason,
                'customer_note' => filled($customerNote) ? trim($customerNote) : null,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'service_charge_amount' => $serviceAmount,
                'total_amount' => $totalAmount,
            ]);

            $order->items()->createMany($lineRows);

            return $order->load(['items', 'tableSession', 'diningTable']);
        });
    }

    public function approveOrder(Order $order, User $staff): Order
    {
        return DB::transaction(function () use ($order, $staff): Order {
            $order->refresh();

            if ($order->status !== OrderStatus::PendingApproval) {
                return $order;
            }

            $order->update([
                'status' => OrderStatus::SentToKitchen,
                'approved_by' => $staff->id,
                'approved_at' => now(),
            ]);

            $session = $order->tableSession()->lockForUpdate()->first();
            if ($session && $session->status === TableSessionStatus::PendingVerification) {
                $session->update([
                    'status' => TableSessionStatus::Active,
                    'verified_device_hash' => $order->device_hash,
                    'verified_at' => now(),
                    'verified_by' => $staff->id,
                ]);
            }

            return $order->fresh(['items', 'tableSession', 'diningTable']);
        });
    }

    public function rejectOrder(Order $order, User $staff, string $reason): Order
    {
        return DB::transaction(function () use ($order, $staff, $reason): Order {
            $order->refresh();

            if ($order->status !== OrderStatus::PendingApproval) {
                return $order;
            }

            $order->update([
                'status' => OrderStatus::Rejected,
                'rejected_by' => $staff->id,
                'rejected_at' => now(),
                'rejection_reason' => trim($reason) ?: 'Ditolak oleh staf (tamu tidak di meja)',
            ]);

            $session = $order->tableSession()->lockForUpdate()->first();
            if ($session && $session->status === TableSessionStatus::PendingVerification) {
                $hasRemainingBillable = $session->orders()
                    ->whereNotIn('status', [OrderStatus::Rejected->value, OrderStatus::Cancelled->value])
                    ->exists();

                if (! $hasRemainingBillable) {
                    $session->update([
                        'status' => TableSessionStatus::Closed,
                        'verified_device_hash' => null,
                        'closed_at' => now(),
                        'closed_by' => $staff->id,
                    ]);
                }
            }

            return $order->fresh(['items', 'tableSession', 'diningTable']);
        });
    }

    public function advanceKitchenStatus(Order $order, OrderStatus $nextStatus): Order
    {
        $allowed = $order->status->nextKitchenTransitions();

        if (! in_array($nextStatus, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => 'Perubahan status dapur tidak valid dari '.$order->status->label().'.',
            ]);
        }

        $order->update(['status' => $nextStatus]);

        return $order->fresh();
    }
}
