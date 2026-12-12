@props([
    'id',
    'title',
])

<div
    id="{{ $id }}"
    class="hidden fixed inset-0 z-40 flex items-center justify-center bg-[#1C1917]/60 p-4"
    role="dialog"
    aria-modal="true"
>
    <div class="nb-card w-full max-w-lg max-h-[90vh] overflow-y-auto p-5">
        <div class="mb-4 flex items-center justify-between border-b-2 border-[#1C1917] pb-3">
            <h3 class="text-lg font-bold text-[#1C1917]">{{ $title }}</h3>
            <button
                type="button"
                onclick="document.getElementById('{{ $id }}').classList.add('hidden')"
                class="nb-btn bg-[#EAE4D7] px-2.5 py-1 text-xs"
            >
                Tutup
            </button>
        </div>
        {{ $slot }}
    </div>
</div>
