@props([
    'variant' => 'default',
    'padding' => 'p-4 sm:p-5',
])

@php
    $baseClass = match ($variant) {
        'sm' => 'nb-card-sm',
        'flat' => 'nb-card-flat',
        default => 'nb-card',
    };
@endphp

<div {{ $attributes->merge(['class' => "{$baseClass} {$padding}"]) }}>
    {{ $slot }}
</div>
