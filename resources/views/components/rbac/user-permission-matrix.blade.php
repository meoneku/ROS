@props([
    'permissionGroups',
    'staffUser' => null,
])

<div class="space-y-2.5">
    <div>
        <p class="text-xs font-bold uppercase tracking-wider text-[#1C1917]">Penyesuaian Hak Akses Per Orang (Opsional)</p>
        <p class="text-[11px] text-[#57534E]">Biarkan "Ikut Jabatan" untuk memakai bawaan jabatan, atau pilih "Izinkan" / "Cabut" khusus untuk staf ini.</p>
    </div>

    <div class="space-y-3 max-h-64 overflow-y-auto border-2 border-[#1C1917] bg-[#EAE4D7] p-3">
        @foreach ($permissionGroups as $groupName => $permissions)
            <div class="space-y-1.5">
                <p class="font-mono text-[11px] font-bold uppercase tracking-wider text-[#1C1917] border-b border-[#1C1917] pb-1">
                    {{ $groupName }}
                </p>
                @foreach ($permissions as $permission)
                    @php
                        $state = $staffUser ? $staffUser->overrideStateFor($permission->id) : 'inherit';
                    @endphp
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-[#FFFDF8] border border-[#1C1917] px-2.5 py-1.5">
                        <span class="text-xs font-medium text-[#1C1917]">{{ $permission->label }}</span>
                        <select
                            name="permission_overrides[{{ $permission->id }}]"
                            class="nb-input w-full sm:w-36 py-1 text-xs font-bold"
                        >
                            <option value="inherit" @selected($state === 'inherit')>Ikut Jabatan</option>
                            <option value="grant" @selected($state === 'grant')>Izinkan</option>
                            <option value="revoke" @selected($state === 'revoke')>Cabut</option>
                        </select>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</div>
