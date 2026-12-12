@props([
    'label' => null,
    'name',
    'type' => 'text',
    'value' => null,
    'required' => false,
    'hint' => null,
])

@php
    $id = $attributes->get('id', $name.'_'.\Illuminate\Support\Str::random(4));
    $resolvedValue = old($name, $value);
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $id }}" class="block text-xs font-bold uppercase tracking-wider text-[#1C1917]">
            {{ $label }} @if ($required)<span class="text-[#C85A3F]">*</span>@endif
        </label>
    @endif

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ $resolvedValue }}"
        @if ($required) required @endif
        {{ $attributes->merge(['class' => 'nb-input']) }}
    >

    @if ($hint)
        <p class="text-xs text-[#57534E]">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="text-xs font-bold text-[#C85A3F]">{{ $message }}</p>
    @enderror
</div>
