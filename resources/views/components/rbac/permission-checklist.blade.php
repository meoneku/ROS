@props([
    'permissionGroups',
    'selectedIds' => [],
    'name' => 'permissions[]',
])

<div class="space-y-3">
    <p class="text-xs font-bold uppercase tracking-wider text-[#1C1917]">Checklist Hak Akses Jabatan</p>
    <div class="grid gap-3 sm:grid-cols-2">
        @foreach ($permissionGroups as $groupName => $permissions)
            <div class="border-2 border-[#1C1917] bg-[#EAE4D7] p-3 space-y-2">
                <p class="font-mono text-[11px] font-bold uppercase tracking-wider text-[#1C1917] border-b border-[#1C1917] pb-1">
                    {{ $groupName }}
                </p>
                <div class="space-y-1.5">
                    @foreach ($permissions as $permission)
                        <label class="flex items-start gap-2 text-xs text-[#1C1917] cursor-pointer">
                            <input
                                type="checkbox"
                                name="{{ $name }}"
                                value="{{ $permission->id }}"
                                @checked(in_array($permission->id, $selectedIds, true))
                                class="mt-0.5 h-4 w-4 shrink-0 border-2 border-[#1C1917]"
                            >
                            <span>{{ $permission->label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
