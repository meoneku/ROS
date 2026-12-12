<div class="space-y-5">
    @if ($hasForeignActiveSession)
        <x-ui.card class="bg-[#F7E8CF]">
            <p class="text-sm font-bold text-[#1C1917]">Meja Sedang Digunakan oleh Perangkat Lain</p>
            <p class="mt-1 text-xs text-[#1C1917]">
                Demi privasi tamu, rincian tagihan meja hanya tampil di perangkat yang telah terverifikasi oleh pelayan. Jika Anda duduk di meja ini dan ingin memesan tambahan, silakan kirim pesanan dari halaman Menu.
            </p>
            <div class="mt-3">
                <x-ui.button :href="route('guest.table.menu', ['branch' => $branch->slug, 'qrToken' => $table->qr_token])" size="sm">
                    Kembali ke Menu
                </x-ui.button>
            </div>
        </x-ui.card>
    @elseif ($orders->isEmpty())
        <x-ui.empty-state
            title="Belum ada pesanan aktif"
            description="Pilih menu favorit Anda untuk mulai memesan dari meja ini."
        >
            <x-ui.button :href="route('guest.table.menu', ['branch' => $branch->slug, 'qrToken' => $table->qr_token])">
                Lihat Daftar Menu
            </x-ui.button>
        </x-ui.empty-state>
    @else
        <x-ui.card variant="sm" class="bg-[#EAE4D7] flex flex-wrap items-center justify-between gap-2">
            <div class="text-xs">
                <span class="font-bold uppercase tracking-wider">Status Sesi:</span>
                <span class="font-mono font-bold">
                    {{ $isVerifiedDevice ? 'TERVERIFIKASI' : 'MENUNGGU KONFIRMASI STAF' }}
                </span>
            </div>
            <span class="font-mono text-[11px] text-[#57534E]">Status diperbarui otomatis</span>
        </x-ui.card>

        <div class="space-y-4">
            @foreach ($orders as $order)
                <x-order.ticket-card :order="$order" :currency="$brand['currency_symbol']" :show-table="false" />
            @endforeach
        </div>

        <x-ui.card class="bg-[#FFFDF8]">
            <div class="flex items-center justify-between border-b-2 border-[#1C1917] pb-2.5">
                <h2 class="text-base font-bold text-[#1C1917]">Ringkasan Tagihan Meja {{ $table->number }}</h2>
                <x-ui.badge tone="info">Bayar di Kasir</x-ui.badge>
            </div>

            <div class="mt-3 space-y-1.5 font-mono text-xs">
                <div class="flex justify-between">
                    <span>Subtotal Pesanan Sah</span>
                    <span>{{ $brand['currency_symbol'] }} {{ number_format($billSummary['subtotal'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Pajak ({{ $brand['tax_rate'] }}%)</span>
                    <span>{{ $brand['currency_symbol'] }} {{ number_format($billSummary['tax'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Biaya Layanan ({{ $brand['service_charge_rate'] }}%)</span>
                    <span>{{ $brand['currency_symbol'] }} {{ number_format($billSummary['service'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between border-t-2 border-[#1C1917] pt-2 text-base font-bold">
                    <span>Total Sementara</span>
                    <span>{{ $brand['currency_symbol'] }} {{ number_format($billSummary['total'], 0, ',', '.') }}</span>
                </div>
            </div>
        </x-ui.card>
    @endif
</div>
