@props([
    'table',
    'branch',
    'brand',
    'qrSvg',
    'printable' => false,
])

<x-ui.card :variant="$printable ? 'flat' : 'default'" class="flex flex-col items-center text-center">
    <div class="w-full border-b-2 border-[#1C1917] pb-2.5">
        <p class="font-mono text-[11px] font-bold uppercase tracking-widest text-[#57534E]">
            {{ $branch->name }}
        </p>
        <p class="text-base font-bold text-[#1C1917]">{{ $brand['name'] }}</p>
    </div>

    <div class="my-4 border-2 border-[#1C1917] bg-[#FFFDF8] p-2.5">
        {!! $qrSvg !!}
    </div>

    <div class="w-full space-y-1">
        <div class="inline-block border-2 border-[#1C1917] bg-[#1C1917] px-4 py-1 font-mono text-lg font-bold text-[#FFFDF8]">
            MEJA {{ $table->number }}
        </div>
        @if ($table->label)
            <p class="text-xs font-medium text-[#57534E]">{{ $table->label }} &middot; {{ $table->capacity }} Kursi</p>
        @endif
        <p class="pt-1 text-xs font-bold text-[#1C1917]">
            Scan QR untuk lihat menu &amp; pesan dari meja Anda
        </p>
    </div>

    @if (isset($actions))
        <div class="mt-4 w-full border-t-2 border-[#1C1917] pt-3">
            {{ $actions }}
        </div>
    @endif
</x-ui.card>
