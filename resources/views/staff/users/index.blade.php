<x-layouts.staff title="Staf &amp; Akses Individual" skeleton-variant="staff">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-[#1C1917]">Staf &amp; Hak Akses Individual</h1>
                <p class="text-xs text-[#57534E]">Tetapkan jabatan dan cabang untuk tiap staf, serta sesuaikan izin per orang bila diperlukan.</p>
            </div>
            <x-ui.button type="button" onclick="document.getElementById('modal-add-user').classList.remove('hidden')">
                + Tambah Akun Staf
            </x-ui.button>
        </div>

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($users as $staffUser)
                @php
                    $overrideCount = $staffUser->permissionOverrides->count();
                    $canEditUser = ! $staffUser->isSuperAdmin() || auth()->user()->isSuperAdmin();
                @endphp
                <x-ui.card variant="sm" class="flex flex-col justify-between {{ $staffUser->is_active ? '' : 'bg-[#EAE4D7] opacity-75' }}">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h2 class="text-base font-bold text-[#1C1917]">{{ $staffUser->name }}</h2>
                                <p class="font-mono text-xs text-[#57534E]">{{ $staffUser->email }}</p>
                            </div>
                            <x-ui.badge :tone="$staffUser->isSuperAdmin() ? 'solid' : 'accent'">
                                {{ $staffUser->role?->name ?? 'Tanpa Jabatan' }}
                            </x-ui.badge>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-1.5 text-xs">
                            <x-ui.badge tone="neutral">
                                {{ $staffUser->branch?->name ?? ($staffUser->role?->branch?->name ?? 'Semua Cabang') }}
                            </x-ui.badge>
                            <x-ui.badge :tone="$staffUser->is_active ? 'accent' : 'danger'">
                                {{ $staffUser->is_active ? 'Aktif' : 'Nonaktif' }}
                            </x-ui.badge>
                            @if ($overrideCount > 0)
                                <x-ui.badge tone="warn">{{ $overrideCount }} Izin Khusus</x-ui.badge>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t-2 border-[#1C1917]">
                        @if ($canEditUser)
                            <x-ui.button
                                type="button"
                                variant="secondary"
                                size="sm"
                                class="w-full"
                                onclick="document.getElementById('modal-edit-user-{{ $staffUser->id }}').classList.remove('hidden')"
                            >
                                Edit Staf &amp; Checklist
                            </x-ui.button>
                        @else
                            <p class="text-center text-xs font-bold text-[#57534E]">Hanya dapat diubah Super Admin</p>
                        @endif
                    </div>
                </x-ui.card>

                @if ($canEditUser)
                    <x-ui.modal id="modal-edit-user-{{ $staffUser->id }}" title="Edit Staf: {{ $staffUser->name }}">
                        <form method="POST" action="{{ route('staff.users.update', $staffUser) }}" class="space-y-4">
                            @csrf
                            @method('PUT')
                            <x-ui.input name="name" label="Nama Lengkap" :value="$staffUser->name" required />
                            <x-ui.input name="email" type="email" label="Email" :value="$staffUser->email" required />
                            <x-ui.input name="password" type="password" label="Kata Sandi Baru (Kosongkan jika tetap)" />
                            <x-ui.select name="role_id" label="Jabatan" required>
                                @foreach ($roles as $roleOpt)
                                    <option value="{{ $roleOpt->id }}" @selected($staffUser->role_id === $roleOpt->id)>
                                        {{ $roleOpt->name }} {{ $roleOpt->branch ? '('.$roleOpt->branch->name.')' : '' }}
                                    </option>
                                @endforeach
                            </x-ui.select>

                            @if (auth()->user()->hasGlobalBranchAccess())
                                <x-ui.select name="branch_id" label="Cabang Penugasan">
                                    <option value="">Semua Cabang / Ikut Jabatan</option>
                                    @foreach ($branches as $branchOpt)
                                        <option value="{{ $branchOpt->id }}" @selected($staffUser->branch_id === $branchOpt->id)>{{ $branchOpt->name }}</option>
                                    @endforeach
                                </x-ui.select>
                            @endif

                            <label class="flex items-center gap-2 text-xs font-bold">
                                <input type="checkbox" name="is_active" value="1" @checked($staffUser->is_active) class="h-4 w-4">
                                Akun Aktif
                            </label>

                            @if (! $staffUser->isSuperAdmin())
                                <x-rbac.user-permission-matrix
                                    :permission-groups="$permissionGroups"
                                    :staff-user="$staffUser"
                                />
                            @endif

                            <x-ui.button type="submit" class="w-full">Simpan Perubahan</x-ui.button>
                        </form>
                    </x-ui.modal>
                @endif
            @endforeach
        </div>
    </div>

    <x-ui.modal id="modal-add-user" title="Tambah Akun Staf Baru">
        <form method="POST" action="{{ route('staff.users.store') }}" class="space-y-4">
            @csrf
            <x-ui.input name="name" label="Nama Lengkap" required />
            <x-ui.input name="email" type="email" label="Email" required />
            <x-ui.input name="password" type="password" label="Kata Sandi" required />
            <x-ui.select name="role_id" label="Jabatan" required>
                @foreach ($roles as $roleOpt)
                    <option value="{{ $roleOpt->id }}">
                        {{ $roleOpt->name }} {{ $roleOpt->branch ? '('.$roleOpt->branch->name.')' : '' }}
                    </option>
                @endforeach
            </x-ui.select>

            @if (auth()->user()->hasGlobalBranchAccess())
                <x-ui.select name="branch_id" label="Cabang Penugasan">
                    <option value="">Semua Cabang / Ikut Jabatan</option>
                    @foreach ($branches as $branchOpt)
                        <option value="{{ $branchOpt->id }}">{{ $branchOpt->name }}</option>
                    @endforeach
                </x-ui.select>
            @endif

            <label class="flex items-center gap-2 text-xs font-bold">
                <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4">
                Akun Aktif
            </label>

            <x-rbac.user-permission-matrix :permission-groups="$permissionGroups" />

            <x-ui.button type="submit" class="w-full">Buat Akun Staf</x-ui.button>
        </form>
    </x-ui.modal>
</x-layouts.staff>
