@php
    $currency = $brand['currency_symbol'];
    $period = $report['period'];
    $range = $report['range'];
    $summary = $report['summary'];
    $buckets = $report['buckets'];
    $paymentMethods = $report['payment_methods'];
    $topItems = $report['top_items'];
    $sessions = $report['sessions'];
    $exportParams = array_filter([
        'period' => $period->value,
        'scope' => $scope,
        'date' => $range['inputDate'],
        'month' => $range['inputMonth'],
        'year' => $range['inputYear'],
    ]);
@endphp

<x-layouts.staff title="Laporan Transaksi" skeleton-variant="staff">
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-bold text-[#1C1917]">Laporan Transaksi</h1>
                    <x-ui.badge tone="accent">
                        {{ $selectedBranch ? $selectedBranch->name : 'Semua Cabang' }}
                    </x-ui.badge>
                </div>
                <p class="mt-1 font-mono text-xs font-bold text-[#57534E]">
                    Periode: {{ $range['label'] }}
                </p>
            </div>

            <div class="no-print flex flex-wrap gap-2">
                <x-ui.button :href="route('staff.reports.export', $exportParams)" data-no-skeleton variant="secondary" size="sm">
                    Unduh CSV
                </x-ui.button>
                <x-ui.button type="button" onclick="window.print()" size="sm">
                    Cetak Laporan
                </x-ui.button>
            </div>
        </div>

        <x-ui.card class="no-print bg-[#EAE4D7] space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-[#1C1917] pb-3">
                <div class="flex flex-wrap gap-2">
                    @foreach ($periods as $periodOption)
                        @php $isActivePeriod = $period === $periodOption; @endphp
                        <a
                            href="{{ route('staff.reports.index', ['period' => $periodOption->value, 'scope' => $scope, 'date' => $range['inputDate'], 'month' => $range['inputMonth'], 'year' => $range['inputYear']]) }}"
                            class="nb-btn px-3.5 py-1.5 text-xs {{ $isActivePeriod ? 'bg-[#1C1917] text-[#FFFDF8]' : 'bg-[#FFFDF8] text-[#1C1917]' }}"
                        >
                            {{ $periodOption->label() }}
                        </a>
                    @endforeach
                </div>

                @if ($canViewAllBranches)
                    <div class="flex gap-1.5">
                        <a
                            href="{{ route('staff.reports.index', ['period' => $period->value, 'scope' => 'branch', 'date' => $range['inputDate'], 'month' => $range['inputMonth'], 'year' => $range['inputYear']]) }}"
                            class="nb-btn px-3 py-1.5 text-xs {{ $scope === 'branch' ? 'bg-[#DCE6DC] text-[#1C1917]' : 'bg-[#FFFDF8] text-[#57534E]' }}"
                        >
                            Cabang Aktif
                        </a>
                        <a
                            href="{{ route('staff.reports.index', ['period' => $period->value, 'scope' => 'all', 'date' => $range['inputDate'], 'month' => $range['inputMonth'], 'year' => $range['inputYear']]) }}"
                            class="nb-btn px-3 py-1.5 text-xs {{ $scope === 'all' ? 'bg-[#DCE6DC] text-[#1C1917]' : 'bg-[#FFFDF8] text-[#57534E]' }}"
                        >
                            Semua Cabang
                        </a>
                    </div>
                @endif
            </div>

            <form method="GET" action="{{ route('staff.reports.index') }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="period" value="{{ $period->value }}">
                <input type="hidden" name="scope" value="{{ $scope }}">

                @if ($period === \App\Enums\ReportPeriod::Daily || $period === \App\Enums\ReportPeriod::Weekly)
                    <div class="w-full sm:w-56">
                        <x-ui.input
                            name="date"
                            type="date"
                            :label="$period === \App\Enums\ReportPeriod::Daily ? 'Pilih Tanggal' : 'Tanggal dalam Minggu'"
                            :value="$range['inputDate']"
                        />
                    </div>
                @elseif ($period === \App\Enums\ReportPeriod::Monthly)
                    <div class="w-full sm:w-56">
                        <x-ui.input
                            name="month"
                            type="month"
                            label="Pilih Bulan"
                            :value="$range['inputMonth']"
                        />
                    </div>
                @else
                    <div class="w-full sm:w-44">
                        <x-ui.select name="year" label="Pilih Tahun">
                            @foreach ($years as $yearOpt)
                                <option value="{{ $yearOpt }}" @selected((int) $range['inputYear'] === (int) $yearOpt)>{{ $yearOpt }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                @endif

                <x-ui.button type="submit">Terapkan Filter</x-ui.button>
            </form>
        </x-ui.card>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-ui.card class="bg-[#DCE6DC]">
                <p class="font-mono text-[11px] font-bold uppercase text-[#57534E]">Total Pendapatan</p>
                <p class="mt-1 font-mono text-2xl font-bold text-[#1C1917]">
                    {{ $currency }} {{ number_format($summary['revenue'], 0, ',', '.') }}
                </p>
                <div class="mt-2 flex items-center gap-2 text-xs">
                    @if ($summary['growth_percent'] !== null)
                        <x-ui.badge :tone="$summary['growth_percent'] >= 0 ? 'accent' : 'danger'">
                            {{ $summary['growth_percent'] >= 0 ? '+' : '' }}{{ $summary['growth_percent'] }}%
                        </x-ui.badge>
                        <span class="text-[#57534E]">vs periode lalu</span>
                    @else
                        <span class="text-[#57534E]">Periode lalu: {{ $currency }} {{ number_format($summary['previous_revenue'], 0, ',', '.') }}</span>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card>
                <p class="font-mono text-[11px] font-bold uppercase text-[#57534E]">Transaksi Lunas</p>
                <p class="mt-1 font-mono text-2xl font-bold text-[#1C1917]">{{ $summary['transactions_count'] }}</p>
                <p class="mt-2 text-xs text-[#57534E]">Sesi meja selesai dibayar</p>
            </x-ui.card>

            <x-ui.card>
                <p class="font-mono text-[11px] font-bold uppercase text-[#57534E]">Rata-Rata Transaksi</p>
                <p class="mt-1 font-mono text-2xl font-bold text-[#1C1917]">
                    {{ $currency }} {{ number_format($summary['average_ticket'], 0, ',', '.') }}
                </p>
                <p class="mt-2 text-xs text-[#57534E]">Nilai per meja lunas</p>
            </x-ui.card>

            <x-ui.card class="bg-[#F7E8CF]">
                <p class="font-mono text-[11px] font-bold uppercase text-[#57534E]">Pajak &amp; Layanan</p>
                <p class="mt-1 font-mono text-lg font-bold text-[#1C1917]">
                    {{ $currency }} {{ number_format($summary['tax'] + $summary['service_charge'], 0, ',', '.') }}
                </p>
                <p class="mt-2 font-mono text-[11px] text-[#57534E]">
                    Pajak {{ $currency }} {{ number_format($summary['tax'], 0, ',', '.') }} | Layan {{ $currency }} {{ number_format($summary['service_charge'], 0, ',', '.') }}
                </p>
            </x-ui.card>
        </div>

        <x-ui.card>
            <div class="mb-4 flex items-center justify-between border-b-2 border-[#1C1917] pb-2">
                <h2 class="text-base font-bold text-[#1C1917]">Grafik Pendapatan ({{ $period->label() }})</h2>
                <span class="font-mono text-xs font-bold text-[#57534E]">{{ count($buckets) }} TITIK WAKTU</span>
            </div>

            <div class="overflow-x-auto pb-2">
                <div class="flex items-end gap-1.5 min-w-[620px] h-48 border-b-2 border-[#1C1917] px-1 pt-6">
                    @foreach ($buckets as $bucket)
                        <div class="flex-1 flex flex-col items-center justify-end h-full gap-1 group">
                            <span class="font-mono text-[10px] font-bold text-[#57534E]">
                                {{ $bucket['revenue'] > 0 ? number_format($bucket['revenue'] / 1000, 0).'rb' : '' }}
                            </span>
                            <div
                                class="w-full border-2 border-[#1C1917]"
                                style="height: {{ $bucket['height_percent'] }}%; min-height: {{ $bucket['revenue'] > 0 ? '8px' : '2px' }}; background-color: {{ $bucket['revenue'] > 0 ? 'var(--ros-accent)' : '#EAE4D7' }};"
                                title="{{ $bucket['label'] }}: {{ $currency }} {{ number_format($bucket['revenue'], 0, ',', '.') }} ({{ $bucket['transactions_count'] }} transaksi)"
                            ></div>
                        </div>
                    @endforeach
                </div>
                <div class="flex gap-1.5 min-w-[620px] px-1 pt-1.5">
                    @foreach ($buckets as $bucket)
                        <div class="flex-1 text-center font-mono text-[10px] font-bold text-[#57534E] truncate">
                            {{ $bucket['label'] }}
                        </div>
                    @endforeach
                </div>
            </div>
        </x-ui.card>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card>
                <h2 class="border-b-2 border-[#1C1917] pb-2 text-base font-bold text-[#1C1917]">
                    Rekap Metode Pembayaran
                </h2>
                <div class="mt-4 space-y-3">
                    @foreach ($paymentMethods as $pm)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-xs font-bold">
                                <span>{{ $pm['label'] }} ({{ $pm['count'] }}x)</span>
                                <span class="font-mono">{{ $currency }} {{ number_format($pm['revenue'], 0, ',', '.') }} ({{ $pm['share_percent'] }}%)</span>
                            </div>
                            <div class="h-3.5 w-full border-2 border-[#1C1917] bg-[#EAE4D7]">
                                <div class="h-full" style="width: {{ $pm['share_percent'] }}%; background-color: var(--ros-accent);"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card>
                <h2 class="border-b-2 border-[#1C1917] pb-2 text-base font-bold text-[#1C1917]">
                    Menu Terlaris Periode Ini
                </h2>
                @if ($topItems === [])
                    <div class="mt-4">
                        <x-ui.empty-state title="Belum ada penjualan item" description="Tidak ada item terjual pada rentang waktu ini." />
                    </div>
                @else
                    <div class="mt-3 divide-y-2 divide-[#1C1917]">
                        @foreach ($topItems as $idx => $topItem)
                            <div class="flex items-center justify-between gap-3 py-2.5 text-sm">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center border-2 border-[#1C1917] bg-[#EAE4D7] font-mono text-xs font-bold">
                                        {{ $idx + 1 }}
                                    </span>
                                    <span class="truncate font-bold text-[#1C1917]">{{ $topItem['item_name'] }}</span>
                                </div>
                                <div class="text-right font-mono text-xs shrink-0">
                                    <span class="font-bold">{{ $topItem['quantity'] }} porsi</span>
                                    <span class="block text-[#57534E]">{{ $currency }} {{ number_format($topItem['revenue'], 0, ',', '.') }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        </div>

        <x-ui.card>
            <div class="mb-4 flex items-center justify-between border-b-2 border-[#1C1917] pb-2">
                <h2 class="text-base font-bold text-[#1C1917]">Rincian Transaksi Lunas</h2>
                <span class="font-mono text-xs font-bold text-[#57534E]">{{ $sessions->count() }} TRANSAKSI</span>
            </div>

            @if ($sessions->isEmpty())
                <x-ui.empty-state
                    title="Belum ada transaksi pada periode ini"
                    description="Transaksi akan muncul di sini setelah kasir menyelesaikan pembayaran dan menutup sesi meja."
                />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b-2 border-[#1C1917] bg-[#EAE4D7] font-mono uppercase">
                                <th class="p-2.5">Waktu Bayar</th>
                                <th class="p-2.5">Sesi</th>
                                <th class="p-2.5">Cabang / Meja</th>
                                <th class="p-2.5">Metode</th>
                                <th class="p-2.5 text-right">Total Dibayar</th>
                                <th class="p-2.5">Kasir</th>
                                <th class="no-print p-2.5 text-right">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y-2 divide-[#1C1917]">
                            @foreach ($sessions as $session)
                                <tr class="hover:bg-[#EAE4D7]/40">
                                    <td class="p-2.5 font-mono">{{ $session->closed_at?->format('d/m/Y H:i') }}</td>
                                    <td class="p-2.5 font-mono font-bold">{{ $session->session_code }}</td>
                                    <td class="p-2.5">
                                        <span class="font-bold">{{ $session->branch?->name }}</span>
                                        <span class="block font-mono text-[11px] text-[#57534E]">Meja {{ $session->diningTable?->number }}</span>
                                    </td>
                                    <td class="p-2.5">
                                        <x-ui.badge tone="neutral">{{ $session->payment_method?->label() }}</x-ui.badge>
                                    </td>
                                    <td class="p-2.5 text-right font-mono font-bold">
                                        {{ $currency }} {{ number_format((int) $session->paid_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="p-2.5">{{ $session->closer?->name ?? '-' }}</td>
                                    <td class="no-print p-2.5 text-right">
                                        <x-ui.button :href="route('staff.sessions.show', $session)" variant="secondary" size="sm">
                                            Struk
                                        </x-ui.button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    </div>
</x-layouts.staff>
