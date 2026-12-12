<x-layouts.staff title="Menu &amp; Stok Cabang" skeleton-variant="staff">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-[#1C1917]">Menu &amp; Stok ({{ $activeBranch->name }})</h1>
                <p class="text-xs text-[#57534E]">Katalog menu berlaku lintas cabang. Ketersediaan stok &amp; harga khusus bisa diatur per cabang.</p>
            </div>
            @if (auth()->user()->hasPermission('menu.manage_global'))
                <div class="flex gap-2">
                    <x-ui.button type="button" variant="secondary" onclick="document.getElementById('modal-add-category').classList.remove('hidden')">
                        + Kategori
                    </x-ui.button>
                    <x-ui.button type="button" onclick="document.getElementById('modal-add-item').classList.remove('hidden')">
                        + Tambah Menu
                    </x-ui.button>
                </div>
            @endif
        </div>

        <div class="space-y-6">
            @forelse ($categories as $category)
                <x-ui.card>
                    <div class="mb-4 flex items-center justify-between border-b-2 border-[#1C1917] pb-2">
                        <h2 class="text-lg font-bold text-[#1C1917]">{{ $category->name }}</h2>
                        <span class="font-mono text-xs font-bold text-[#57534E]">{{ $category->items->count() }} ITEM</span>
                    </div>

                    <div class="space-y-3">
                        @forelse ($category->items as $item)
                            @php
                                $setting = $item->settingForBranch($activeBranch);
                                $isAvailable = $setting ? $setting->is_available : true;
                                $priceOverride = $setting?->price_override;
                            @endphp
                            <div class="nb-card-sm p-3.5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 {{ $isAvailable ? '' : 'bg-[#EAE4D7]' }}">
                                <div class="flex items-start gap-3 flex-1 min-w-0">
                                    <x-menu.item-image :item="$item" ratio="aspect-square" size-class="h-16 w-16 shrink-0" :available="$isAvailable" />
                                    <div class="space-y-1 flex-1 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-bold text-sm text-[#1C1917]">{{ $item->name }}</span>
                                            <x-ui.badge :tone="$isAvailable ? 'accent' : 'danger'">
                                                {{ $isAvailable ? 'Tersedia di Cabang' : 'Habis di Cabang' }}
                                            </x-ui.badge>
                                            @if (! $item->is_active)
                                                <x-ui.badge tone="neutral">Nonaktif Global</x-ui.badge>
                                            @endif
                                        </div>
                                        <p class="font-mono text-xs text-[#57534E]">
                                            Harga Dasar: {{ $brand['currency_symbol'] }} {{ number_format($item->base_price, 0, ',', '.') }}
                                            &middot; Est. {{ $item->prep_time_minutes }} mnt
                                        </p>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    @if (auth()->user()->hasPermission('menu.manage_branch'))
                                        <form method="POST" action="{{ route('staff.menu.items.branch-setting', $item) }}" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            <label class="flex items-center gap-1.5 border-2 border-[#1C1917] bg-[#FFFDF8] px-2.5 py-1.5 text-xs font-bold">
                                                <input type="checkbox" name="is_available" value="1" @checked($isAvailable) class="h-4 w-4">
                                                Tersedia
                                            </label>
                                            <input
                                                type="number"
                                                name="price_override"
                                                value="{{ $priceOverride }}"
                                                placeholder="Harga khusus cabang"
                                                class="nb-input w-44 py-1 text-xs font-mono"
                                            >
                                            <x-ui.button type="submit" size="sm">Simpan Cabang</x-ui.button>
                                        </form>
                                    @endif

                                    @if (auth()->user()->hasPermission('menu.manage_global'))
                                        <x-ui.button
                                            type="button"
                                            variant="secondary"
                                            size="sm"
                                            onclick="document.getElementById('modal-edit-item-{{ $item->id }}').classList.remove('hidden')"
                                        >
                                            Edit Global
                                        </x-ui.button>
                                    @endif
                                </div>
                            </div>

                            <x-ui.modal id="modal-edit-item-{{ $item->id }}" title="Edit Menu: {{ $item->name }}">
                                <form method="POST" action="{{ route('staff.menu.items.update', $item) }}" enctype="multipart/form-data" class="space-y-4">
                                    @csrf
                                    @method('PUT')
                                    <x-ui.select name="menu_category_id" label="Kategori" required>
                                        @foreach ($categories as $catOpt)
                                            <option value="{{ $catOpt->id }}" @selected($catOpt->id === $item->menu_category_id)>{{ $catOpt->name }}</option>
                                        @endforeach
                                    </x-ui.select>
                                    <x-ui.input name="name" label="Nama Menu" :value="$item->name" required />
                                    <x-ui.textarea name="description" label="Deskripsi" :value="$item->description" />
                                    <div class="grid grid-cols-2 gap-3">
                                        <x-ui.input name="base_price" type="number" label="Harga Dasar" :value="$item->base_price" required />
                                        <x-ui.input name="prep_time_minutes" type="number" label="Estimasi (Menit)" :value="$item->prep_time_minutes" required />
                                    </div>
                                    <div class="space-y-2">
                                        <label class="block text-xs font-bold uppercase tracking-wider text-[#1C1917]">Foto Menu (Opsional)</label>
                                        @if ($item->imageUrl())
                                            <div class="flex items-center gap-3">
                                                <x-menu.item-image :item="$item" ratio="aspect-[4/3]" size-class="w-24 shrink-0" />
                                                <label class="flex items-center gap-1.5 text-xs font-bold text-[#C85A3F]">
                                                    <input type="checkbox" name="remove_image" value="1" class="h-4 w-4">
                                                    Hapus foto saat ini
                                                </label>
                                            </div>
                                        @endif
                                        <input type="file" name="image" accept="image/*" class="nb-input text-xs">
                                    </div>
                                    <label class="flex items-center gap-2 text-xs font-bold">
                                        <input type="checkbox" name="is_active" value="1" @checked($item->is_active) class="h-4 w-4">
                                        Aktif secara Global
                                    </label>
                                    <x-ui.button type="submit" class="w-full">Simpan Perubahan</x-ui.button>
                                </form>
                            </x-ui.modal>
                        @empty
                            <p class="text-xs text-[#57534E]">Belum ada item pada kategori ini.</p>
                        @endforelse
                    </div>
                </x-ui.card>
            @empty
                <x-ui.empty-state title="Belum ada kategori menu" description="Tambahkan kategori terlebih dahulu." />
            @endforelse
        </div>
    </div>

    <x-ui.modal id="modal-add-category" title="Tambah Kategori Menu">
        <form method="POST" action="{{ route('staff.menu.categories.store') }}" class="space-y-4">
            @csrf
            <x-ui.input name="name" label="Nama Kategori" placeholder="Misal: Dessert" required />
            <x-ui.input name="sort_order" type="number" label="Urutan Tampil" value="5" />
            <x-ui.button type="submit" class="w-full">Simpan Kategori</x-ui.button>
        </form>
    </x-ui.modal>

    <x-ui.modal id="modal-add-item" title="Tambah Menu Baru">
        <form method="POST" action="{{ route('staff.menu.items.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <x-ui.select name="menu_category_id" label="Kategori" required>
                @foreach ($categories as $catOpt)
                    <option value="{{ $catOpt->id }}">{{ $catOpt->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.input name="name" label="Nama Menu" required />
            <x-ui.textarea name="description" label="Deskripsi" />
            <div class="grid grid-cols-2 gap-3">
                <x-ui.input name="base_price" type="number" label="Harga Dasar" required />
                <x-ui.input name="prep_time_minutes" type="number" label="Estimasi (Menit)" value="10" required />
            </div>
            <div class="space-y-1.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-[#1C1917]">Foto Menu (Opsional)</label>
                <input type="file" name="image" accept="image/*" class="nb-input text-xs">
            </div>
            <label class="flex items-center gap-2 text-xs font-bold">
                <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4">
                Aktif secara Global
            </label>
            <x-ui.button type="submit" class="w-full">Tambah Menu</x-ui.button>
        </form>
    </x-ui.modal>
</x-layouts.staff>
