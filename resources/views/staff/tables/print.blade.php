<x-layouts.app title="Cetak Stiker QR - {{ $branch->name }}" :brand="$brand" skeleton-variant="staff">
    <div class="mx-auto max-w-5xl p-6 space-y-6">
        <div class="no-print nb-card p-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-[#1C1917]">Lembar Cetak Stiker QR - {{ $branch->name }}</h1>
                <p class="text-xs text-[#57534E]">Gunakan Ctrl+P atau tombol Cetak di kanan untuk mencetak ke kertas stiker/tent meja.</p>
            </div>
            <div class="flex gap-2">
                <x-ui.button :href="route('staff.tables.index')" variant="secondary" size="sm">Kembali</x-ui.button>
                <x-ui.button type="button" onclick="window.print()" size="sm">Cetak Sekarang</x-ui.button>
            </div>
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
            @foreach ($tables as $table)
                <div class="break-inside-avoid">
                    <x-table.qr-card
                        :table="$table"
                        :branch="$branch"
                        :brand="$brand"
                        :qr-svg="$qrSvgs[$table->id]"
                        :printable="true"
                    />
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.app>
