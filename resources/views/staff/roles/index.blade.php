<x-layouts.staff title="Jabatan &amp; Hak Akses" skeleton-variant="staff">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-[#1C1917]">Jabatan Kustom &amp; Hak Akses (RBAC)</h1>
                <p class="text-xs text-[#57534E]">Buat nama jabatan sendiri, batasi ke cabang tertentu atau global, dan checklist izin modul sesuai kebutuhan operasional.</p>
            </div>
            <x-ui.button type="button" onclick="document.getElementById('modal-add-role').classList.remove('hidden')">
                + Buat Jabatan Baru
            </x-ui.button>
        </div>

        <div class="grid gap-5 lg:grid-cols-2">
            @foreach ($roles as $role)
                @php
                    $canEdit = (! $role->is_super_admin || auth()->user()->isSuperAdmin())
                        && (auth()->user()->hasGlobalBranchAccess() || $role->branch_id === auth()->user()->effectiveBranchId());
                @endphp
                <x-ui.card class="flex flex-col justify-between">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-3 border-b-2 border-[#1C1917] pb-2.5">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-lg font-bold text-[#1C1917]">{{ $role->name }}</h2>
                                    @if ($role->is_super_admin)
                                        <x-ui.badge tone="solid">Super Admin</x-ui.badge>
                                    @endif
                                </div>
                                @if ($role->description)
                                    <p class="mt-1 text-xs text-[#57534E]">{{ $role->description }}</p>
                                @endif
                            </div>

                            <x-ui.badge :tone="$role->branch ? 'info' : 'accent'">
                                {{ $role->branch?->name ?? 'Semua Cabang' }}
                            </x-ui.badge>
                        </div>

                        <div class="flex flex-wrap gap-1.5">
                            @if ($role->is_super_admin)
                                <x-ui.badge tone="accent">Seluruh Hak Akses Aktif</x-ui.badge>
                            @else
                                @forelse ($role->permissions as $perm)
                                    <x-ui.badge tone="neutral">{{ $perm->label }}</x-ui.badge>
                                @empty
                                    <span class="text-xs text-[#C85A3F] font-bold">Belum ada hak akses dipilih</span>
                                @endforelse
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t-2 border-[#1C1917] pt-3">
                        <span class="font-mono text-xs font-bold text-[#57534E]">{{ $role->users_count }} STAF TERHUBUNG</span>

                        @if ($canEdit)
                            <div class="flex gap-2">
                                <x-ui.button
                                    type="button"
                                    variant="secondary"
                                    size="sm"
                                    onclick="document.getElementById('modal-edit-role-{{ $role->id }}').classList.remove('hidden')"
                                >
                                    Edit &amp; Checklist
                                </x-ui.button>

                                @if (! $role->is_super_admin && $role->users_count === 0)
                                    <form method="POST" action="{{ route('staff.roles.destroy', $role) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="danger" size="sm">Hapus</x-ui.button>
                                    </form>
                                @endif
                            </div>
                        @else
                            <x-ui.badge tone="neutral">Bawaan Global</x-ui.badge>
                        @endif
                    </div>
                </x-ui.card>

                @if ($canEdit)
                    <x-ui.modal id="modal-edit-role-{{ $role->id }}" title="Edit Jabatan: {{ $role->name }}">
                        <form method="POST" action="{{ route('staff.roles.update', $role) }}" class="space-y-4">
                            @csrf
                            @method('PUT')
                            <x-ui.input name="name" label="Nama Jabatan" :value="$role->name" required />
                            <x-ui.input name="description" label="Deskripsi Singkat" :value="$role->description" />

                            @if (auth()->user()->hasGlobalBranchAccess())
                                <x-ui.select name="branch_id" label="Cakupan Cabang Jabatan">
                                    <option value="">Semua Cabang (Template Global)</option>
                                    @foreach ($branches as $branchOpt)
                                        <option value="{{ $branchOpt->id }}" @selected($role->branch_id === $branchOpt->id)>
                                            Khusus {{ $branchOpt->name }}
                                        </option>
                                    @endforeach
                                </x-ui.select>
                            @endif

                            @if (auth()->user()->isSuperAdmin())
                                <label class="flex items-center gap-2 text-xs font-bold">
                                    <input type="checkbox" name="is_super_admin" value="1" @checked($role->is_super_admin) class="h-4 w-4 border-2 border-[#1C1917]">
                                    Tetapkan sebagai Super Admin (bypass semua izin)
                                </label>
                            @endif

                            <x-rbac.permission-checklist
                                :permission-groups="$permissionGroups"
                                :selected-ids="$role->permissions->pluck('id')->all()"
                            />

                            <x-ui.button type="submit" class="w-full">Simpan Jabatan</x-ui.button>
                        </form>
                    </x-ui.modal>
                @endif
            @endforeach
        </div>
    </div>

    <x-ui.modal id="modal-add-role" title="Buat Jabatan Kustom Baru">
        <form method="POST" action="{{ route('staff.roles.store') }}" class="space-y-4">
            @csrf
            <x-ui.input name="name" label="Nama Jabatan" placeholder="Misal: Head Barista / Supervisor Shift" required />
            <x-ui.input name="description" label="Deskripsi Singkat (Opsional)" />

            @if (auth()->user()->hasGlobalBranchAccess())
                <x-ui.select name="branch_id" label="Cakupan Cabang Jabatan">
                    <option value="">Semua Cabang (Template Global)</option>
                    @foreach ($branches as $branchOpt)
                        <option value="{{ $branchOpt->id }}">Khusus {{ $branchOpt->name }}</option>
                    @endforeach
                </x-ui.select>
            @endif

            @if (auth()->user()->isSuperAdmin())
                <label class="flex items-center gap-2 text-xs font-bold">
                    <input type="checkbox" name="is_super_admin" value="1" class="h-4 w-4 border-2 border-[#1C1917]">
                    Tetapkan sebagai Super Admin (bypass semua izin)
                </label>
            @endif

            <x-rbac.permission-checklist :permission-groups="$permissionGroups" />

            <x-ui.button type="submit" class="w-full">Buat Jabatan</x-ui.button>
        </form>
    </x-ui.modal>
</x-layouts.staff>
