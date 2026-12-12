<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.card class="{{ $pendingOrders->isNotEmpty() ? 'bg-[#F7E8CF]' : '' }}">
            <p class="font-mono text-xs font-bold uppercase text-[#57534E]">Antrean Verifikasi</p>
            <p class="mt-1 font-mono text-3xl font-bold text-[#1C1917]">{{ $pendingOrders->count() }}</p>
        </x-ui.card>
        <x-ui.card>
            <p class="font-mono text-xs font-bold uppercase text-[#57534E]">Tiket Aktif Dapur</p>
            <p class="mt-1 font-mono text-3xl font-bold text-[#1C1917]">{{ $activeKitchenCount }}</p>
        </x-ui.card>
        <x-ui.card class="bg-[#DCE6DC]">
            <p class="font-mono text-xs font-bold uppercase text-[#57534E]">Omzet Lunas Hari Ini</p>
            <p class="mt-1 font-mono text-2xl sm:text-3xl font-bold text-[#1C1917]">
                {{ $brand['currency_symbol'] }} {{ number_format($todayPaidTotal, 0, ',', '.') }}
            </p>
        </x-ui.card>
    </div>

    <div class="grid gap-6 lg:grid-cols-12 items-start">
        <section class="lg:col-span-5 space-y-3">
            <div class="flex items-center justify-between border-b-2 border-[#1C1917] pb-2">
                <h2 class="text-lg font-bold text-[#1C1917]">Menunggu Konfirmasi</h2>
                <x-ui.badge tone="warn">{{ $pendingOrders->count() }} Order</x-ui.badge>
            </div>

            @forelse ($pendingOrders as $order)
                <x-order.ticket-card :order="$order" :currency="$brand['currency_symbol']">
                    @if (auth()->user()->hasPermission('orders.verify'))
                        <x-slot:actions>
                            <div class="space-y-2">
                                <form method="POST" action="{{ route('staff.orders.approve', $order) }}">
                                    @csrf
                                    <x-ui.button type="submit" size="sm" class="w-full">
                                        Setujui &amp; Kirim ke Dapur
                                    </x-ui.button>
                                </form>

                                <form method="POST" action="{{ route('staff.orders.reject', $order) }}" class="flex gap-2">
                                    @csrf
                                    <input
                                        type="text"
                                        name="rejection_reason"
                                        placeholder="Alasan tolak (opsional)"
                                        class="nb-input py-1 text-xs"
                                    >
                                    <x-ui.button type="submit" variant="danger" size="sm" class="shrink-0">
                                        Tolak
                                    </x-ui.button>
                                </form>
                            </div>
                        </x-slot:actions>
                    @endif
                </x-order.ticket-card>
            @empty
                <x-ui.empty-state
                    title="Tidak ada antrean konfirmasi"
                    description="Semua pesanan meja sudah ditangani atau langsung diteruskan dari perangkat terverifikasi."
                />
            @endforelse
        </section>

        <section class="lg:col-span-7 space-y-3">
            <div class="flex items-center justify-between border-b-2 border-[#1C1917] pb-2">
                <h2 class="text-lg font-bold text-[#1C1917]">Status Meja ({{ $activeBranch->name }})</h2>
                <span class="font-mono text-xs font-bold text-[#57534E]">{{ $tables->count() }} MEJA AKTIF</span>
            </div>

            <div class="grid gap-3.5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($tables as $table)
                    @php
                        $session = $table->activeSession;
                        $cardTone = match ($session?->status) {
                            \App\Enums\TableSessionStatus::Active => 'bg-[#DCE6DC]',
                            \App\Enums\TableSessionStatus::PendingVerification => 'bg-[#F7E8CF]',
                            default => 'bg-[#FFFDF8]',
                        };
                    @endphp
                    <x-ui.card variant="sm" class="{{ $cardTone }} flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-lg font-bold text-[#1C1917]">Meja {{ $table->number }}</span>
                                @if ($session)
                                    <x-ui.badge :tone="$session->status->badgeTone()">
                                        {{ $session->status === \App\Enums\TableSessionStatus::Active ? 'Aktif' : 'Pending' }}
                                    </x-ui.badge>
                                @else
                                    <x-ui.badge tone="neutral">Kosong</x-ui.badge>
                                @endif
                            </div>

                            @if ($session)
                                <p class="mt-2 text-xs text-[#1C1917]">
                                    {{ $session->guest_name ?: 'Tamu Meja' }} &middot; {{ $session->orders->count() }} order
                                </p>
                                <p class="mt-1 font-mono text-sm font-bold text-[#1C1917]">
                                    {{ $brand['currency_symbol'] }} {{ number_format($session->totalBill(), 0, ',', '.') }}
                                </p>
                            @else
                                <p class="mt-2 text-xs text-[#57534E]">{{ $table->label ?: 'Reguler' }} &middot; {{ $table->capacity }} kursi</p>
                            @endif
                        </div>

                        <div class="mt-3 pt-2.5 border-t-2 border-[#1C1917]">
                            @if ($session && auth()->user()->hasAnyPermission('sessions.view', 'sessions.close'))
                                <x-ui.button :href="route('staff.sessions.show', $session)" variant="secondary" size="sm" class="w-full">
                                    Tagihan &amp; Bayar
                                </x-ui.button>
                            @elseif ($session)
                                <p class="text-center font-mono text-[11px] font-bold text-[#57534E]">Sesi Berlangsung</p>
                            @else
                                <a
                                    href="{{ route('guest.table.menu', ['branch' => $activeBranch->slug, 'qrToken' => $table->qr_token]) }}"
                                    target="_blank"
                                    data-no-skeleton
                                    class="block text-center font-mono text-[11px] font-bold underline text-[#57534E]"
                                >
                                    Buka Halaman QR &nearr;
                                </a>
                            @endif
                        </div>
                    </x-ui.card>
                @endforeach
            </div>
        </section>
    </div>
</div>
