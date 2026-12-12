<x-layouts.guest
    title="Menu Meja {{ $table->number }}"
    :brand="$brand"
    :branch="$branch"
    :table="$table"
    :orders-count="$visibleOrdersCount"
>
    <div class="mb-5">
        @if (! $isOpen)
            <x-ui.card variant="sm" class="bg-[#F5DDD6]">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-bold text-[#1C1917]">Mode Lihat Menu (Restoran Tutup)</p>
                        <p class="mt-0.5 text-xs text-[#1C1917]">
                            Jam operasional {{ substr($branch->open_time, 0, 5) }} - {{ substr($branch->close_time, 0, 5) }}. Pemesanan dibuka kembali saat jam operasional.
                        </p>
                    </div>
                    <x-ui.badge tone="danger">View Only</x-ui.badge>
                </div>
            </x-ui.card>
        @elseif ($isVerifiedDevice)
            <x-ui.card variant="sm" class="bg-[#DCE6DC]">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-bold text-[#1C1917]">Meja Terverifikasi</p>
                        <p class="mt-0.5 text-xs text-[#1C1917]">
                            Perangkat Anda sudah terhubung ke Meja {{ $table->number }}. Pesanan tambahan langsung masuk dapur.
                        </p>
                    </div>
                    <x-ui.badge tone="accent">Verified</x-ui.badge>
                </div>
            </x-ui.card>
        @elseif ($session)
            <x-ui.card variant="sm" class="bg-[#F7E8CF]">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-bold text-[#1C1917]">Konfirmasi Staf Diperlukan</p>
                        <p class="mt-0.5 text-xs text-[#1C1917]">
                            Pesanan dari perangkat baru akan diperiksa sebentar oleh pelayan sebelum masuk dapur.
                        </p>
                    </div>
                    <x-ui.badge tone="warn">Proteksi Aktif</x-ui.badge>
                </div>
            </x-ui.card>
        @else
            <x-ui.card variant="sm" class="bg-[#D6E5E7]">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-bold text-[#1C1917]">Siap Memesan - Bayar di Kasir Setelah Selesai</p>
                        <p class="mt-0.5 text-xs text-[#1C1917]">
                            Pesanan pertama akan dikonfirmasi pelayan ke meja Anda, lalu perangkat otomatis terverifikasi.
                        </p>
                    </div>
                    <x-ui.badge tone="info">Dine-In</x-ui.badge>
                </div>
            </x-ui.card>
        @endif
    </div>

    @if ($categories->isNotEmpty())
        <div class="mb-5 flex gap-2 overflow-x-auto pb-1">
            <button
                type="button"
                data-cat-btn="all"
                onclick="filterMenuCategory('all')"
                class="nb-btn bg-[#1C1917] text-[#FFFDF8] px-3 py-1.5 text-xs shrink-0"
            >
                Semua Menu
            </button>
            @foreach ($categories as $category)
                <button
                    type="button"
                    data-cat-btn="cat-{{ $category->id }}"
                    onclick="filterMenuCategory('cat-{{ $category->id }}')"
                    class="nb-btn bg-[#FFFDF8] text-[#1C1917] px-3 py-1.5 text-xs shrink-0"
                >
                    {{ $category->name }}
                </button>
            @endforeach
        </div>
    @endif

    <div class="space-y-7">
        @forelse ($categories as $category)
            <section class="menu-category-section space-y-3" data-cat="cat-{{ $category->id }}">
                <div class="flex items-center justify-between border-b-2 border-[#1C1917] pb-1.5">
                    <h2 class="text-lg font-bold text-[#1C1917]">{{ $category->name }}</h2>
                    <span class="font-mono text-xs font-bold text-[#57534E]">{{ $category->items->count() }} ITEM</span>
                </div>

                <div class="grid gap-3.5 sm:grid-cols-2">
                    @foreach ($category->items as $item)
                        @php
                            $available = $item->isAvailableForBranch($branch);
                            $price = $item->effectivePriceForBranch($branch);
                        @endphp
                        <x-ui.card variant="sm" class="flex flex-col justify-between {{ $available ? '' : 'opacity-65 bg-[#EAE4D7]' }}">
                            <div>
                                <x-menu.item-image :item="$item" :available="$available" class="mb-3" />
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="text-base font-bold text-[#1C1917]">{{ $item->name }}</h3>
                                    <span class="font-mono text-sm font-bold shrink-0 text-[#1C1917]">
                                        {{ $brand['currency_symbol'] }} {{ number_format($price, 0, ',', '.') }}
                                    </span>
                                </div>
                                @if ($item->description)
                                    <p class="mt-1.5 text-xs leading-relaxed text-[#57534E]">{{ $item->description }}</p>
                                @endif
                            </div>

                            <div class="mt-4 flex items-center justify-between border-t-2 border-[#1C1917] pt-3">
                                <span class="font-mono text-[11px] font-bold text-[#57534E]">
                                    ~{{ $item->prep_time_minutes }} mnt
                                </span>

                                @if (! $available)
                                    <x-ui.badge tone="danger">Habis di Cabang Ini</x-ui.badge>
                                @elseif (! $isOpen)
                                    <x-ui.badge tone="neutral">Lihat Saja</x-ui.badge>
                                @else
                                    <div class="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            onclick="updateCartQty({{ $item->id }}, -1)"
                                            data-qty-minus="{{ $item->id }}"
                                            class="hidden nb-btn bg-[#EAE4D7] px-2.5 py-1 text-xs font-mono"
                                        >-</button>
                                        <span
                                            data-qty-badge="{{ $item->id }}"
                                            class="hidden font-mono text-xs font-bold px-2"
                                        >0</span>
                                        <button
                                            type="button"
                                            onclick="addMenuItem({{ $item->id }}, @js($item->name), {{ $price }})"
                                            class="nb-btn px-3 py-1.5 text-xs"
                                            style="background-color: var(--ros-accent); color: var(--ros-accent-ink);"
                                        >
                                            + Tambah
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </x-ui.card>
                    @endforeach
                </div>
            </section>
        @empty
            <x-ui.empty-state title="Menu belum tersedia" description="Staf restoran belum menambahkan daftar menu aktif." />
        @endforelse
    </div>

    @if ($isOpen)
        <div id="guest-cart-bar" class="hidden fixed bottom-0 inset-x-0 z-30 border-t-2 border-[#1C1917] bg-[#FFFDF8] p-3">
            <div class="mx-auto flex max-w-4xl items-center justify-between gap-3">
                <div>
                    <p class="font-mono text-xs font-bold text-[#57534E]">
                        <span id="cart-total-qty">0</span> ITEM DIPILIH
                    </p>
                    <p class="font-mono text-base font-bold text-[#1C1917]" id="cart-subtotal-label">
                        {{ $brand['currency_symbol'] }} 0
                    </p>
                </div>
                <x-ui.button type="button" onclick="openCheckoutModal()">
                    Tinjau &amp; Pesan
                </x-ui.button>
            </div>
        </div>

        <div id="checkout-modal" class="hidden fixed inset-0 z-40 flex items-end sm:items-center justify-center bg-[#1C1917]/60 p-0 sm:p-4">
            <div class="nb-card w-full max-w-lg max-h-[90vh] overflow-y-auto p-5">
                <div class="mb-4 flex items-center justify-between border-b-2 border-[#1C1917] pb-3">
                    <div>
                        <p class="font-mono text-[11px] font-bold uppercase text-[#57534E]">Meja {{ $table->number }}</p>
                        <h3 class="text-lg font-bold text-[#1C1917]">Konfirmasi Pesanan</h3>
                    </div>
                    <button type="button" onclick="closeCheckoutModal()" class="nb-btn bg-[#EAE4D7] px-3 py-1 text-xs">
                        Tutup
                    </button>
                </div>

                <form method="POST" action="{{ route('guest.table.order', ['branch' => $branch->slug, 'qrToken' => $table->qr_token]) }}" class="space-y-4">
                    @csrf

                    <div id="checkout-items-list" class="space-y-2.5"></div>

                    <x-ui.input
                        name="guest_name"
                        label="Nama Pemesan (Opsional)"
                        :value="$session?->guest_name"
                        placeholder="Misal: Budi"
                    />

                    <x-ui.textarea
                        name="customer_note"
                        label="Catatan Tambahan untuk Dapur (Opsional)"
                        placeholder="Misal: Sambal dipisah, es sedikit"
                    />

                    <div class="border-2 border-[#1C1917] bg-[#EAE4D7] p-3 space-y-1 text-xs font-mono">
                        <div class="flex justify-between">
                            <span>Subtotal</span>
                            <span id="summary-subtotal">{{ $brand['currency_symbol'] }} 0</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Pajak ({{ $brand['tax_rate'] }}%)</span>
                            <span id="summary-tax">{{ $brand['currency_symbol'] }} 0</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Layanan ({{ $brand['service_charge_rate'] }}%)</span>
                            <span id="summary-service">{{ $brand['currency_symbol'] }} 0</span>
                        </div>
                        <div class="flex justify-between border-t-2 border-[#1C1917] pt-1.5 text-sm font-bold">
                            <span>Estimasi Total</span>
                            <span id="summary-total">{{ $brand['currency_symbol'] }} 0</span>
                        </div>
                    </div>

                    <x-ui.button type="submit" size="lg" class="w-full">
                        Kirim Pesanan ke Meja {{ $table->number }}
                    </x-ui.button>
                </form>
            </div>
        </div>
    @endif

    @push('scripts')
    <script>
        const rosCurrency = @json($brand['currency_symbol']);
        const rosTaxRate = {{ (float) $brand['tax_rate'] }};
        const rosServiceRate = {{ (float) $brand['service_charge_rate'] }};
        const cart = new Map();

        function formatIdr(amount) {
            return rosCurrency + ' ' + Math.round(amount).toLocaleString('id-ID');
        }

        function filterMenuCategory(target) {
            document.querySelectorAll('[data-cat-btn]').forEach((btn) => {
                const active = btn.getAttribute('data-cat-btn') === target;
                btn.classList.toggle('bg-[#1C1917]', active);
                btn.classList.toggle('text-[#FFFDF8]', active);
                btn.classList.toggle('bg-[#FFFDF8]', !active);
                btn.classList.toggle('text-[#1C1917]', !active);
            });
            document.querySelectorAll('.menu-category-section').forEach((sec) => {
                sec.classList.toggle('hidden', target !== 'all' && sec.getAttribute('data-cat') !== target);
            });
        }

        function addMenuItem(id, name, price) {
            const existing = cart.get(id) || { id, name, price, qty: 0, notes: '' };
            existing.qty += 1;
            cart.set(id, existing);
            syncCartUi();
        }

        function updateCartQty(id, delta) {
            const item = cart.get(id);
            if (!item) return;
            item.qty += delta;
            if (item.qty <= 0) {
                cart.delete(id);
            } else {
                cart.set(id, item);
            }
            syncCartUi();
            if (!document.getElementById('checkout-modal')?.classList.contains('hidden')) {
                renderCheckoutItems();
            }
        }

        function updateItemNote(id, value) {
            const item = cart.get(id);
            if (item) {
                item.notes = value;
            }
        }

        function syncCartUi() {
            let totalQty = 0;
            let subtotal = 0;

            document.querySelectorAll('[data-qty-badge]').forEach((el) => {
                el.classList.add('hidden');
                el.textContent = '0';
            });
            document.querySelectorAll('[data-qty-minus]').forEach((el) => el.classList.add('hidden'));

            cart.forEach((item) => {
                totalQty += item.qty;
                subtotal += item.qty * item.price;

                const badge = document.querySelector(`[data-qty-badge="${item.id}"]`);
                const minus = document.querySelector(`[data-qty-minus="${item.id}"]`);
                if (badge) {
                    badge.textContent = String(item.qty);
                    badge.classList.remove('hidden');
                }
                if (minus) {
                    minus.classList.remove('hidden');
                }
            });

            const bar = document.getElementById('guest-cart-bar');
            if (bar) {
                bar.classList.toggle('hidden', totalQty === 0);
            }
            const qtyEl = document.getElementById('cart-total-qty');
            const subEl = document.getElementById('cart-subtotal-label');
            if (qtyEl) qtyEl.textContent = String(totalQty);
            if (subEl) subEl.textContent = formatIdr(subtotal);

            const tax = Math.round(subtotal * (rosTaxRate / 100));
            const service = Math.round(subtotal * (rosServiceRate / 100));
            const total = subtotal + tax + service;

            const sSub = document.getElementById('summary-subtotal');
            const sTax = document.getElementById('summary-tax');
            const sSrv = document.getElementById('summary-service');
            const sTot = document.getElementById('summary-total');
            if (sSub) sSub.textContent = formatIdr(subtotal);
            if (sTax) sTax.textContent = formatIdr(tax);
            if (sSrv) sSrv.textContent = formatIdr(service);
            if (sTot) sTot.textContent = formatIdr(total);
        }

        function renderCheckoutItems() {
            const container = document.getElementById('checkout-items-list');
            if (!container) return;
            container.innerHTML = '';

            if (cart.size === 0) {
                closeCheckoutModal();
                return;
            }

            let idx = 0;
            cart.forEach((item) => {
                const row = document.createElement('div');
                row.className = 'nb-card-sm p-3 space-y-2';
                row.innerHTML = `
                    <input type="hidden" name="items[${idx}][menu_item_id]" value="${item.id}">
                    <input type="hidden" name="items[${idx}][quantity]" value="${item.qty}">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <p class="text-sm font-bold text-[#1C1917]">${item.name}</p>
                            <p class="font-mono text-xs text-[#57534E]">${formatIdr(item.price)} x ${item.qty}</p>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick="updateCartQty(${item.id}, -1)" class="nb-btn bg-[#EAE4D7] px-2 py-0.5 text-xs font-mono">-</button>
                            <span class="font-mono text-xs font-bold px-1">${item.qty}</span>
                            <button type="button" onclick="updateCartQty(${item.id}, 1)" class="nb-btn bg-[#EAE4D7] px-2 py-0.5 text-xs font-mono">+</button>
                        </div>
                    </div>
                    <input
                        type="text"
                        name="items[${idx}][notes]"
                        value="${item.notes.replace(/"/g, '&quot;')}"
                        oninput="updateItemNote(${item.id}, this.value)"
                        placeholder="Catatan item (opsional, mis. tidak pedas)"
                        class="nb-input py-1 text-xs"
                    >
                `;
                container.appendChild(row);
                idx++;
            });
        }

        function openCheckoutModal() {
            renderCheckoutItems();
            document.getElementById('checkout-modal')?.classList.remove('hidden');
        }

        function closeCheckoutModal() {
            document.getElementById('checkout-modal')?.classList.add('hidden');
        }
    </script>
    @endpush
</x-layouts.guest>
