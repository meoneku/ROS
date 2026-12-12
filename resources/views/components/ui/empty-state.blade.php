@props([
    'title',
    'description' => null,
])

<x-ui.card variant="flat" class="text-center py-8 bg-[#EAE4D7]/50">
    <p class="font-bold text-base text-[#1C1917]">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 text-sm text-[#57534E]">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-4">
            {{ $slot }}
        </div>
    @endif
</x-ui.card>
