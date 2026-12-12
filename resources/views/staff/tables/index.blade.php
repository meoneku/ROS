<x-layouts.staff title="Meja &amp; Stiker QR" skeleton-variant="staff">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-[#1C1917]">Meja &amp; Stiker QR - {{ $activeBranch->name }}</h1>
                <p class="text-xs text-[#57534E]">URL QR memakai token acak non-sekuensial. Jika stiker rusak atau bocor, rotasi token meja kapan saja.</p>
            </div>
            <div class="flex gap-2">
                @if (auth()->user()->hasPermission('tables.print_qr'))
                    <x-ui.button :href="route('staff.tables.print')" target="_blank" data-no-skeleton variant="secondary">
                        Cetak Semua Stiker QR
                    </x-ui.button>
                @endif
                @if (auth()->user()->hasPermission('tables.manage'))
                    <x-ui.button type="button" onclick="document.getElementById('modal-add-table').classList.remove('hidden')">
                        + Tambah Meja
                    </x-ui.button>
                @endif
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($tables as $table)
                <x-table.qr-card
                    :table="$table"
                    :branch="$activeBranch"
                    :brand="$brand"
                    :qr-svg="$qrSvgs[$table->id]"
                >
                    <x-slot:actions>
                        <div class="space-y-2 text-left">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="font-mono font-bold text-[#57534E]">Token: {{ $table->qr_token }}</span>
                                <x-ui.badge :tone="$table->is_active ? 'accent' : 'danger'">
                                    {{ $table->is_active ? 'Aktif' : 'Nonaktif' }}
                                </x-ui.badge>
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <x-ui.button :href="$table->qrUrl()" target="_blank" data-no-skeleton variant="secondary" size="sm">
                                    Pratinjau Web
                                </x-ui.button>
                                @if (auth()->user()->hasPermission('tables.print_qr'))
                                    <x-ui.button :href="route('staff.tables.print-single', $table)" target="_blank" data-no-skeleton variant="muted" size="sm">
                                        Cetak Meja Ini
                                    </x-ui.button>
                                @endif
                            </div>

                            @if (auth()->user()->hasPermission('tables.manage'))
                                <div class="grid grid-cols-2 gap-2">
                                    <x-ui.button
                                        type="button"
                                        variant="secondary"
                                        size="sm"
                                        onclick="document.getElementById('modal-edit-table-{{ $table->id }}').classList.remove('hidden')"
                                    >
                                        Edit Meja
                                    </x-ui.button>
                                    <form method="POST" action="{{ route('staff.tables.regenerate', $table) }}">
                                        @csrf
                                        <x-ui.button type="submit" variant="warn" size="sm" class="w-full">
                                            Rotasi QR
                                        </x-ui.button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </x-slot:actions>
                </x-table.qr-card>

                <x-ui.modal id="modal-edit-table-{{ $table->id }}" title="Edit Meja {{ $table->number }}">
                    <form method="POST" action="{{ route('staff.tables.update', $table) }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <x-ui.input name="number" label="Nomor Meja" :value="$table->number" required />
                        <x-ui.input name="label" label="Area / Label" :value="$table->label" />
                        <x-ui.input name="capacity" type="number" label="Kapasitas Kursi" :value="$table->capacity" required />
                        <label class="flex items-center gap-2 text-xs font-bold">
                            <input type="checkbox" name="is_active" value="1" @checked($table->is_active) class="h-4 w-4 border-2 border-[#1C1917]">
                            Meja Aktif
                        </label>
                        <x-ui.button type="submit" class="w-full">Simpan Perubahan</x-ui.button>
                    </form>
                </x-ui.modal>
            @empty
                <div class="sm:col-span-2 lg:col-span-3">
                    <x-ui.empty-state title="Belum ada meja" description="Tambahkan meja pertama untuk cabang ini." />
                </div>
            @endforelse
        </div>
    </div>

    <x-ui.modal id="modal-add-table" title="Tambah Meja Baru ({{ $activeBranch->name }})">
        <form method="POST" action="{{ route('staff.tables.store') }}" class="space-y-4">
            @csrf
            <x-ui.input name="number" label="Nomor Meja" placeholder="Misal: 07" required />
            <x-ui.input name="label" label="Area / Label (Opsional)" placeholder="Misal: Area Taman" />
            <x-ui.input name="capacity" type="number" label="Kapasitas Kursi" value="4" required />
            <label class="flex items-center gap-2 text-xs font-bold">
                <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 border-2 border-[#1C1917]">
                Meja Aktif
            </label>
            <x-ui.button type="submit" class="w-full">Buat Meja &amp; Generate QR</x-ui.button>
        </form>
    </x-ui.modal>
</x-layouts.staff>
