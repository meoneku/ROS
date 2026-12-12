<x-layouts.staff title="Tagihan Meja {{ $session->diningTable->number }}" skeleton-variant="staff">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('staff.dashboard') }}" class="font-mono text-xs font-bold underline text-[#57534E]">&larr; Kembali ke Kasir</a>
                <h1 class="mt-1 text-2xl font-bold text-[#1C1917]">
                    Sesi Meja {{ $session->diningTable->number }} ({{ $session->session_code }})
                </h1>
            </div>
            <x-ui.badge :tone="$session->status->badgeTone()">{{ $session->status->label() }}</x-ui.badge>
        </div>

        <div class="grid gap-6 lg:grid-cols-12 items-start">
            <div class="lg:col-span-7 space-y-4">
                <h2 class="text-lg font-bold text-[#1C1917]">Riwayat Pesanan Sesi Ini</h2>
                @foreach ($session->orders as $order)
                    <x-order.ticket-card :order="$order" :currency="$brand['currency_symbol']" :show-table="false">
                        @if ($order->status === \App\Enums\OrderStatus::PendingApproval && auth()->user()->hasPermission('orders.verify'))
                            <x-slot:actions>
                                <div class="flex gap-2">
                                    <form method="POST" action="{{ route('staff.orders.approve', $order) }}">
                                        @csrf
                                        <x-ui.button type="submit" size="sm">Setujui</x-ui.button>
                                    </form>
                                    <form method="POST" action="{{ route('staff.orders.reject', $order) }}">
                                        @csrf
                                        <x-ui.button type="submit" variant="danger" size="sm">Tolak</x-ui.button>
                                    </form>
                                </div>
                            </x-slot:actions>
                        @endif
                    </x-order.ticket-card>
                @endforeach
            </div>

            <div class="lg:col-span-5">
                <x-ui.card>
                    <h2 class="border-b-2 border-[#1C1917] pb-2.5 text-lg font-bold text-[#1C1917]">
                        Rincian Tagihan
                    </h2>

                    <div class="mt-4 space-y-2 font-mono text-xs">
                        <div class="flex justify-between">
                            <span>Cabang</span>
                            <span>{{ $session->branch->name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Tamu</span>
                            <span>{{ $session->guest_name ?: '-' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Waktu Buka</span>
                            <span>{{ $session->opened_at?->format('d/m/Y H:i') }}</span>
                        </div>
                        <hr class="border-[#1C1917]">
                        <div class="flex justify-between">
                            <span>Subtotal</span>
                            <span>{{ $brand['currency_symbol'] }} {{ number_format($session->subtotalBill(), 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Pajak</span>
                            <span>{{ $brand['currency_symbol'] }} {{ number_format($session->taxBill(), 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Layanan</span>
                            <span>{{ $brand['currency_symbol'] }} {{ number_format($session->serviceChargeBill(), 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between border-t-2 border-[#1C1917] pt-2 text-lg font-bold">
                            <span>Total Bayar</span>
                            <span>{{ $brand['currency_symbol'] }} {{ number_format($session->totalBill(), 0, ',', '.') }}</span>
                        </div>
                    </div>

                    @if ($session->status !== \App\Enums\TableSessionStatus::Closed && auth()->user()->hasPermission('sessions.close'))
                        @php $billTotal = $session->totalBill(); @endphp
                        <form method="POST" action="{{ route('staff.sessions.close', $session) }}" id="session-pay-form" class="mt-5 space-y-4 border-t-2 border-[#1C1917] pt-4">
                            @csrf
                            <x-ui.select name="payment_method" id="payment_method_select" label="Metode Pembayaran" required>
                                @foreach ($paymentMethods as $method)
                                    <option value="{{ $method->value }}" @selected(old('payment_method', \App\Enums\PaymentMethod::Cash->value) === $method->value)>
                                        {{ $method->label() }}
                                    </option>
                                @endforeach
                            </x-ui.select>

                            <div class="space-y-2">
                                <x-ui.input
                                    name="paid_amount"
                                    id="paid_amount_input"
                                    type="number"
                                    min="0"
                                    label="Uang Diterima ({{ $brand['currency_symbol'] }})"
                                    :value="$billTotal"
                                    required
                                />

                                <div id="cash-quick-buttons" class="flex flex-wrap gap-1.5">
                                    <button type="button" onclick="setPaidAmount({{ $billTotal }})" class="nb-btn bg-[#EAE4D7] px-2.5 py-1 text-[11px] font-mono">
                                        Uang Pas
                                    </button>
                                    @foreach ([50000, 100000, 200000] as $nominal)
                                        <button type="button" onclick="setPaidAmount({{ $nominal }})" class="nb-btn bg-[#FFFDF8] px-2.5 py-1 text-[11px] font-mono">
                                            {{ number_format($nominal, 0, ',', '.') }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div id="cash-change-box" class="border-2 border-[#1C1917] bg-[#DCE6DC] p-3 flex items-center justify-between font-mono text-sm font-bold">
                                <span id="cash-change-label">Kembalian</span>
                                <span id="cash-change-value">{{ $brand['currency_symbol'] }} 0</span>
                            </div>

                            <x-ui.button type="submit" id="session-pay-submit" size="lg" class="w-full">
                                Bayar
                            </x-ui.button>
                            <p class="text-[11px] text-[#57534E]">
                                Menutup sesi akan langsung mencabut izin perangkat tamu sebelumnya agar meja siap untuk tamu berikutnya.
                            </p>
                        </form>
                    @elseif ($session->status === \App\Enums\TableSessionStatus::Closed)
                        <div class="mt-4 border-2 border-[#1C1917] bg-[#DCE6DC] p-3 text-xs font-mono space-y-1">
                            <p class="font-bold">SESI TELAH LUNAS</p>
                            <p>Metode: {{ $session->payment_method?->label() }}</p>
                            <p>Total Tagihan: {{ $brand['currency_symbol'] }} {{ number_format((int) $session->paid_amount, 0, ',', '.') }}</p>
                            @if ($session->payment_method === \App\Enums\PaymentMethod::Cash && $session->cash_received !== null)
                                <p>Uang Diterima: {{ $brand['currency_symbol'] }} {{ number_format((int) $session->cash_received, 0, ',', '.') }}</p>
                                <p class="font-bold">Kembalian: {{ $brand['currency_symbol'] }} {{ number_format((int) ($session->change_amount ?? 0), 0, ',', '.') }}</p>
                            @endif
                            <p>Ditutup: {{ $session->closed_at?->format('d/m/Y H:i') }}</p>
                        </div>
                    @endif
                </x-ui.card>
            </div>
        </div>
    </div>

    @if ($session->status !== \App\Enums\TableSessionStatus::Closed && auth()->user()->hasPermission('sessions.close'))
        @push('scripts')
        <script>
            const billTotal = {{ (int) $session->totalBill() }};
            const payCurrency = @json($brand['currency_symbol']);
            const methodSelect = document.getElementById('payment_method_select');
            const paidInput = document.getElementById('paid_amount_input');
            const quickBtns = document.getElementById('cash-quick-buttons');
            const changeBox = document.getElementById('cash-change-box');
            const changeLabel = document.getElementById('cash-change-label');
            const changeValue = document.getElementById('cash-change-value');
            const submitBtn = document.getElementById('session-pay-submit');

            function formatPayMoney(amount) {
                return payCurrency + ' ' + Math.round(amount).toLocaleString('id-ID');
            }

            function setPaidAmount(amount) {
                if (!paidInput) return;
                paidInput.value = String(amount);
                syncCashChange();
            }

            function syncCashChange() {
                if (!methodSelect || !paidInput || !changeBox || !submitBtn) return;
                const isCash = methodSelect.value === 'cash';

                quickBtns?.classList.toggle('hidden', !isCash);
                changeBox.classList.toggle('hidden', !isCash);

                if (!isCash) {
                    submitBtn.disabled = false;
                    return;
                }

                const received = parseInt(paidInput.value || '0', 10) || 0;
                const diff = received - billTotal;

                if (diff < 0) {
                    changeBox.classList.remove('bg-[#DCE6DC]');
                    changeBox.classList.add('bg-[#F5DDD6]');
                    changeLabel.textContent = 'Uang Kurang';
                    changeValue.textContent = formatPayMoney(Math.abs(diff));
                    submitBtn.disabled = true;
                } else {
                    changeBox.classList.remove('bg-[#F5DDD6]');
                    changeBox.classList.add('bg-[#DCE6DC]');
                    changeLabel.textContent = 'Kembalian';
                    changeValue.textContent = formatPayMoney(diff);
                    submitBtn.disabled = false;
                }
            }

            methodSelect?.addEventListener('change', () => {
                if (methodSelect.value !== 'cash' && paidInput) {
                    paidInput.value = String(billTotal);
                }
                syncCashChange();
            });

            paidInput?.addEventListener('input', syncCashChange);
            syncCashChange();
        </script>
        @endpush
    @endif
</x-layouts.staff>
