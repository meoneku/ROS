@props([
    'order',
    'currency' => 'Rp',
    'showTable' => true,
])

<x-ui.card variant="sm" padding="p-4" {{ $attributes }}>
    <div class="flex flex-wrap items-start justify-between gap-2 border-b-2 border-[#1C1917] pb-2.5">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($showTable && $order->diningTable)
                    <x-ui.badge tone="solid">Meja {{ $order->diningTable->number }}</x-ui.badge>
                @endif
                <span class="font-mono text-xs font-bold text-[#1C1917]">#{{ $order->order_number }}</span>
            </div>
            <p class="mt-1 text-xs text-[#57534E]">
                {{ $order->created_at?->format('H:i') }}
                @if ($order->tableSession?->guest_name)
                    &middot; Tamu: <strong class="text-[#1C1917]">{{ $order->tableSession->guest_name }}</strong>
                @endif
            </p>
        </div>

        <x-ui.badge :tone="$order->status->badgeTone()">
            {{ $order->status->label() }}
        </x-ui.badge>
    </div>

    @if ($order->is_different_device || $order->requires_anomaly_review || $order->review_reason)
        <div class="mt-2.5 flex flex-wrap gap-1.5">
            @if ($order->is_different_device)
                <x-ui.badge tone="danger">PERANGKAT BERBEDA</x-ui.badge>
            @endif
            @if ($order->requires_anomaly_review)
                <x-ui.badge tone="warn">ANOMALI ORDER</x-ui.badge>
            @endif
            @if ($order->review_reason && $order->status === \App\Enums\OrderStatus::PendingApproval)
                <span class="text-xs font-medium text-[#57534E]">{{ $order->review_reason }}</span>
            @endif
        </div>
    @endif

    <ul class="mt-3 space-y-1.5 text-sm">
        @foreach ($order->items as $item)
            <li class="flex items-start justify-between gap-2">
                <div>
                    <span class="font-mono font-bold">{{ $item->quantity }}x</span>
                    <span class="font-medium">{{ $item->item_name }}</span>
                    @if ($item->notes)
                        <p class="text-xs text-[#57534E] italic">Catatan: {{ $item->notes }}</p>
                    @endif
                </div>
                <span class="font-mono text-xs font-bold shrink-0">
                    {{ $currency }} {{ number_format($item->line_total, 0, ',', '.') }}
                </span>
            </li>
        @endforeach
    </ul>

    @if ($order->customer_note)
        <div class="mt-2.5 border-2 border-[#1C1917] bg-[#F7E8CF] px-2.5 py-1.5 text-xs">
            <strong>Catatan meja:</strong> {{ $order->customer_note }}
        </div>
    @endif

    @if ($order->rejection_reason)
        <div class="mt-2.5 border-2 border-[#1C1917] bg-[#F5DDD6] px-2.5 py-1.5 text-xs">
            <strong>Alasan ditolak:</strong> {{ $order->rejection_reason }}
        </div>
    @endif

    <div class="mt-3 flex items-center justify-between border-t-2 border-[#1C1917] pt-2.5 text-sm font-bold">
        <span>Total (+Pajak &amp; Layanan)</span>
        <span class="font-mono">{{ $currency }} {{ number_format($order->total_amount, 0, ',', '.') }}</span>
    </div>

    @if (isset($actions))
        <div class="mt-3 pt-2.5 border-t-2 border-dashed border-[#1C1917]">
            {{ $actions }}
        </div>
    @endif
</x-ui.card>
