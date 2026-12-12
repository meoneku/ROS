@props([
    'tone' => 'neutral',
])

@php
    $style = match ($tone) {
        'accent' => 'background-color: var(--ros-accent-soft); color: var(--ros-ink);',
        'warn' => 'background-color: var(--ros-warn-soft); color: var(--ros-ink);',
        'danger' => 'background-color: var(--ros-danger-soft); color: var(--ros-ink);',
        'info' => 'background-color: var(--ros-info-soft); color: var(--ros-ink);',
        'solid' => 'background-color: var(--ros-ink); color: var(--ros-surface);',
        default => 'background-color: var(--ros-muted); color: var(--ros-ink);',
    };
@endphp

<span {{ $attributes->merge(['class' => 'nb-badge', 'style' => $style]) }}>
    {{ $slot }}
</span>
