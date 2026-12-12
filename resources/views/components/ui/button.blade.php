@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
])

@php
    $tone = match ($variant) {
        'secondary' => 'bg-[#FFFDF8] text-[#1C1917]',
        'muted' => 'bg-[#EAE4D7] text-[#1C1917]',
        'warn' => 'bg-[#D9A05B] text-[#1C1917]',
        'danger' => 'bg-[#C85A3F] text-[#FFFDF8]',
        default => 'text-[#FFFDF8]',
    };

    $inlineStyle = $variant === 'primary' ? 'background-color: var(--ros-accent); color: var(--ros-accent-ink);' : '';

    $sizing = match ($size) {
        'sm' => 'px-3 py-1.5 text-xs',
        'lg' => 'px-5 py-3 text-base',
        default => 'px-4 py-2 text-sm',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => "nb-btn {$tone} {$sizing}", 'style' => $inlineStyle]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => "nb-btn {$tone} {$sizing}", 'style' => $inlineStyle]) }}>
        {{ $slot }}
    </button>
@endif
