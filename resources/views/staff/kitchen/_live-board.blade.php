@php
    $columns = [
        [
            'title' => 'Masuk Dapur',
            'orders' => $sentOrders,
            'nextStatus' => \App\Enums\OrderStatus::Preparing,
            'btnLabel' => 'Mulai Masak',
            'btnVariant' => 'primary',
            'tone' => 'info',
        ],
        [
            'title' => 'Sedang Dimasak',
            'orders' => $preparingOrders,
            'nextStatus' => \App\Enums\OrderStatus::Ready,
            'btnLabel' => 'Tandai Siap Saji',
            'btnVariant' => 'warn',
            'tone' => 'warn',
        ],
        [
            'title' => 'Siap Saji',
            'orders' => $readyOrders,
            'nextStatus' => \App\Enums\OrderStatus::Served,
            'btnLabel' => 'Sudah Diantar ke Meja',
            'btnVariant' => 'secondary',
            'tone' => 'accent',
        ],
    ];
@endphp

<div class="grid gap-5 md:grid-cols-3 items-start">
    @foreach ($columns as $col)
        <div class="nb-card p-4 space-y-3 bg-[#EAE4D7]">
            <div class="flex items-center justify-between border-b-2 border-[#1C1917] pb-2.5">
                <h2 class="text-base font-bold text-[#1C1917]">{{ $col['title'] }}</h2>
                <x-ui.badge :tone="$col['tone']">{{ $col['orders']->count() }}</x-ui.badge>
            </div>

            @forelse ($col['orders'] as $order)
                <x-order.ticket-card :order="$order" :currency="$brand['currency_symbol']">
                    <x-slot:actions>
                        <form method="POST" action="{{ route('staff.orders.status', $order) }}">
                            @csrf
                            <input type="hidden" name="status" value="{{ $col['nextStatus']->value }}">
                            <x-ui.button type="submit" :variant="$col['btnVariant']" size="sm" class="w-full">
                                {{ $col['btnLabel'] }}
                            </x-ui.button>
                        </form>
                    </x-slot:actions>
                </x-order.ticket-card>
            @empty
                <x-ui.empty-state title="Kosong" description="Belum ada tiket di tahap ini." />
            @endforelse
        </div>
    @endforeach
</div>
