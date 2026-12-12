<x-layouts.staff title="Manajemen Cabang" skeleton-variant="staff">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-[#1C1917]">Manajemen Cabang</h1>
                <p class="text-xs text-[#57534E]">Atur jam operasional, batas anomali Metode 1, dan override nama brand per cabang bila diperlukan.</p>
            </div>
            @if (auth()->user()->hasGlobalBranchAccess() && auth()->user()->hasPermission('branches.manage'))
                <x-ui.button type="button" onclick="document.getElementById('modal-add-branch').classList.remove('hidden')">
                    + Tambah Cabang Baru
                </x-ui.button>
            @endif
        </div>

        <div class="grid gap-5 lg:grid-cols-2">
            @foreach ($branches as $branch)
                @php $isOpen = $branch->isCurrentlyOpen(); @endphp
                <x-ui.card>
                    <div class="flex items-start justify-between gap-3 border-b-2 border-[#1C1917] pb-3">
                        <div>
                            <p class="font-mono text-xs font-bold text-[#57534E]">{{ $branch->code }} &middot; /m/{{ $branch->slug }}/...</p>
                            <h2 class="text-lg font-bold text-[#1C1917]">{{ $branch->name }}</h2>
                            @if ($branch->brand_name_override)
                                <p class="text-xs font-medium text-[#5F7A61]">Brand Cabang: {{ $branch->brand_name_override }}</p>
                            @endif
                        </div>
                        <x-ui.badge :tone="$isOpen ? 'accent' : 'danger'">
                            {{ $isOpen ? 'Sedang Buka' : 'Sedang Tutup' }}
                        </x-ui.badge>
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-2 text-xs font-mono">
                        <div class="border-2 border-[#1C1917] bg-[#EAE4D7] p-2">
                            <span class="block text-[10px] text-[#57534E]">JAM OPERASIONAL</span>
                            <strong>{{ substr($branch->open_time, 0, 5) }} - {{ substr($branch->close_time, 0, 5) }}</strong>
                        </div>
                        <div class="border-2 border-[#1C1917] bg-[#EAE4D7] p-2">
                            <span class="block text-[10px] text-[#57534E]">BATAS ANOMALI AUTO</span>
                            <strong>{{ $brand['currency_symbol'] }} {{ number_format($branch->auto_approve_max_amount, 0, ',', '.') }} / {{ $branch->auto_approve_max_qty }} qty</strong>
                        </div>
                    </div>

                    @if (auth()->user()->hasPermission('branches.manage'))
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 pt-3 border-t-2 border-[#1C1917]">
                            <form method="POST" action="{{ route('staff.branches.toggle-open', $branch) }}" class="flex gap-1.5">
                                @csrf
                                <button type="submit" name="mode" value="open" class="nb-btn px-2.5 py-1 text-xs {{ $branch->is_open_override === true ? 'bg-[#DCE6DC]' : 'bg-[#FFFDF8]' }}">
                                    Paksa Buka
                                </button>
                                <button type="submit" name="mode" value="closed" class="nb-btn px-2.5 py-1 text-xs {{ $branch->is_open_override === false ? 'bg-[#F5DDD6]' : 'bg-[#FFFDF8]' }}">
                                    Paksa Tutup
                                </button>
                                <button type="submit" name="mode" value="auto" class="nb-btn px-2.5 py-1 text-xs {{ $branch->is_open_override === null ? 'bg-[#D6E5E7]' : 'bg-[#FFFDF8]' }}">
                                    Ikuti Jam
                                </button>
                            </form>

                            <x-ui.button
                                type="button"
                                variant="secondary"
                                size="sm"
                                onclick="document.getElementById('modal-edit-branch-{{ $branch->id }}').classList.remove('hidden')"
                            >
                                Edit Detail
                            </x-ui.button>
                        </div>
                    @endif
                </x-ui.card>

                <x-ui.modal id="modal-edit-branch-{{ $branch->id }}" title="Edit Cabang: {{ $branch->name }}">
                    <form method="POST" action="{{ route('staff.branches.update', $branch) }}" class="space-y-3.5">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-2 gap-3">
                            <x-ui.input name="name" label="Nama Cabang" :value="$branch->name" required />
                            <x-ui.input name="code" label="Kode Cabang" :value="$branch->code" required />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <x-ui.input name="slug" label="Slug URL" :value="$branch->slug" required />
                            <x-ui.input name="phone" label="Telepon" :value="$branch->phone" />
                        </div>
                        <x-ui.textarea name="address" label="Alamat" :value="$branch->address" />
                        <div class="grid grid-cols-2 gap-3">
                            <x-ui.input name="open_time" type="time" label="Jam Buka" :value="substr($branch->open_time, 0, 5)" required />
                            <x-ui.input name="close_time" type="time" label="Jam Tutup" :value="substr($branch->close_time, 0, 5)" required />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <x-ui.input name="auto_approve_max_amount" type="number" label="Maks Nominal Auto" :value="$branch->auto_approve_max_amount" required />
                            <x-ui.input name="auto_approve_max_qty" type="number" label="Maks Porsi Auto" :value="$branch->auto_approve_max_qty" required />
                        </div>
                        <x-ui.input name="brand_name_override" label="Nama Brand Khusus Cabang (Opsional)" :value="$branch->brand_name_override" />
                        <x-ui.input name="tagline_override" label="Tagline Khusus Cabang (Opsional)" :value="$branch->tagline_override" />
                        <label class="flex items-center gap-2 text-xs font-bold">
                            <input type="checkbox" name="is_active" value="1" @checked($branch->is_active) class="h-4 w-4">
                            Cabang Aktif
                        </label>
                        <x-ui.button type="submit" class="w-full">Simpan Cabang</x-ui.button>
                    </form>
                </x-ui.modal>
            @endforeach
        </div>
    </div>

    @if (auth()->user()->hasGlobalBranchAccess() && auth()->user()->hasPermission('branches.manage'))
        <x-ui.modal id="modal-add-branch" title="Tambah Cabang Baru">
            <form method="POST" action="{{ route('staff.branches.store') }}" class="space-y-3.5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input name="name" label="Nama Cabang" placeholder="Cabang Senopati" required />
                    <x-ui.input name="code" label="Kode Cabang" placeholder="SNP" required />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input name="slug" label="Slug URL (Opsional)" placeholder="senopati" />
                    <x-ui.input name="phone" label="Telepon" />
                </div>
                <x-ui.textarea name="address" label="Alamat" />
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input name="open_time" type="time" label="Jam Buka" value="08:00" required />
                    <x-ui.input name="close_time" type="time" label="Jam Tutup" value="22:00" required />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input name="auto_approve_max_amount" type="number" label="Maks Nominal Auto" value="500000" required />
                    <x-ui.input name="auto_approve_max_qty" type="number" label="Maks Porsi Auto" value="10" required />
                </div>
                <x-ui.input name="brand_name_override" label="Nama Brand Khusus Cabang (Opsional)" />
                <x-ui.input name="tagline_override" label="Tagline Khusus Cabang (Opsional)" />
                <label class="flex items-center gap-2 text-xs font-bold">
                    <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4">
                    Cabang Aktif
                </label>
                <x-ui.button type="submit" class="w-full">Buat Cabang Baru</x-ui.button>
            </form>
        </x-ui.modal>
    @endif
</x-layouts.staff>
