@props([
    'item',
    'ratio' => 'aspect-[4/3]',
    'sizeClass' => 'w-full',
    'available' => true,
])

@php
    $url = $item->imageUrl();
@endphp

<div {{ $attributes->merge(['class' => "relative overflow-hidden border-2 border-[#1C1917] bg-[#EAE4D7] {$ratio} {$sizeClass}"]) }}>
    @if ($url)
        <img
            src="{{ $url }}"
            alt="{{ $item->name }}"
            loading="lazy"
            class="h-full w-full object-cover {{ $available ? '' : 'grayscale opacity-75' }}"
        >
    @else
        <div class="flex h-full w-full flex-col items-center justify-center p-2 text-center bg-[#EAE4D7]">
            <span class="font-mono text-xs font-bold uppercase tracking-wider text-[#57534E]">
                {{ strtoupper(substr($item->name, 0, 2)) }}
            </span>
        </div>
    @endif

    @if (! $available)
        <span class="absolute top-2 right-2 border-2 border-[#1C1917] bg-[#F5DDD6] px-2 py-0.5 font-mono text-[10px] font-bold uppercase text-[#1C1917]">
            Habis
        </span>
    @endif
</div>
