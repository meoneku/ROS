<x-layouts.app :brand="$brand" skeleton-variant="guest">
    <div class="min-h-screen flex flex-col">
        <header class="border-b-2 border-[#1C1917] bg-[#FFFDF8]">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    @if ($brand['logo_url'])
                        <img src="{{ $brand['logo_url'] }}" alt="{{ $brand['name'] }}" class="h-11 w-11 border-2 border-[#1C1917] object-cover">
                    @else
                        <div class="flex h-11 w-11 items-center justify-center border-2 border-[#1C1917] font-mono text-sm font-bold" style="background-color: var(--ros-accent); color: var(--ros-accent-ink);">
                            {{ strtoupper(substr($brand['name'], 0, 2)) }}
                        </div>
                    @endif
                    <div>
                        <h1 class="text-lg font-bold text-[#1C1917]">{{ $brand['name'] }}</h1>
                        @if ($brand['tagline'])
                            <p class="text-xs font-medium text-[#57534E]">{{ $brand['tagline'] }}</p>
                        @endif
                    </div>
                </div>

                <x-ui.button :href="route('staff.login')" variant="secondary" size="sm">
                    Portal Staf &amp; Kasir
                </x-ui.button>
            </div>
        </header>

        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6 space-y-8">
            <section class="grid gap-6 lg:grid-cols-12 items-stretch">
                <x-ui.card class="lg:col-span-7 flex flex-col justify-between">
                    <div class="space-y-4">
                        <div class="flex flex-wrap gap-2">
                            <x-ui.badge tone="accent">Dine-In Bayar di Akhir</x-ui.badge>
                            <x-ui.badge tone="info">Proteksi Anti-Prank Metode 1</x-ui.badge>
                        </div>
                        <h2 class="text-3xl sm:text-4xl font-bold leading-tight text-[#1C1917]">
                            Pesan Langsung dari Meja dengan QR Statis yang Aman.
                        </h2>
                        <p class="text-sm sm:text-base text-[#57534E] leading-relaxed">
                            Stiker QR meja tetap statis dan mudah dicetak. Pesanan pertama tamu ditahan di layar staf untuk verifikasi visual, lalu perangkat tamu terkunci ke sesi meja agar pesanan tambahan langsung masuk dapur.
                        </p>
                    </div>

                    <div class="mt-6 grid gap-3 sm:grid-cols-3 pt-4 border-t-2 border-[#1C1917]">
                        <div class="border-2 border-[#1C1917] bg-[#EAE4D7] p-3">
                            <p class="font-mono text-xs font-bold">01 // APPROVE</p>
                            <p class="mt-1 text-xs text-[#1C1917]">Order pertama diverifikasi pelayan 1x klik.</p>
                        </div>
                        <div class="border-2 border-[#1C1917] bg-[#DCE6DC] p-3">
                            <p class="font-mono text-xs font-bold">02 // DEVICE LOCK</p>
                            <p class="mt-1 text-xs text-[#1C1917]">Perangkat tamu terikat aman sampai bayar.</p>
                        </div>
                        <div class="border-2 border-[#1C1917] bg-[#F7E8CF] p-3">
                            <p class="font-mono text-xs font-bold">03 // GUARDRAIL</p>
                            <p class="mt-1 text-xs text-[#1C1917]">Perangkat asing &amp; anomali otomatis ditahan.</p>
                        </div>
                    </div>
                </x-ui.card>

                <x-ui.card class="lg:col-span-5 bg-[#EAE4D7] flex flex-col justify-between">
                    <div>
                        <p class="font-mono text-xs font-bold uppercase tracking-wider text-[#57534E]">Akses Cepat Demo</p>
                        <h3 class="mt-1 text-xl font-bold text-[#1C1917]">Simulasi Pelanggan &amp; Staf</h3>
                        <p class="mt-2 text-sm text-[#57534E]">
                            Pilih meja di salah satu cabang di bawah untuk mencoba alur pemesanan QR pelanggan, atau masuk ke portal staf.
                        </p>
                    </div>

                    <div class="mt-5 space-y-2 border-2 border-[#1C1917] bg-[#FFFDF8] p-3 text-xs">
                        <p class="font-bold uppercase tracking-wider">Akun Demo Staf (Password: <span class="font-mono">password</span>)</p>
                        <p class="font-mono">Owner: admin@ros.test</p>
                        <p class="font-mono">Kasir Kemang: kasir.kemang@ros.test</p>
                        <p class="font-mono">Dapur Kemang: dapur.kemang@ros.test</p>
                    </div>
                </x-ui.card>
            </section>

            <section class="space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-bold text-[#1C1917]">Cabang Aktif</h2>
                    <span class="font-mono text-xs font-bold text-[#57534E]">{{ $branches->count() }} CABANG</span>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    @forelse ($branches as $branch)
                        @php
                            $open = $branch->isCurrentlyOpen();
                            $branchBrandName = $branch->displayName(app(\App\Services\BrandConfigService::class)->get());
                        @endphp
                        <x-ui.card>
                            <div class="flex items-start justify-between gap-3 border-b-2 border-[#1C1917] pb-3">
                                <div>
                                    <p class="font-mono text-xs font-bold text-[#57534E]">{{ $branch->code }} &middot; {{ $branch->name }}</p>
                                    <h3 class="text-lg font-bold text-[#1C1917]">{{ $branchBrandName }}</h3>
                                </div>
                                <x-ui.badge :tone="$open ? 'accent' : 'danger'">
                                    {{ $open ? 'Buka' : 'Tutup' }}
                                </x-ui.badge>
                            </div>

                            @if ($branch->address)
                                <p class="mt-3 text-xs text-[#57534E]">{{ $branch->address }}</p>
                            @endif

                            <div class="mt-4">
                                <p class="mb-2 text-xs font-bold uppercase tracking-wider text-[#1C1917]">Contoh Link QR Meja:</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($branch->diningTables as $table)
                                        <x-ui.button
                                            :href="route('guest.table.menu', ['branch' => $branch->slug, 'qrToken' => $table->qr_token])"
                                            variant="secondary"
                                            size="sm"
                                        >
                                            Meja {{ $table->number }}
                                        </x-ui.button>
                                    @endforeach
                                </div>
                            </div>
                        </x-ui.card>
                    @empty
                        <x-ui.empty-state title="Belum ada cabang aktif" description="Silakan login sebagai Owner untuk menambahkan cabang." />
                    @endforelse
                </div>
            </section>
        </main>
    </div>
</x-layouts.app>
